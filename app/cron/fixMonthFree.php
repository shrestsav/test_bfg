<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');

use app\config\Database;
use app\integrations\Sendinblue;

require_once '../includes/Database.php';
require_once '../includes/helpers.php';
require_once '../integrations/Sendinblue.php';

/*
FIX to repair monthly accounts that were set to FREE accounts due missing transaction data of their
monthly payments
*/

$pdo = new Database();
$pdo->getConnection();

$config = getConfigs();

$sql = "SELECT DISTINCT u.id, u.email, u.first_name, u.auth_key, u.onboarding_period FROM users As u
LEFT JOIN subscriptions AS s ON s.user_id = u.id
LEFT JOIN transactions AS t ON s.id = t.subscription_id
WHERE s.period = 'month' AND u.auth_key != '' AND u.sleep_account = '0' AND t.gateway = 'jvzoo' AND s.status = '0'";

$users = $pdo->query($sql,[],2);

$sendinblue = new Sendinblue($config['sendinblue']);
$now = time();$count = 0;$apic = 0;
foreach($users as $user){
    echo "<br />Starting for user: ".$user['email'];

    //check if we have not hit more then 400 request per minute. We do max 3 API request per loop so 120 is good safe nr
    $timecheck = time();
    $diff = ($timecheck-$now)/60;
    if($apic > 350 && $diff < 1){
        $report[] = "API limit protector activated... (sleeping 60 sec)";
        sleep(60);
        $now = time();
    }
    if(($timecheck-$now/60) > 1){
        $now = time();
    }

    //remove free subscription and reactivate previous one
    $sql = "DELETE FROM subscriptions WHERE user_id = '".$user['id']."' AND product_id = '3' ";
    $pdo->query($sql,[]);
    echo "<br /> Deleted the monthly free subscription";

    $sql = "UPDATE subscriptions SET status = '1' WHERE user_id = '".$user['id']."' AND status = '0' AND period = 'month'";
    $pdo->query($sql,[]);
    echo "<br /> Reactivated the monthly inactive subscription(s)";


    //fix user credits
    $sibcredits = 0;
    if($user['onboarding_period'] == 1){
        //onboarding period still going so this is easy
        $sql = "UPDATE user_credits SET email_credits = daily_limit WHERE user_id = '".$user['id']."'";
        $pdo->query($sql,[]);

        $sql = "SELECT email_credits FROM user_credits WHERE user_id = '".$user['id']."'";
        $creditData = $pdo->query($sql,[],1);//to set in SIB
        $sibcredits = $creditData['email_credits'];
        echo "<br />Onboarding credits restored in our db";
    }
    else{
        //shit we need to do calc and we lost # of credits prev used
        //so setting back their max as its our fault..

        $sql = "SELECT sub.user_id, p.email_credits, p.period
                FROM products AS p
                LEFT JOIN subscriptions AS sub ON sub.product_id = p.id
                WHERE sub.user_id = '".$user['id']."' AND sub.status = '1'"; //sub.status = 1 means onetime products are NOT included here
        $userprods = $pdo->query($sql,[],2);
        if(is_array($userprods)){
            $creditstoset = 0;
            foreach($userprods as $k => $row){
                $creditstoset = $creditstoset + $row['email_credits'];
            }

            $sql = "UPDATE user_credits SET email_credits = $creditstoset WHERE user_id = '".$user['id']."'";
            $pdo->query($sql,[]);
            echo "<br />Full credits restored in our db";
            $sibcredits = $sibcredits + $creditstoset;
        }

        $sql = "SELECT email_ot_credits FROM user_credits WHERE user_id = '".$user['id']."'";
        $creditOTData = $pdo->query($sql,[],1);//to set in SIB
        if(is_array($creditOTData)){
            $sibcredits = $sibcredits + $creditOTData['email_ot_credits'];
        }
    }


    //put credits back in SIB
    echo "<br />Ok gonna restore in SIB now last step..(credits: $sibcredits)";
    //now set the normal credits
    try{
        $sendinblue->setCreditsforChildAccount($user['auth_key'], $sibcredits);
        echo '<br />Set credits back: '.$sibcredits;
        sleep(1);
    }
    catch (\Exception $exception){
        echo "<br />Error ".__LINE__;
        $mess = "ERROR: failed to set $sibcredits credits. Error: ".$exception->getMessage();
        echo "<br />$mess";
    }
    $apic += 2;

    echo "<br />done for this user";

}
echo "<br /><br />ALL done";
