<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 32;

use app\config\Database;
use Pheanstalk\Pheanstalk;
require_once __DIR__.'/../includes/Database.php';
require_once __DIR__.'/../includes/helpers.php';
require_once __DIR__.'/../integrations/Sendgrid.php';
require_once __DIR__.'/../integrations/MPZMail.php';
require_once __DIR__.'/../vendor/autoload.php';

/*
Cron 
Missing IPN (either subscription payment or cancellation or what-ever)
This is cron for accounts which are past due and we have not received any IPN about their subscription. 

1) 1 day after subscription ends. Send email that we haven't received any payment
+ send email to support
2) 8 days after subscription ended. Send email that account will be shut down and deleted soon
+ send email to support
3) > 20 days late; disable the account & send email to client telling them account is shut down.

Have 2 modes
dryrun and full_execution

*/
$pdo = new Database();
$pdo->getConnection();
parse_str($argv[1], $params); 
$isDryrun = true; // Deafult
$mode = $params['mode'];
if($params['mode'] == 'full_execution') {
    $isDryrun = false;
}
$config = getConfigs();
$today = date('Y-m-d');
$todayDateObj = new \DateTime(date('Y-m-d h:i'));
$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
// Here u.is_mpz_blocked = 1 Means user is already blocked in MPZ
$sql = "SELECT u.email, u.first_name, u.last_name, u.mpz_username, u.mpz_pw, u.mpz_api_key, u.mpz_account_id, s.*, s.id AS sub_id FROM subscriptions AS s 
        LEFT JOIN users u ON u.id = s.user_id 
        WHERE s.period != 'onetime' AND s.expire_date < '".$today."' AND s.status = '1' AND u.mpz_username IS NOT NULL AND u.is_mpz_blocked = '0'";
$users = $pdo->query($sql, [], 2);
$usersAlreadyinformed = [];

if(!empty($users)){
    $usersIds = array_unique(array_column($users, 'user_id'));
    // Get all valid subscriptions (status = 1 - active, status = 4 - active but cancelled) for selected users
    $allSubscriptionsForSelectedUsers = "SELECT s.* FROM subscriptions s WHERE status IN ('1', '4') AND user_id IN ('".implode("','", $usersIds)."')";
    $allSubscriptionsForSelectedUsers = $pdo->query($allSubscriptionsForSelectedUsers, [], 2);
    
    // Store user subscription mapping
    $usersSubscriptionArray = [];
    if(!empty($allSubscriptionsForSelectedUsers)) {
        foreach ($allSubscriptionsForSelectedUsers as $subscriptionForSelectedUser) {
            $usersSubscriptionArray[$subscriptionForSelectedUser['user_id']][] = $subscriptionForSelectedUser;
        }
    }
    foreach ($users as $user){
        $subscriptions = $usersSubscriptionArray[$user['user_id']];
        $skipUser= false;
        if(count($subscriptions) > 1) {
            foreach ($subscriptions as $key => $subscription) {
                // If user have a onetime product, Then we should keep user active
                if($subscription['period'] == 'onetime'){
                    $skipUser = true;
                }
                // If user have a valid subscription, then skip user from deactivating
                if($subscription['id'] != $user['sub_id'] && $subscription['expire_date'] > $today){
                    $skipUser = true;
                }
            }
        }
        $expire_date = new \DateTime($user['expire_date']);
        $interval = $todayDateObj->diff($expire_date);
        $dayDiff = $interval->format('%a');
        $sendEmail = false;
        $disableAccount = false;
        $supportEmailSubject = '';
        $supportEmailMessage = '';
        echo $dayDiff."\n";
        if(!$skipUser && !in_array($user['user_id'], $usersAlreadyinformed)){
            switch ($dayDiff) {
                // Expired date past 1 day
                case '1':
                    $subject = 'You are due for Mailvio subscription payment!';
                    $contentHtml = file_get_contents(__DIR__ . "/../mail/account_deletion_email1.html");
                    $contentPlain = file_get_contents(__DIR__ . "/../mail/account_deletion_email1_plain");
                    $sendEmail = true;
                    $supportEmailSubject = 'Mailvio subscription payment due for user '.$user['email'];
                    $supportEmailMessage = "Hello,<br />User (ID : {$user["user_id"]}, Email : {$user["email"]}, First name : {$user["first_name"]}, Last name : {$user["last_name"]})
                                <br> User subscription payment is one day late now. So please manually verify that the payment indeed has not been done yet. It happens sometimes with some payment platforms that the IPN is not sent. If the user DID pay then there is a technical problem and you MUST report this to tech side ASAP (critical) to make sure user does not get deleted.";
                    break;
                // Expired date past 8 days
                case '8':
                    $subject = 'Mailvio subscription payment 8 days overdue';
                    $contentHtml = file_get_contents(__DIR__ . "/../mail/account_deletion_email2.html");
                    $contentPlain = file_get_contents(__DIR__ . "/../mail/account_deletion_email2_plain");
                    $sendEmail = true;
                    $supportEmailSubject = 'Mailvio subscription payment 8 days overdue for user '.$user['email'];
                    $supportEmailMessage = "Hello,<br />User (ID : {$user["user_id"]}, Email : {$user["email"]}, First name : {$user["first_name"]}, Last name : {$user["last_name"]})
                                <br> User subscription payment is 8 days late now. So please manually verify that the payment indeed has not been done yet. It happens sometimes with some payment platforms that the IPN is not sent. If the user DID pay then there is a technical problem and you MUST report this to tech side ASAP (critical) to make sure user does not get deleted.";
                    break;
                default:
                    // Expired date past 20 days
                    if($dayDiff >= 20) {
                        $subject = 'Your Mailvio v2 account is disabled';
                        $contentHtml = file_get_contents(__DIR__ . "/../mail/account_deletion_email3.html");
                        $contentPlain = file_get_contents(__DIR__ . "/../mail/account_deletion_email3_plain");
                        $sendEmail = true;
                        $disableAccount = true;
                    }
                    break;
            }
        }
        if($sendEmail && !empty($user['email'])) {
            debugLog("Sending email to ".$user['email']." : ".$subject."\n", __FILE__, __LINE__);
            $usersAlreadyinformed[] = $user['user_id'];
            if(!$isDryrun) {
                sendEmail($user, $subject, $contentHtml, $contentPlain);
            }
        }

        // Send email to support too
        if(!empty($supportEmailSubject) && !empty($supportEmailMessage)) {
            debugLog("Sending email to support : ".$supportEmailSubject."\n", __FILE__, __LINE__);
            if(!$isDryrun && $config['app_domain'] != "mailvio.xyz") {
                // to mailvio@kvsocial.com
                email_to_support($supportEmailSubject, $supportEmailMessage, $config);
                // to support@kyvio.com
                email_to_neil($supportEmailSubject, $supportEmailMessage, $config);
            }
        }

        if($disableAccount) {
            if (!is_null($user['mpz_username'])){
                debugLog("Disabling account  : ".$user['email']."\n", __FILE__, __LINE__);
                if(!$isDryrun) {
                    try
                    {
                        // deactivate account
                        $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key'], "Payment due 20 days");
                    }
                    catch(\Exception $exception)
                    {
                        logError("Error while deactivating account statuses in MPZ, acconut:" . $user['email'], __FILE__, __LINE__, $exception);
                        $report[] = "Error while activating account statuses in MPZ, acconut:" . $user['email'];
                        $message = "Hi support <br />System failed to deactivate MPZ . Please do this asap manually in MPZ. Buyer email: " . $user['email'] . ", mpz: " . $user['mpz_username'] . "<br /><br />Response data: ".json_decode($response);
                        if($config['app_domain'] != "mailvio.xyz" ){
                            email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
                        }
                    }

                    // Disable user and subscription
                    $sql = "UPDATE users SET is_mpz_blocked = '1' WHERE id ='".$user['user_id']."'";
                    $pdo->query($sql, []);
                    $sql = "UPDATE subscriptions SET status = '0' WHERE id ='".$user['sub_id']."'";
                    $pdo->query($sql, []);
                }
            }
        }
    }
}

/**
     * Send email to user
     *
     * @param array $user
     * @param string $subject
     * @param string $contentHtml
     * @param string $contentPlain
     */
    function sendEmail($user, $subject, $contentHtml, $contentPlain){
        $contentData = [
            ':first_name' => $user['first_name'],
        ];
        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);
        $sendgrid = new \app\integrations\Sendgrid();
        try {
            $sendgrid->send($subject, $user['email'], $contentHtml, $contentPlain);
        }
        catch (\Exception $exception){
            logError("Error while sending email to ".$user['email'], __FILE__, __LINE__, $exception);
        }
    }
echo "<br />done";
