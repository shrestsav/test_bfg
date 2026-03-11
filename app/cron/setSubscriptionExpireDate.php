<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 32;


use app\config\Database;
use Pheanstalk\Pheanstalk;
use app\integrations\Sendinblue;
require_once __DIR__.'/../includes/Database.php';
require_once __DIR__.'/../includes/helpers.php';
require_once __DIR__.'/../integrations/Sendinblue.php';
require_once __DIR__.'/../integrations/Sendgrid.php';
require_once __DIR__.'/../vendor/autoload.php';
$pdo = new Database();
$pdo->getConnection();
/*
    Update the expire_date for subscriptions based on transaction
*/
$config = getConfigs();
$sql = "SELECT s.* FROM subscriptions AS s
LEFT JOIN products p ON p.id = s.product_id
WHERE expire_date IS NULL AND s.period <> 'onetime'";
$subscriptions = $pdo->query($sql, [], 2);
$subscriptionsExpireDateArray = [];
foreach ($subscriptions as  $subscription) {
    // Find last transation
    $sql = "SELECT t.* FROM transactions AS t
    WHERE subscription_id = '".$subscription['id']."' AND type IN ('BILL', 'order.success', 'SALE', 'order.subscription_payment', 'sales', 'subscription-payment') ORDER BY id DESC LIMIT 1";
    $lastTransaction = $pdo->query($sql, [], 1);
    $expireInDays = 0;
    switch($subscription['period']){
        case "month":
            // When period is month last transaction valid for 31 days
            $expireInDays = 31;
            break;
        case "year":
            // When period is month last transaction valid for 31 days
            $expireInDays = 365;
            break;
        case "quarter":
            // When period is month last transaction valid for 3x31 days
            $expireInDays = 3*31;
            break;
        case "bi-year":
            // When period is month last transaction valid for 2x365 days
            $expireInDays = 2*365;
            break;
    }
    if(!empty($lastTransaction)) {
        $expireDate = date('Y-m-d', strtotime($lastTransaction['created_at']. ' + '.$expireInDays.' days'));
        $subscriptionsExpireDateArray[$subscription['id']] = $expireDate;
    }
}
if(!empty($subscriptionsExpireDateArray)) {
    echo "Updating subscriptions ". print_r($subscriptionsExpireDateArray, true);
    // Update 200 entries at a time
    $chunkSubscriptionsExpireDateArray = array_chunk($subscriptionsExpireDateArray, 200, true);
    foreach ($chunkSubscriptionsExpireDateArray as  $subscriptionsExpireDate) {
        $updateSql = "UPDATE subscriptions SET expire_date  = CASE ";
        foreach ($subscriptionsExpireDate as $id => $expireDate) {
            $updateSql .= "WHEN id = '".$id."' THEN '".$expireDate."' ";
        }
        $updateSql = $updateSql." ELSE `expire_date` END";
        $updateSql .="  WHERE id IN (".implode(',', array_keys($subscriptionsExpireDate)).")";
        $pdo->query($updateSql, []);
    }
}
?>