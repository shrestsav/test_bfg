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
/*
    Delete all duplicate entry for subscriptions 
*/
$pdo = new Database();
$pdo->getConnection();
$config = getConfigs();
$sql = "SELECT subscriptions.*
FROM subscriptions
INNER JOIN (
  SELECT user_id
  FROM subscriptions
  WHERE period IN ('month', 'year') AND status=1 
  GROUP BY user_id
  HAVING count(user_id) > 1
) dupes ON subscriptions.user_id = dupes.user_id
WHERE period IN ('month', 'year') AND status=1 ORDER BY subscriptions.user_id;
";
$subscriptionsDups = $pdo->query($sql, [], 2);
$subsToBeDeleted  = [];
foreach ($subscriptionsDups as  $subscription) {
    $sql = "SELECT * FROM subscriptions WHERE user_id = '".$subscription['user_id']."' AND product_id = '".$subscription['product_id']."' AND status = '1' ORDER BY expire_date DESC";
    $subscriptionsForSameProd = $pdo->query($sql, [], 2);
    if(empty($subscriptionsForSameProd) || count($subscriptionsForSameProd) == 1){
        continue;
    }
    else {
        $keepSubscription = array_shift($subscriptionsForSameProd);
        $subsToBeDeleted = array_merge($subsToBeDeleted, $subscriptionsForSameProd);
    }
}
$idsToDelete = array_unique(array_column($subsToBeDeleted, 'id'));
$sqlToDelete = "DELETE FROM subscriptions WHERE id IN ('".implode("','", $idsToDelete)."')";
echo $sqlToDelete."\n\n";
echo "<br />done";
