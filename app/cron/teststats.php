<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 128;

require_once '../includes/Database.php';
require_once '../includes/helpers.php';
require_once '../integrations/Sendinblue.php';
require_once '../integrations/Sendgrid.php';
require_once '../ipn/BaseIPNHandler.php';
require_once '../vendor/autoload.php';

    /* cron that gets all stats for email and sms and creates daily, weekly, monthly and total reports
        To run the cron manually use - cd app/cron && php getAccountStats.php command
        Setup in crontab the job to be executed every 15 minutes in between midnight and 2am. Thus runs for a total of 8 times
        *\/15 0-2 * * * cd app/cron && php getAccountStats.php >/dev/null 2>&1
    */
/*
    $pdo = new Database();
    $pdo->getConnection();
    $config = getConfigs();

    $report = array();
    $startReport = date('Y-m-d h:i');
    $updateDate = date('Y-m-d');

    $account['auth_key'] = "";
    $sendinblue = new Sendinblue($account['auth_key']);

    $nrofdays = 0; //to make it more usable.
    $dt = new \DateTime('yesterday');
    $dt->setTimeZone(new \DateTimeZone('UTC'));
    $end = $dt->format('Y-m-d\T23:59:59\Z');

    $dt->sub(new \DateInterval('P'.$nrofdays.'D'));
    $begin = $dt->format('Y-m-d\T00:00:00\Z');

    $response = $sendinblue->request("https://api.sendinblue.com/v3/emailCampaigns?status=sent&startDate=".urlencode($begin)."&endDate=".urlencode($end)."&limit=1000&offset=0", 'GET');

    echo "<pre>";
    print_r($response);
    echo "</pre>";
    */

    try{
        throw new \Exception(__LINE__."This is a test throw error to see if that works properly");
    }
    catch (\Exception $exception) {
        errorLog("Test. Error: ".$exception->getMessage(), 'CRITICAL', __FILE__, __LINE__);
        echo "Error test ".$exception->getMessage();
    }
