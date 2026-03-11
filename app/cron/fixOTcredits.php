<?php
namespace app\cron;

set_time_limit(0);
ini_set('max_execution_time', '0');

use app\config\Database;

require_once '../includes/Database.php';
require_once '../includes/helpers.php';

/* cron
    - sets # of credits each first of the month for all accounts who are NOT in
     onboarding period spam review, open rate review and set for the period of the products bought (monthly, yearly etc)
    - if a user sent <300 emails p/m for 3 months set credits to 250 and set sleeper status active
    - if user does not have active subscription or active subscription is expired move account to free

    To run the cron manually use - cd app/cron && php creditReset.php command
    Setup in crontab the job to be executed once per month on the 1st day just 40 min after midnight
    This cron runs after getAccountsStats and onboarding
    40 0 1 * * cd app/cron && php creditReset.php >/dev/null 2>&1
*/

$pdo = new Database();
$pdo->getConnection();

$config = getConfigs();

$sql = "SELECT u.id, u.email, p.email_credits
       FROM users AS u
       LEFT JOIN subscriptions as sub ON u.id = sub.user_id
       LEFT JOIN products AS p ON p.id = sub.product_id
       WHERE p.period = '3' AND sub.status < 3";
$users = $pdo->query($sql,[],2);

//disabled to not accidentally run again
foreach($users as $k => $val){
    //$sql = "UPDATE user_credits SET email_ot_credits = :otcredits, email_credits = email_credits - :otcredits2 WHERE user_id = :userid";
    $params = array(
        ":otcredits" => $val['email_credits'],
        ":otcredits2" => $val['email_credits'],
        ":userid" => $val['id']
    );
    $pdo->query($sql, $params);
    echo "<br />Updating: ".$val['email'];
}

echo "<br /><br />all done";
