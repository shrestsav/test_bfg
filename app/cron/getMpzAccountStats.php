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

/* cron that gets all MPZ stats for email and creates daily, weekly, monthly and total reports
        To run the cron manually use - cd app/cron && php getMpzAccountStats.php command
        Setup in crontab the job to be executed every day.
        *\/5 0 * * * cd app/cron && php getMpzAccountStats.php >/dev/null 2>&1
*/

$pdo = new Database();
$pdo->getConnection();
$config = getConfigs();
$report = array();
$startReport = date('Y-m-d h:i');
$updateDate = date('Y-m-d');

// Hold values to insert user_email_content table
$userEmailContentsArray = [];
//for 1 user run (via browser only)

$userID = $_GET['userid'];
$singleUserRun = false;
if (!is_numeric($userID)){
    unset($userID);
    //select users that have registered in MPZ and whose credentials validity is true. 
    $sql = "SELECT email, id, mpz_username, mpz_pw, mpz_api_key, mpz_account_id, mpz_auth_token, mpz_auth_token_expire_at FROM users 
            WHERE mpz_credentials_valid = true AND mpz_username != '' AND mpz_username IS NOT NULL AND (mpz_email_usage_last_updated < '$updateDate' OR mpz_email_usage_last_updated IS NULL)";
    $accounts = $pdo->query($sql, [], 2);
    $report[] = "Starting account stats batch (# " . count($accounts) . " of accounts for $updateDate, ENV: " . $config['app_domain'] . ")";
}
else{
    //select the user, with id passed in GET request
    $sql = "SELECT email, id, mpz_username, mpz_pw, mpz_api_key, mpz_account_id, mpz_auth_token, mpz_auth_token_expire_at FROM users 
            WHERE mpz_username != '' AND mpz_username IS NOT NULL AND id = :userid";
    $accounts = $pdo->query($sql, [":userid" => $userID], 2);
    $report[] = "Starting account stats for 1 user: $userID ENV: " . $config['app_domain'] . ")";
    $singleUserRun = true;
}

//don't execute if there's no accounts
if (count($accounts) < 0){
    echo "No users selected for getting accounts";
    errorLog('No users selected for getting accounts', 'HIGH', __FILE__, __LINE__);
    exit;
}

//normally all these db queries should be OUTSIDE the loop
//but because for each account it connects to API and we also don't wanna overwelm the API (400 req per minutes)
//so its ok in this situation
$now = time();
$apic = 0;
$count = 0;
$mPZMailMain = new MPZMail($config['mpz_api_url']);
foreach ($accounts as $account){
    $count++;
    $memusagembs = memory_get_usage() / 1024 / 1024;
    if ($memusagembs >= $memoryLimit){
        errorLog('we ran out of memory (' . $memoryLimit . ' MB) after ' . $count . ' accounts, exiting', 'HIGH', __FILE__, __LINE__);
        $report[] = "<br />CRITICAL: process stopped due memory exhaustion ($memusagembs MB; Max set $memoryLimit MB) after $count accounts (from total " . count($accounts) . " )";
        break; //break loop to finish off and still send report
    }

    echo "<br />--------------------------------------- <br />Updating account " . $account['email'] . " User ID: " . $account['id'];
    $report[] = "<br />--------------------------------------- <br />Updating account stats for: " . $account['email'] . " User ID: " . $account['id'];

    //check if we have not hit more then 150 request per minute
    $timecheck = time();
    $diff = ($timecheck - $now) / 60;
    if ($apic > 350 && $diff < 1){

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
        // Get last 7 days data
        $campaignStats = $mPZMailMain->getCampaignStats($userMpzAuthToken, 7);
        $report[] = "Retrieved last week Campaigns activity success";
        $report[] = "Debug: " . $campaignStats['kyvio-debug'];
        if ($singleUserRun)
        {
            echo "<br />Retrieved last week Campaigns activity success " . count($campaignStats['apiresponse']);
        }
    }
    catch(\Exception $exception)
    {
        logError("Failed to get Campaign stats from last week (" . date('Y-m-d H:i:s') . ") for account " . $account['id'], __FILE__, __LINE__, $exception);
        echo "<br />Failed to get Campaign stats from last week (" . date('Y-m-d H:i:s') . ") for account " . $account['id'];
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
    if (isset($campaignStats['campaigns']))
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
        foreach ($campaignStats['campaigns'] as $k => $row)
        {
            try
            {
                // Get mpz auth token
                $userMpzAuthToken = get_mpz_auth_token($account, $mPZMailMain);
                // This is for getting email content data
                $response = $mPZMailMain->getCampaignDetails($row['id'], $userMpzAuthToken);
                $userEmailContentsArray[$row['id']] = ['campaignID' => $row['id'], 'user_id' => $account['id'], 'subject' => $response['Campaign']['subject']??'', 'email_content' => $response['Campaign']['templateHtml']??'', 'date_sent' => date('Y-m-d H:i:s', strtotime($response['Campaign']['startDate'])) , 'spam_score' => 0, 'flagged' => 0];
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
                $row['stats']['Spam Reports'] = $spamReports;
                $userEmailContentsArray[$row['id']]['stats'] = json_encode($row['stats']);
                // Check if Camp already there in DB 
                $alreadyExistingCampaign = $pdo->query("SELECT campaignID, stats  FROM user_email_content WHERE campaignID ='".$row['id']."'", [], 1);
                if(!empty($alreadyExistingCampaign)) {
                    // No new activity in the campaign
                    if($alreadyExistingCampaign['stats'] == json_encode($row['stats'])) {
                        continue;
                    }
                    else {
                        $oldStats = json_decode($alreadyExistingCampaign['stats'], true);
                        if(!empty($oldStats)) {
                            // Update stats, Deduct already counted activity
                            $row['stats']['Hard Bounces'] = $row['stats']['Hard Bounces'] - $oldStats['Hard Bounces'];
                            $row['stats']['Soft Bounces'] = $row['stats']['Soft Bounces'] - $oldStats['Soft Bounces'];
                            $row['stats']['Total Clicks'] = $row['stats']['Total Clicks'] - $oldStats['Total Clicks'];
                            $row['stats']['Total Dropped'] = $row['stats']['Total Dropped'] - $oldStats['Total Dropped'];
                            $row['stats']['Total Opens'] = $row['stats']['Total Opens'] - $oldStats['Total Opens'];
                            $row['stats']['Total Sent'] = $row['stats']['Total Sent'] - $oldStats['Total Sent'];
                            $row['stats']['Total Subscribers'] = $row['stats']['Total Subscribers'] - $oldStats['Total Subscribers'];
                            $row['stats']['Total Unsubscribes'] = $row['stats']['Total Unsubscribes'] - $oldStats['Total Unsubscribes'];
                            $row['stats']['Unique Clicks'] = $row['stats']['Unique Clicks'] - $oldStats['Unique Clicks'];
                            $row['stats']['Unique Opens'] = $row['stats']['Unique Opens'] - $oldStats['Unique Opens'];
                            $row['stats']['Spam Reports'] = $row['stats']['Spam Reports'] - $oldStats['Spam Reports'];
                            $spamReports = $row['stats']['Spam Reports'];
                            $pdo->query("UPDATE user_email_content SET stats='".$userEmailContentsArray[$row['id']]['stats']."' WHERE campaignID ='".$row['id']."'", [], 1);
                            sleep(1);
                        }
                    }
                    //Remove campaign from user email content, Since it is already there in db
                    unset($userEmailContentsArray[$row['id']]);
                }
                $apic++;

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
        $report[] = "No campaign email data is set... (thus no campaigns sent?)";
    }
    $report[] = "Email requests sent: " . ($totalstats['requests']??0);
    if (isset($totalstats['requests']))
    {
        $stats = $totalstats;
        echo "<br/ >Insert day data:";

        //has anything happened?
        $action = false; //nothing happened
        foreach ($stats as $k => $val)
        {
            if ($val > 0)
            {
                $action = true; //yay action
                break;
            }
        }
        if ($action === false)
        {
            echo "<br />MPZ API says user has had no email action today (no emails sent), so skipping user";
            $report[] = "User had no email activity at all - all done";
            $updated = date('Y-m-d h:i');
            $sql = "UPDATE users SET mpz_email_usage_last_updated = :updated WHERE id = :userid ";
            $params = array(
                ':updated' => $updated,
                ':userid' => $account['id']
            );
            $pdo->query($sql, $params);

            //this is dramatically going to save us db entries (and thus space)
            continue;
        }

        //check to prevent double run and double inserts
        //we are running this script just after midnight so we need to check for yesterday
        $sql = "SELECT id FROM mpz_email_usage WHERE user_id = '" . $account['id'] . "' AND type='day' AND created_at >= (CURDATE() - INTERVAL 1 DAY)";
        $chk = $pdo->query($sql, [], 1);
        if (is_numeric($chk['id']))
        {
            //skip this user. Entry already exists for today
            echo "<br />Skipping user, entry exists for yesterday already. Account: " . $account['id'] . ". Date: " . date('Y-m-d H:i:s');
            $report[] = "Skipping user, entry exists for yesterday already";

            $updated = date('Y-m-d h:i');
            $sql = "UPDATE users SET mpz_email_usage_last_updated = :updated WHERE id = :userid ";
            $params = array(
                ':updated' => $updated,
                ':userid' => $account['id']
            );
            $pdo->query($sql, $params);
            continue;
        }

        $date = new \DateTime();
        $date->sub(new \DateInterval('P1D'));
        $pdo->insertDataToDb('mpz_email_usage', ['type' => 'day', 'user_id' => $account['id'], 'unique_clicks' => $stats['uniqueClicks'], 'clickers' => $stats['clicks'], 'delivered' => $stats['delivered'], 'sent' => $stats['requests'], 'soft_bounces' => $stats['softBounces'], 'hard_bounces' => $stats['hardBounces'], 'unique_views' => $stats['uniqueOpens'], 'complaints' => $stats['spamReports'], 'viewed' => $stats['viewed'], 'blocked' => $stats['blocked'], 'invalid' => $stats['invalid'], 'unsubscribed' => $stats['unsubscribed'], 'created_at' => $date->format('Y-m-d H:i:s') ]);

        $report[] = "Stats inserted into db as day report for " . $date->format('Y-m-d H:i:s') . ": requests " . $stats['requests'] . " delivered: " . $stats['delivered'];
        //now also create the different reports
        //update the total report
        //first quick check if total report entry exists; and if not create it
        $sql = "SELECT id FROM mpz_email_usage WHERE type = 'total' AND user_id = '" . $account['id'] . "' LIMIT 1 ";
        $chk = $pdo->query($sql, [], 1);
        if (!is_numeric($chk['id']))
        {
            $sql = "SELECT * FROM mpz_email_usage WHERE type = 'day' AND user_id = '" . $account['id'] . "' AND created_at !='" . $date->format('Y-m-d H:i:s') . "'";
            $prevdata = $pdo->query($sql, [], 2);

            $oldtots = array();
            $oldtots['unique_clicks'] = 0;
            $oldtots['clickers'] = 0;
            $oldtots['delivered'] = 0;
            $oldtots['sent'] = 0;
            $oldtots['soft_bounces'] = 0;
            $oldtots['hard_bounces'] = 0;
            $oldtots['unique_views'] = 0;
            $oldtots['complaints'] = 0;
            $oldtots['viewed'] = 0;
            $oldtots['blocked'] = 0;
            $oldtots['invalid'] = 0;
            $oldtots['unsubscribed'] = 0;

            if (is_array($prevdata) && count($prevdata) > 0)
            {
                foreach ($prevdata as $k => $row)
                {
                    $oldtots['unique_clicks'] += $row['unique_clicks'];
                    $oldtots['clickers'] += $row['clickers'];
                    $oldtots['delivered'] += $row['delivered'];
                    $oldtots['sent'] += $row['sent'];
                    $oldtots['soft_bounces'] += $row['soft_bounces'];
                    $oldtots['hard_bounces'] += $row['hard_bounces'];
                    $oldtots['unique_views'] += $row['unique_views'];
                    $oldtots['complaints'] += $row['complaints'];
                    $oldtots['viewed'] += $row['viewed'];
                    $oldtots['blocked'] += $row['blocked'];
                    $oldtots['invalid'] += $row['invalid'];
                    $oldtots['unsubscribed'] += $row['unsubscribed'];
                }
            }

            $sql = "INSERT INTO mpz_email_usage (user_id, type, unique_clicks, clickers, delivered, sent, soft_bounces, hard_bounces, unique_views, complaints, viewed, blocked, invalid, unsubscribed)
                        VALUES('" . $account['id'] . "', 'total', '" . $oldtots['unique_clicks'] . "', '" . $oldtots['clickers'] . "', '" . $oldtots['delivered'] . "',
                            '" . $oldtots['sent'] . "', '" . $oldtots['soft_bounces'] . "', '" . $oldtots['hard_bounces'] . "', '" . $oldtots['unique_views'] . "',
                            '" . $oldtots['complaints'] . "', '" . $oldtots['viewed'] . "', '" . $oldtots['blocked'] . "', '" . $oldtots['invalid'] . "',
                            '" . $oldtots['unsubscribed'] . "')";
            $pdo->query($sql, []);
            $report[] = "Total report did not yet exists; created";
        }

        $sql = "UPDATE mpz_email_usage SET
                    unique_clicks = unique_clicks + :unique_clicks,
                    clickers      = clickers + :clickers,
                    delivered     = delivered + :delivered,
                    sent          = sent + :sent,
                    soft_bounces  = soft_bounces + :soft_bounces,
                    hard_bounces  = hard_bounces + :hard_bounces,
                    unique_views  = unique_views + :unique_views,
                    complaints    = complaints + :complaints,
                    viewed        = viewed + :viewed,
                    blocked       = blocked + :blocked,
                    invalid       = invalid + :invalid,
                    unsubscribed  = unsubscribed + :unsubscribed
                    WHERE type='total' AND user_id = '" . $account['id'] . "' ";

        $params = array(
            ':unique_clicks' => $stats['uniqueClicks'],
            ':clickers' => $stats['clicks'],
            ':delivered' => $stats['delivered'],
            ':sent' => $stats['requests'],
            ':soft_bounces' => $stats['softBounces'],
            ':hard_bounces' => $stats['hardBounces'],
            ':unique_views' => $stats['uniqueOpens'],
            ':complaints' => $stats['spamReports'],
            ':viewed' => $stats['viewed'],
            ':blocked' => $stats['blocked'],
            ':invalid' => $stats['invalid'],
            ':unsubscribed' => $stats['unsubscribed']
        );
        $pdo->query($sql, $params);
        $report[] = "Total report updated";
        echo "<br />Updated total reports";

        //check if the week report exist for this week (it won't if user was created on say a tuesday!)
        $lastSunday = date("Y-m-d 00:00:00", strtotime('last sunday'));
        $sql = "SELECT id FROM mpz_email_usage WHERE type = 'week' AND user_id = '" . $account['id'] . "' AND created_at > '{$lastSunday}' LIMIT 1 ";
        $chk = $pdo->query($sql, [], 1);
        if (is_numeric($chk['id']) || date('D') != 'Mon')
        {
            if (!is_numeric($chk['id']))
            {
                $sql = "INSERT INTO mpz_email_usage (user_id, type) VALUES('" . $account['id'] . "', 'week')";
                $pdo->query($sql, []);
                $report[] = "User created mid-week so create week report for partial week";
            }

            //update weekly only last row
            $sql = "UPDATE mpz_email_usage SET
                        unique_clicks = unique_clicks + :unique_clicks,
                        clickers      = clickers + :clickers,
                        delivered     = delivered + :delivered,
                        sent          = sent + :sent,
                        soft_bounces  = soft_bounces + :soft_bounces,
                        hard_bounces  = hard_bounces + :hard_bounces,
                        unique_views  = unique_views + :unique_views,
                        complaints    = complaints + :complaints,
                        viewed        = viewed + :viewed,
                        blocked       = blocked + :blocked,
                        invalid       = invalid + :invalid,
                        unsubscribed  = unsubscribed + :unsubscribed
                        WHERE type='week' AND user_id = '" . $account['id'] . "' ORDER BY id DESC LIMIT 1 ";
            $params = array(
                ':unique_clicks' => $stats['uniqueClicks'],
                ':clickers' => $stats['clicks'],
                ':delivered' => $stats['delivered'],
                ':sent' => $stats['requests'],
                ':soft_bounces' => $stats['softBounces'],
                ':hard_bounces' => $stats['hardBounces'],
                ':unique_views' => $stats['uniqueOpens'],
                ':complaints' => $stats['spamReports'],
                ':viewed' => $stats['viewed'],
                ':blocked' => $stats['blocked'],
                ':invalid' => $stats['invalid'],
                ':unsubscribed' => $stats['unsubscribed']
            );
            $pdo->query($sql, $params);
            echo "<br />Week report updated";
            $report[] = "Week report updated";
        }

        if (date('D') == 'Mon')
        {
            //if it is monday start a new week report
            echo "<br />Its Monday so start new week report for the coming week";
            $sql = "INSERT INTO mpz_email_usage (user_id, type) VALUES('" . $account['id'] . "', 'week')";
            $pdo->query($sql, []);
            $report[] = "Its Monday so start new week report for the coming week";
        }

        //check if the month report exist for this month (it won't if user was created on the 2nd of the month or later)
        $firstofmonth = date("Y-m-d 00:00:00", strtotime('first day of this month'));
        $sql = "SELECT id FROM mpz_email_usage WHERE type = 'month' AND user_id = '" . $account['id'] . "' AND created_at >= '{$firstofmonth}' LIMIT 1 ";
        $chk = $pdo->query($sql, [], 1);
        if (is_numeric($chk['id']) || date('j') != '1')
        {
            //update current monthly report
            if (!is_numeric($chk['id']))
            {
                $sql = "INSERT INTO mpz_email_usage (user_id, type) VALUES('" . $account['id'] . "', 'month')";
                $pdo->query($sql, []);
                $report[] = "Month report entry created - user was created mid-month";
            }

            $sql = "UPDATE mpz_email_usage SET
                        unique_clicks = unique_clicks + :unique_clicks,
                        clickers      = clickers + :clickers,
                        delivered     = delivered + :delivered,
                        sent          = sent + :sent,
                        soft_bounces  = soft_bounces + :soft_bounces,
                        hard_bounces  = hard_bounces + :hard_bounces,
                        unique_views  = unique_views + :unique_views,
                        complaints    = complaints + :complaints,
                        viewed        = viewed + :viewed,
                        blocked       = blocked + :blocked,
                        invalid       = invalid + :invalid,
                        unsubscribed  = unsubscribed + :unsubscribed
                        WHERE type='month' AND user_id = '" . $account['id'] . "' ORDER BY id DESC LIMIT 1 ";
            $params = array(
                ':unique_clicks' => $stats['uniqueClicks'],
                ':clickers' => $stats['clicks'],
                ':delivered' => $stats['delivered'],
                ':sent' => $stats['requests'],
                ':soft_bounces' => $stats['softBounces'],
                ':hard_bounces' => $stats['hardBounces'],
                ':unique_views' => $stats['uniqueOpens'],
                ':complaints' => $stats['spamReports'],
                ':viewed' => $stats['viewed'],
                ':blocked' => $stats['blocked'],
                ':invalid' => $stats['invalid'],
                ':unsubscribed' => $stats['unsubscribed']
            );
            $pdo->query($sql, $params);
            echo "<br />Month report updated";
            $report[] = "month report updated";
        }

        if (date('j') == '1')
        {
            //if it is first of the month start new row
            echo "<br />First of the month start new month report";
            $sql = "INSERT INTO mpz_email_usage (user_id, type) VALUES('" . $account['id'] . "', 'month')";
            $pdo->query($sql, []);
            $report[] = "First of the month, start new month report for coming month";
        }
    }
    $report[] = "Email report done";
    $updated = date('Y-m-d h:i');
    $sql = "UPDATE users SET mpz_email_usage_last_updated = :updated WHERE id = :userid ";
    $params = array(
        ':updated' => $updated,
        ':userid' => $account['id']
    );
    $pdo->query($sql, $params);

    sleep(1); //to not hammer the API server
    
}
// Bulk insert all missing data in user_email_content
if (!empty($userEmailContentsArray))
{
    $campaignIDs = array_keys($userEmailContentsArray);
    $alreadyExistingCampaigns = $pdo->query("SELECT campaignID  FROM user_email_content WHERE campaignID IN ('" . implode("','", $campaignIDs) . "')", [], 2);
    if (!empty($alreadyExistingCampaigns))
    {
        foreach ($alreadyExistingCampaigns as $alreadyExistingCampaignId)
        {
            if (isset($userEmailContentsArray[$alreadyExistingCampaignId['campaignID']]))
            { // Remove already existing email content data from data to insert
                unset($userEmailContentsArray[$alreadyExistingCampaignId['campaignID']]);
            }
        }
    }
    if (!empty($userEmailContentsArray))
    {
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
}

//sending report
$emailmess = "getAccountStats report started at: " . $startReport;
$emailmess .= "<br />Doing stats for " . count($accounts) . " Users<br /><br />";
foreach ($report as $k => $part)
{
    $emailmess .= $part . "<br />";
}
$emailmess .= "<br />Finished report: " . date('Y-m-d h:i');

if ($config['app_domain'] != "mailvio.xyz")
{
    email_to_support('GetAccountStats report', $emailmess, $config);
    
}

echo "<br />done";

