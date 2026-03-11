<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 32;
use app\config\Database;
use app\integrations\MPZMail;

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../integrations/MPZMail.php';

$pdo = new Database();
$pdo->getConnection();
$config = getConfigs();
$report = array();
$startReport = date('Y-m-d h:i');
$updateDate = date('Y-m-d');
//select users that have registered in MPZ. 
$sql = "SELECT email, id, mpz_username, mpz_pw, mpz_api_key, mpz_account_id, mpz_auth_token, mpz_auth_token_expire_at FROM users WHERE mpz_username != '' AND mpz_username IS NOT NULL";
$accounts = $pdo->query($sql, [], 2);

//don't execute if there's no accounts
if (count($accounts) < 0)
{
    echo "No users selected for getting accounts";
    errorLog('No users selected for getting accounts', 'HIGH', __FILE__, __LINE__);
    exit;
}

$now = time();
$apic = 0;
$count = 0;
$mPZMailMain = new MPZMail($config['mpz_api_url']);
$totalNumberOfUsers = sizeof($accounts);
foreach ($accounts as $account)
{
    // Hold values to insert user_email_content table
    $userEmailContentsArray = [];
    $totalNumberOfUsers--;
    $count++;
    $memusagembs = memory_get_usage() / 1024 / 1024;
    if ($memusagembs >= $memoryLimit)
    {
        errorLog('we ran out of memory (' . $memoryLimit . ' MB) after ' . $count . ' accounts, exiting', 'HIGH', __FILE__, __LINE__);
        $report[] = "<br />CRITICAL: process stopped due memory exhaustion ($memusagembs MB; Max set $memoryLimit MB) after $count accounts (from total " . count($accounts) . " )";
        break; //break loop to finish off and still send report
        
    }

    echo "<br />--------------------------------------- <br />Updating account " . $account['email'] . " User ID: " . $account['id'];
    $report[] = "<br />--------------------------------------- <br />Updating account stats for: " . $account['email'] . " User ID: " . $account['id'];

    //check if we have not hit more then 150 request per minute
    $timecheck = time();
    $diff = ($timecheck - $now) / 60;
    if ($apic > 350 && $diff < 1)
    {

        $pdo = null;
        $report[] = "API limit protector activated... (sleeping 60 sec)";
        sleep(60);
        $apic = 0;
        $now = time();
    }
    if (($timecheck - $now / 60) > 1)
    {
        $now = time();
    }
    try
    {
        // Get mpz auth token
        $userMpzAuthToken = get_mpz_auth_token($account, $mPZMailMain);
        // Get yesterday's data
        $campaignStats = $mPZMailMain->getCampaignStats($userMpzAuthToken, 0);
        $report[] = "Retrieved full Campaigns activity success";
        $report[] = "Debug: " . $campaignStats['kyvio-debug'];
    }
    catch(\Exception $exception)
    {
        logError("Failed to get Campaign stats for account " . $account['id'], __FILE__, __LINE__, $exception);
        echo "<br />Failed to get Campaign stats for account " . $account['id'];
        $report[] = "MPZ API ERROR ::: Failed to retrieve campaign activity: " . json_encode($exception->getMessage());
        continue;
    }
    $apic++;
    sleep(2);

    //check if mysql is still there, if not reconnect. Its possible script execution takes so much time the mysql connection drops out
    if (!is_object($pdo))
    {
        $pdo = new Database();
        $pdo->getConnection();
    }
    else
    {
        try
        {
            $pdo->query("SELECT 1", [], 1);
        }
        catch(PDOException $e)
        {
            $report[] = "Mysql went away... reconnecting";
            $pdo = new Database();
            $pdo->getConnection();
        }
    }
    $totalstats = array();
    //count numbers for active campaigns
    if (!empty($campaignStats['campaigns']))
    {
        $campaignreqs = 0;
        $totalstats = array();
        $totalstats['uniqueClicks'] = 0;
        $totalstats['clicks'] = 0;
        $totalstats['delivered'] = 0;
        $totalstats['requests'] = 0;
        $totalstats['softBounces'] = 0;
        $totalstats['hardBounces'] = 0;
        $totalstats['uniqueOpens'] = 0;
        $totalstats['spamReports'] = 0;
        $totalstats['viewed'] = 0;
        $totalstats['blocked'] = 0;
        $totalstats['invalid'] = 0;
        $totalstats['unsubscribed'] = 0;
        $totalCampaingnTocheck = sizeof($campaignStats['campaigns']);
        foreach ($campaignStats['campaigns'] as $k => $row)
        {   
            $totalCampaingnTocheck--;
            echo "User left ".$totalNumberOfUsers." ======= Camp Left ".$totalCampaingnTocheck."\n";
            try
            {
                // Get mpz auth token
                $userMpzAuthToken = get_mpz_auth_token($account, $mPZMailMain);
                // This is for getting email content data
                $response = $mPZMailMain->getCampaignDetails($row['id'], $userMpzAuthToken);
                $userEmailContentsArray[$row['id']] = ['campaignID' => $row['id'], 'user_id' => $account['id'], 'subject' => $response['Campaign']['subject']??'', 'email_content' => $response['Campaign']['templateHtml']??'', 'date_sent' => date('Y-m-d H:i:s', strtotime($response['Campaign']['startDate'])) , 'spam_score' => 0, 'flagged' => 0];
                echo "Getting camp details for campaignID ".$row['id']."\n";
                $apic++;
            }
            catch(\Exception $exception)
            {
                logError("Failed to get Campaign data, CampId : " . $row['id'] . "  for account " . $account['id'], __FILE__, __LINE__, $exception);
                echo "<br />Failed to get Campaign data, CampId : " . $row['id'] . "  for account " . $account['id'];
                $report[] = "MPZ API ERROR ::: Failed to get Campaign data, CampId : " . $row['id'] . "  for account " . $account['id'] . ", Error" . json_encode($exception->getMessage());
                continue;
            }
            try
            {
                // This is for getting junk details
                $spamReports = 0;
                // Get mpz auth token
                $userMpzAuthToken = get_mpz_auth_token($account, $mPZMailMain);
                $response = $mPZMailMain->getCampaignJunkDetails($row['id'], $userMpzAuthToken);
                $spamReports = $response['CountTotal'];
                echo "Getting spam details for campaignID ".$row['id']."\n";
                $apic++;
                $row['stats']['Spam Reports'] = $spamReports;
                $userEmailContentsArray[$row['id']]['stats'] = json_encode($row['stats']);
            }
            catch(\Exception $exception)
            {
                logError("Failed to get Campaign junk data, CampId : " . $row['id'] . "  for account " . $account['id'], __FILE__, __LINE__, $exception);
                echo "<br />Failed to get Campaign junk data, CampId : " . $row['id'] . "  for account " . $account['id'];
                $report[] = "MPZ API ERROR ::: Failed to get Campaign junk data, CampId : " . $row['id'] . "  for account " . $account['id'] . ", Error" . json_encode($exception->getMessage());
                continue;
            }
            sleep(2);
            $delivered = $row['stats']['Total Sent'] - $row['stats']['Soft Bounces'] - $row['stats']['Hard Bounces'] - $row['stats']['Total Dropped'];
            $totalstats['uniqueClicks'] += abs(isset($row['stats']['Unique Clicks']) ? $row['stats']['Unique Clicks'] : 0);
            $totalstats['clicks'] += abs(isset($row['stats']['Total Clicks']) ? $row['stats']['Total Clicks'] : 0);
            $totalstats['delivered'] += abs($delivered);
            $totalstats['requests'] += abs(isset($row['stats']['Total Sent']) ? $row['stats']['Total Sent'] : 0);
            $totalstats['softBounces'] += abs(isset($row['stats']['Soft Bounces']) ? $row['stats']['Soft Bounces'] : 0);
            $totalstats['hardBounces'] += abs(isset($row['stats']['Hard Bounces']) ? $row['stats']['Hard Bounces'] : 0);
            $totalstats['uniqueOpens'] += abs(isset($row['stats']['Unique Opens']) ? $row['stats']['Unique Opens'] : 0);
            $totalstats['viewed'] += abs(isset($row['stats']['Total Opens']) ? $row['stats']['Total Opens'] : 0);
            $totalstats['blocked'] += abs(isset($row['stats']['Total Dropped']) ? $row['stats']['Total Dropped'] : 0);
            $totalstats['unsubscribed'] += abs(isset($row['stats']['Total Unsubscribes']) ? $row['stats']['Total Unsubscribes'] : 0);
            $totalstats['spamReports'] += abs(isset($spamReports) ? $spamReports : 0);
            $campaignreqs += abs(isset($row['stats']['Total Sent']) ? $row['stats']['Total Sent'] : 0);
        }
        $report[] = "# of campaign emails: " . $campaignreqs;
    }
    else
    {
        $sql = "DELETE FROM mpz_email_usage WHERE user_id = '".$account['id']."' AND type='total'";
        $pdo->query($sql, [], 1);
        $report[] = "No campaign email data is set... (thus no campaigns sent?)";
    }
    $report[] = "Email requests sent: " . ($totalstats['requests']??0);
    if (isset($totalstats['requests']) && $totalstats['requests'] > 0)
    {
        $date = new \DateTime();
        $sql = "DELETE FROM mpz_email_usage WHERE user_id = '".$account['id']."' AND type='total'";
        $pdo->query($sql, [], 1);
        $pdo->insertDataToDb('mpz_email_usage', 
            [
            'type' => 'total', 
            'user_id' => $account['id'], 
            'unique_clicks' => $totalstats['uniqueClicks'], 
            'clickers' => $totalstats['clicks'], 
            'delivered' => $totalstats['delivered'], 
            'sent' => $totalstats['requests'], 
            'soft_bounces' => $totalstats['softBounces'], 
            'hard_bounces' => $totalstats['hardBounces'], 
            'unique_views' => $totalstats['uniqueOpens'], 
            'complaints' => $totalstats['spamReports'], 
            'viewed' => $totalstats['viewed'], 
            'blocked' => $totalstats['blocked'], 
            'invalid' => $totalstats['invalid'], 
            'unsubscribed' => $totalstats['unsubscribed'], 
            'created_at' => $date->format('Y-m-d H:i:s') 
            ]
        );

    }
    // Bulk insert all missing data in user_email_content
    if (!empty($userEmailContentsArray))
    {
        $campaignIDs = array_keys($userEmailContentsArray);
        $pdo->query("DELETE  FROM user_email_content WHERE campaignID IN ('" . implode("','", $campaignIDs) . "')", [], 2);
            // Insert 500 raw in single query
            $userEmailContentsArrayAll = array_chunk($userEmailContentsArray, 500);
            foreach ($userEmailContentsArrayAll as $userEmailContentsArray)
            {
                $DataArr = array();
                foreach ($userEmailContentsArray as $userEmailContentsArrayEach)
                {
                    $fieldVal1 = addslashes($userEmailContentsArrayEach['campaignID']);
                    $fieldVal2 = $userEmailContentsArrayEach['user_id'];
                    $fieldVal3 = addslashes($userEmailContentsArrayEach['email_content']);
                    $fieldVal4 = addslashes($userEmailContentsArrayEach['date_sent']);
                    $fieldVal5 = $userEmailContentsArrayEach['spam_score'];
                    $fieldVal6 = $userEmailContentsArrayEach['flagged'];
                    $fieldVal7 = addslashes($userEmailContentsArrayEach['subject']);
                    $fieldVal8 = $userEmailContentsArrayEach['stats'];
                    $DataArr[] = "('$fieldVal1', '$fieldVal2', '$fieldVal3', '$fieldVal4', '$fieldVal5', '$fieldVal6', '$fieldVal7', '$fieldVal8')";
                }
                $sql = "INSERT INTO user_email_content (campaignID, user_id, email_content, date_sent, spam_score, flagged, subject, stats) VALUES ";
                $sql .= implode(',', $DataArr);
                // If content have smiley, need execute
                $pdo->conn->exec("set names utf8mb4");
                $query = $pdo->query($sql, []);
            }
    }
    sleep(1); //to not hammer the API server
}
echo "<br />done";

