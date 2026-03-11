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
Subscription cancelled IPN :

1. Cron runs every day to get all cancelled subscription accounts and checks when their subscription ends.

Lets send 3 emails:
5 days in advance
1 day in advance
0 day - confirmation of account removed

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
$sixDaysForward = date('Y-m-d', strtotime("+7 day", time()));
$today = date('Y-m-d');
$todayDateObj = new \DateTime(date('Y-m-d'));
$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);

// Here u.is_mpz_blocked = 1 Means user is already blocked in MPZ
// s.status = 4 Means user subscription active but cancelled. 
$sql = "SELECT u.email, u.first_name, u.last_name, u.mpz_username, u.mpz_pw, u.mpz_api_key, u.mpz_account_id, s.*, s.id AS sub_id FROM subscriptions AS s 
        LEFT JOIN users u ON u.id = s.user_id  
        WHERE s.period != 'onetime' AND s.expire_date < '".$sixDaysForward."' AND s.status = '4' AND u.mpz_username IS NOT NULL AND u.is_mpz_blocked = '0'";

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
                if($subscription['period'] == 'onetime'){
                    $skipUser = true;
                }
                if($subscription['id'] != $user['sub_id'] && $subscription['expire_date'] > $today){
                    $skipUser = true;
                }

                // This is a case when let's say a users 1 subscription is cancelled i.e status 4 whose expiry date is 2022-05-18, 
                // but the user also has another subscription with expiry date 2022-12-05
                // in such case we will ignore deletion of account of such users
                if($subscription['id'] != $user['sub_id'] && $subscription['expire_date'] > $user['expire_date']){
                    $skipUser = true;
                }
            }
        }
        $expire_date = new \DateTime($user['expire_date']);
        $interval = $todayDateObj->diff($expire_date);
        $dayDiff = $interval->format('%a');
        // If expired date is already past. Then difference in days should be negative
        if($expire_date < $todayDateObj) {
            $dayDiff = -1*$dayDiff;
        }
        $sendEmail = false;
        $deleteAccount = false;
        echo $dayDiff."\n";
        if(!$skipUser && !in_array($user['user_id'], $usersAlreadyinformed)){
            switch ($dayDiff) {
                // 5 days in advance
                case '5':
                    $subject = 'Mailvio account deletion in 5 days';
                    $contentHtml = file_get_contents(__DIR__ . "/../mail/account_cancellation_email1.html");
                    $contentPlain = file_get_contents(__DIR__ . "/../mail/account_cancellation_email1_plain");
                    $sendEmail = true;
                    break;
                // 1 day in advance
                case '1':
                    $subject = 'Mailvio v2 account deletion tomorrow';
                    $contentHtml = file_get_contents(__DIR__ . "/../mail/account_cancellation_email2.html");
                    $contentPlain = file_get_contents(__DIR__ . "/../mail/account_cancellation_email2_plain");
                    $sendEmail = true;
                    break;
                default:
                    // $dayDiff will be negative, That is expire_date already past
                    if($dayDiff < 0) {
                        $subject = 'Mailvio account deleted';
                        $contentHtml = file_get_contents(__DIR__ . "/../mail/account_cancellation_email3.html");
                        $contentPlain = file_get_contents(__DIR__ . "/../mail/account_cancellation_email3_plain");
                        $sendEmail = true;
                        $deleteAccount = true;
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

        if($deleteAccount) {
            if (!is_null($user['mpz_username'])){
                debugLog("Disabling account  : ".$user['email']."\n", __FILE__, __LINE__);
                if(!$isDryrun) {
                    try{
                        // delete account
                        $response = $mPZMailMain->deleteAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                    }
                    catch(\Exception $exception){
                        logError("Error while deleting account in MPZ, account:" . $user['email'], __FILE__, __LINE__, $exception);
                        $report[] = "Error while deleting account in MPZ, account:" . $user['email'];
                        $message = "Hi support <br />System failed to delete MPZ . Please do this asap manually in MPZ. Buyer email: " . $user['email'] . ", mpz: " . $user['mpz_username']. "<br /><br />Response data: ".json_encode($response);
                        if($config['app_domain'] != "mailvio.xyz" ){
                            email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
                        }
                    }

                    /**
                     * Delete the user in our db no matter if MPZ gave error
                     */
                    $deleteUserSql = "DELETE FROM users WHERE id=:userId";
                    $pdo->query($deleteUserSql, ['userId' => $user['user_id']]);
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
