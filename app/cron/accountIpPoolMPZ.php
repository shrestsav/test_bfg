<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 32;

use app\config\Database;
use Pheanstalk\Pheanstalk;
use app\integrations\MPZMail;
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../integrations/MPZMail.php';
require_once __DIR__ . '/../vendor/autoload.php';

/*
    Cron run every week.
    Responsible for
    1) Getting accounts out of sandbox mode
    2) Switching mailserver pool for sandbox accounts
    3) Swtching accounts mailserver pools
    To run the cron manually use - cd app/cron && php accountIpPoolMPZ.php command
        For ME users
        Pool 1: "ME Sandbox" - 2 IPs
        Pool 2: "ME Good Pool" 80 - 100 - 2 IPs
        Pool 3: "ME Bad Pool" - 70 - 80 - 2IPs
        For MP users
        Pool 4: "MP good sandbox" - 1 IP
        Pool 5: "MP bad sandbox" - 1 IP
        Pool 6: "MP 90+" - 1 IP
        Pool 7: "MP 80 - 90" - 1 IP
        Pool 8: "MP 70 - 80" - 1 IP
    score < 70 will unapprove account from MPZ
*/
$pdo = new Database();
$pdo->getConnection();

$config = getConfigs();

$report = array();

$sql = "SELECT u.*, eu.delivered, eu.unique_clicks, eu.clickers, eu.complaints, eu.sent, eu.soft_bounces, eu.hard_bounces, eu.unique_views, mmsp.type AS pool_type, mmsp.pool_id  FROM users AS u
            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
            LEFT JOIN has_mpz_mail_server_pool AS hmmsp ON hmmsp.user_id = u.id
            LEFT JOIN mpz_mail_server_pools AS mmsp ON mmsp.id = hmmsp.mpz_pool_id
            WHERE eu.type = 'total'
            AND u.mpz_username != ''";

$users = $pdo->query($sql, [], 2);

//lets make sure they are unique
$accounts = array();
foreach ($users as $k => $val)
{
    if (!isset($accounts[$val['id']]))
    { //first row of this user
        $accounts[$val['id']] = $val;
    }
}
unset($users);
$mPZMailMain = new MPZMail($config['mpz_api_url']);
$now = time();
$apicallcount = 0;
$c = 0;
$mpzPoolMpping = get_mpz_pool_mapping();
// define thresholds for sandbox switch
$openRateThreshold = 5;
$spamRateThreshold = 0.1;
$hardBounceRateThreshold = 5;
$softBounceRateThreshold = 30;
foreach ($accounts as $account)
{
    $c++;
    $memusagembs = memory_get_usage() / 1024 / 1024;
    if ($memusagembs >= $memoryLimit)
    {
        errorLog('we ran out of memory (' . $memoryLimit . ' MB) after ' . $c . ' accounts, exiting', 'HIGH', __FILE__, __LINE__);
        $report[] = "<br /><br />CRITICAL: process stopped due memory exhaustion ($memusagembs MB; Max set $memoryLimit MB) after $c accounts (from total " . count($accounts) . " )";
        break; //break loop to finish off and still send report
        
    }

    echo "<br /><br />DEBUG MailServer Pool cron: Account ID: " . $account['email'] . " Sender Score:" . $account['sender_score'];
    $report[] = "<br />User ($c): " . $account['email'] . " (UserID: " . $account['id'] . ") - Current score: " . $account['sender_score'];

    // Slow down to reduce api call per minute
    $timecheck = time();
    $diff = ($timecheck - $now) / 60;
    if ($apicallcount > 350 && $diff < 1)
    {

        $pdo = null;
        $report[] = "API limit protector activated... (sleeping 60 sec)";
        sleep(60);
        $now = time();
        $apicallcount = 0;
    }
    if (($timecheck - $now / 60) > 1)
    {
        $now = time();
        $apicallcount = 0;
    }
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
    // If user is in onboarding period
    if ($account['onboarding_period'] == 1)
    {
        // First check if user can get out of sandbox mode
        $openRateTotal = 0;
        $spamRateTotal = 0;
        if ($account['delivered'] > 0)
        {
            $openRateTotal = ($account['unique_views'] / $account['delivered']) * 100; //avg openrate since beginning
            $spamRateTotal = ($account['complaints'] / $account['delivered']) * 100; //avg spamrate since beginning
            
        }

        $hardBounceRateTotal = 0;
        if ($account['sent'] > 0)
        {
            $hardBounceRateTotal = ($account['hard_bounces'] / $account['sent']) * 100; //avg hard bounce rate since..
            
        }
        //how old is the account in days
        $date1 = new \DateTime($account['created_at']);
        $date2 = new \DateTime("now");
        $interval = $date1->diff($date2);
        // if user stats are good enough and at least 10000 emails sent and at least 4 weeks old we will turn off onboarding period
        if ($account['sent'] > 10000 && $openRateTotal > 5 && $spamRateTotal < 0.1 && $hardBounceRateTotal < 2 && $interval->days > 30)
        {
            // turn off the onboarding
            $sql = "UPDATE users SET onboarding_period = '0' WHERE id = :userid";
            $pdo->query($sql, [":userid" => $account['id']]);
            // Set onboarding_period = 0, So user will be assigned with corresponding mailserver pool in below code
            $account['onboarding_period'] = 0;
        }
        // User is in onboarding_period and we need to check if pool switch needed.
        else
        {
            // Get user type
            $userType = get_user_type($account['id']);
            // Sql to get new mailserver pool
            $newPoolsql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
            // Intially keep it as NULL
            $type = NULL;
            switch ($userType)
            {
                // If user is a ME user, Then we need to make sure, user assigned to correct snadbox mailserver pool, Only one mailserver pool for ME sandbox
                case 'ME':
                    $type = 1;
                break;
                // User is MP, So need to check user for mailserver pool switch    
                case 'MP':
                    //user is already on good Mailserver
                    if ($account["pool_type"] == 4)
                    {
                        // if account is older than 30 days
                        if ($account["created_at"] < date("Y-m-d H:i:s", strtotime("-30 days")))
                        {
                            // get user's last month stats
                            $userStatsSql = "SELECT sent, unique_views, complaints, delivered, soft_bounces, hard_bounces FROM mpz_email_usage WHERE user_id = :userId AND type = 'day' AND DATE(created_at) > :30daysAgo";
                            $userStats = $pdo->query($userStatsSql, [":userId" => $account["id"], ":30daysAgo" => date("Y-m-d", strtotime("-30 days")) ], 2);

                            // if last 30 days stats were not found
                            if (!is_array($userStats) || count($userStats) < 1)
                            {
                                logError("User stats for last 30 days were not found.User ID {$account["id"]}", __FILE__, __LINE__);
                                break;
                            }
                            if (!is_numeric($userStats[0]["delivered"]))
                            {
                                //no stats - nothing sent..
                                break;
                            }

                            $userLastMonthOpenRate = $userLastMonthSpamRate = $userLastMonthHardBounceRate = $userLastMonthSoftBounceRate = $totalDelivered = 0;

                            // sum up all stats to calculate avg
                            foreach ($userStats as $k => $stat)
                            {
                                if ($stat["delivered"] > 0)
                                {
                                    $totalDelivered += $stat["delivered"];
                                    $userLastMonthOpenRate += number_format(($stat["unique_views"] / $stat["delivered"]) * 100, 1);
                                    $userLastMonthSpamRate += number_format(($stat["complaints"] / $stat["delivered"]) * 100, 1);
                                }

                                if ($stat["sent"] > 0)
                                {
                                    $userLastMonthHardBounceRate += number_format(($stat["hard_bounces"] / $stat["sent"]) * 100, 1);
                                    $userLastMonthSoftBounceRate += number_format(($stat["soft_bounces"] / $stat["sent"]) * 100, 1);
                                }
                            }

                            // calculate avg stats
                            $userLastMonthOpenRate = number_format($userLastMonthOpenRate / count($userStats) , 1);
                            $userLastMonthSpamRate = number_format($userLastMonthSpamRate / count($userStats) , 3);
                            $userLastMonthHardBounceRate = number_format($userLastMonthHardBounceRate / count($userStats) , 2);
                            $userLastMonthSoftBounceRate = number_format($userLastMonthSoftBounceRate / count($userStats) , 1);

                            // add stats to report
                            $report[] = "Account created more than 30 days ago and is on good Mailserver";
                            $report[] = "Open rate: {$userLastMonthOpenRate}%";
                            $report[] = "Spam rate: {$userLastMonthSpamRate}%";
                            $report[] = "Hard bounce rate: {$userLastMonthHardBounceRate}%";
                            $report[] = "Soft bounce rate: {$userLastMonthSoftBounceRate}%";
                            // if any of threshold fails move user to bad Mailserver
                            if ($totalDelivered > 15 && ($userLastMonthOpenRate < $openRateThreshold || $userLastMonthSpamRate > $spamRateThreshold || $userLastMonthHardBounceRate > $hardBounceRateThreshold || $userLastMonthSoftBounceRate > $softBounceRateThreshold))
                            {
                                // update user sandbox Mailserver from good to bad one
                                $report[] = "Moved account to bad sandbox Mailserver";
                                $type = 5;
                            }
                        }
                        //account is older than 7 days but younger than 30 days
                        elseif ($account["created_at"] > date("Y-m-d H:i:s", strtotime("-30 days")) && $account["created_at"] < date("Y-m-d H:i:s", strtotime("-7 days")))
                        {
                            // get user's last 7 days stats
                            $userStatsSql = "SELECT sent, unique_views, complaints, delivered, soft_bounces, hard_bounces FROM mpz_email_usage WHERE user_id = :userId AND type = 'day' AND DATE(created_at) > :7daysAgo";
                            $userStats = $pdo->query($userStatsSql, [":userId" => $account["id"], ":7daysAgo" => date("Y-m-d", strtotime("-7 days")) ], 2);

                            // if last 7 days  stats were not found
                            if (!is_array($userStats) || count($userStats) < 1)
                            {
                                logError("User stats for last 7 days were not found.User ID {$account["id"]}", __FILE__, __LINE__);
                                break;
                            }
                            if (!is_numeric($userStats[0]["delivered"]))
                            {
                                //no stats - nothing sent..
                                break;
                            }

                            $userLast7DaysOpenRate = $userLast7DaysSpamRate = $userLast7DaysHardBounceRate = $userLast7DaysSoftBounceRate = $totalDelivered = 0;

                            // sum up all stats to calculate avg
                            foreach ($userStats as $stat)
                            {
                                if ($stat["delivered"] > 0)
                                {
                                    $totalDelivered += $stat["delivered"];
                                    $userLast7DaysOpenRate += number_format(($stat["unique_views"] / $stat["delivered"]) * 100, 1);
                                    $userLast7DaysSpamRate += number_format(($stat["complaints"] / $stat["delivered"]) * 100, 3);
                                }

                                if ($stat["sent"] > 0)
                                {
                                    $userLast7DaysHardBounceRate += number_format(($stat["hard_bounces"] / $stat["sent"]) * 100, 2);
                                    $userLast7DaysSoftBounceRate += number_format(($stat["soft_bounces"] / $stat["sent"]) * 100, 1);
                                }
                            }

                            // calculate avg stats
                            $userLast7DaysOpenRate = number_format($userLast7DaysOpenRate / count($userStats) , 1);
                            $userLast7DaysSpamRate = number_format($userLast7DaysSpamRate / count($userStats) , 1);
                            $userLast7DaysHardBounceRate = number_format($userLast7DaysHardBounceRate / count($userStats) , 1);
                            $userLast7DaysSoftBounceRate = number_format($userLast7DaysSoftBounceRate / count($userStats) , 1);

                            // add stats to report
                            $report[] = "Account created less than 30 days and more than 7 days ago and is on good Mailserver";
                            $report[] = "Open rate: {$userLast7DaysOpenRate}%";
                            $report[] = "Spam rate: {$userLast7DaysSpamRate}%";
                            $report[] = "Hard bounce rate: {$userLast7DaysHardBounceRate}%";
                            $report[] = "Soft bounce rate: {$userLast7DaysSoftBounceRate}%";
                            // if any of threshold fails move user to bad Mailserver
                            if ($totalDelivered > 15 && ($userLast7DaysOpenRate < $openRateThreshold || $userLast7DaysSpamRate > $spamRateThreshold || $userLast7DaysHardBounceRate > $hardBounceRateThreshold || $userLast7DaysSoftBounceRate > $softBounceRateThreshold))
                            {
                                // update user sandbox Mailserver from good to bad one
                                $report[] = "Moved account to bad sandbox Mailserver";
                                $type = 5;
                            }
                        }
                        //account is less than 7 days old
                        elseif ($account["created_at"] > date("Y-m-d H:i:s", strtotime("-7 days")))
                        {
                            // get user's total stats
                            $userStatsSql = "SELECT sent, unique_views, complaints, delivered, soft_bounces, hard_bounces FROM mpz_email_usage WHERE user_id = :userId AND type = 'total'";
                            $userStats = $pdo->query($userStatsSql, [":userId" => $account["id"]], 1);

                            // if total stats were not found
                            if (!is_array($userStats) || count($userStats) < 1)
                            {
                                logError("User total stats was not found.User ID {$user["id"]}", __FILE__, __LINE__);
                                break;
                            }
                            if (!is_numeric($userStats["delivered"]))
                            {
                                //no stats - nothing sent..
                                break;
                            }

                            $userTotalOpenRate = $userTotalSpamRate = $userTotalHardBounceRate = $userTotalSoftBounceRate = 0;

                            if ($userStats["delivered"] > 0)
                            {
                                $userTotalOpenRate = number_format(($userStats["unique_views"] / $userStats["delivered"]) * 100, 1);
                                $userTotalSpamRate = number_format(($userStats["complaints"] / $userStats["delivered"]) * 100, 3);
                            }

                            if ($userStats["sent"] > 0)
                            {
                                $userTotalHardBounceRate = number_format(($userStats["hard_bounces"] / $userStats["sent"]) * 100, 2);
                                $userTotalSoftBounceRate = number_format(($userStats["soft_bounces"] / $userStats["sent"]) * 100, 1);
                            }

                            // add stats to report
                            $report[] = "Account was created less than 7 days ago and is on good Mailserver";
                            $report[] = "Open rate: {$userTotalOpenRate}%";
                            $report[] = "Spam rate: {$userTotalSpamRate}%";
                            $report[] = "Hard bounce rate: {$userTotalHardBounceRate}%";
                            $report[] = "Soft bounce rate: {$userTotalSoftBounceRate}%";
                            // if any of threshold fails move user to bad Mailserver
                            if ($userStats["delivered"] > 15 && ($userTotalOpenRate < $openRateThreshold || $userTotalSpamRate > $spamRateThreshold || $userTotalHardBounceRate > $hardBounceRateThreshold || $userTotalSoftBounceRate > $softBounceRateThreshold))
                            {
                                // update user sandbox Mailserver from good to bad one
                                $report[] = "Moved account to bad sandbox Mailserver";
                                $type = 5;
                            }
                        }
                    }
                    // Account already in bad pool
                    elseif ($account["pool_type"] == 5)
                    {
                        if ($account["created_at"] < date("Y-m-d H:i:s", strtotime("-90 days")))
                        {
                            // get user's last 90 days stats
                            $userStatsSql = "SELECT sent, unique_views, complaints, delivered, soft_bounces, hard_bounces FROM mpz_email_usage WHERE user_id = :userId AND type = 'day' AND DATE(created_at) > :90daysAgo";
                            $userStats = $pdo->query($userStatsSql, [":userId" => $account["id"], ":90daysAgo" => date("Y-m-d", strtotime("-90 days")) ], 2);
                            // if last 90 days stats were not found
                            if (!is_array($userStats) || count($userStats) < 1)
                            {
                                logError("User last 90 days stats were not found.User ID {$user["id"]}", __FILE__, __LINE__);
                                break;
                            }
                            if (!is_numeric($userStats[0]["delivered"]))
                            {
                                //no stats - nothing sent..
                                break;
                            }
                            $userLast3MonthsOpenRate = $userLast3MonthsSpamRate = $userLast3MonthsHardBounceRate = $userLast3MonthsSoftBounceRate = $totalDelivered = 0;

                            // sum up all stats to calculate avg
                            foreach ($userStats as $stat)
                            {
                                if ($stat["delivered"] > 0)
                                {
                                    $totalDelivered += $stat["delivered"];
                                    $userLast3MonthsOpenRate += number_format(($stat["unique_views"] / $stat["delivered"]) * 100, 1);
                                    $userLast3MonthsSpamRate += number_format(($stat["complaints"] / $stat["delivered"]) * 100, 3);
                                }

                                if ($stat["sent"] > 0)
                                {
                                    $userLast3MonthsHardBounceRate += number_format(($stat["hard_bounces"] / $stat["sent"]) * 100, 2);
                                    $userLast3MonthsSoftBounceRate += number_format(($stat["soft_bounces"] / $stat["sent"]) * 100, 1);
                                }
                            }

                            // calculate avg stats
                            $userLast3MonthsOpenRate = number_format($userLast3MonthsOpenRate / count($userStats) , 1);
                            $userLast3MonthsSpamRate = number_format($userLast3MonthsSpamRate / count($userStats) , 3);
                            $userLast3MonthsHardBounceRate = number_format($userLast3MonthsHardBounceRate / count($userStats) , 3);
                            $userLast3MonthsSoftBounceRate = number_format($userLast3MonthsSoftBounceRate / count($userStats) , 1);

                            // add stats to report
                            $report[] = "Account was created more than 90 days ago and is on bad Mailserver";
                            $report[] = "Open rate: {$userLast3MonthsOpenRate}%";
                            $report[] = "Spam rate: {$userLast3MonthsSpamRate}%";
                            $report[] = "Hard bounce rate: {$userLast3MonthsHardBounceRate}%";
                            $report[] = "Soft bounce rate: {$userLast3MonthsSoftBounceRate}%";
                            // if all stats are good move user to good Mailserver
                            if ($totalDelivered > 30 && ($userLast3MonthsOpenRate > $openRateThreshold && $userLast3MonthsSpamRate < $spamRateThreshold && $userLast3MonthsHardBounceRate < $hardBounceRateThreshold && $userLast3MonthsSoftBounceRate < $softBounceRateThreshold))
                            {
                                // update user sandbox Mailserver from bad to good one
                                $report[] = "Moved account to good sandbox Mailserver";
                                $type = 4;
                            }
                        }
                        else
                        {
                            // get user's total stats
                            $userStatsSql = "SELECT sent, unique_views, complaints, delivered, soft_bounces, hard_bounces FROM mpz_email_usage WHERE user_id = :userId AND type = 'total'";
                            $userStats = $pdo->query($userStatsSql, [":userId" => $account["id"]], 1);

                            // if total stats were not found
                            if (!is_array($userStats) || count($userStats) < 1)
                            {
                                logError("User total stats was not found.User ID {$user["id"]}", __FILE__, __LINE__);
                                break;
                            }

                            $userTotalOpenRate = $userTotalSpamRate = $userTotalHardBounceRate = $userTotalSoftBounceRate = 0;

                            if ($userStats["delivered"] > 0)
                            {
                                $userTotalOpenRate = number_format(($userStats["unique_views"] / $userStats["delivered"]) * 100, 1);
                                $userTotalSpamRate = number_format(($userStats["complaints"] / $userStats["delivered"]) * 100, 3);
                            }

                            if ($userStats["sent"] > 0)
                            {
                                $userTotalHardBounceRate = number_format(($userStats["hard_bounces"] / $userStats["sent"]) * 100, 2);
                                $userTotalSoftBounceRate = number_format(($userStats["soft_bounces"] / $userStats["sent"]) * 100, 1);
                            }

                            // add stats to report
                            $report[] = "Account was created less than 90 days ago and is on bad mailserver pool";
                            $report[] = "Open rate: {$userTotalOpenRate}%";
                            $report[] = "Spam rate: {$userTotalSpamRate}%";
                            $report[] = "Hard bounce rate: {$userTotalHardBounceRate}%";
                            $report[] = "Soft bounce rate: {$userTotalSoftBounceRate}%";
                            // if all stats are above thresholds move user to good mailserver pool
                            if (($userTotalOpenRate > $openRateThreshold and $userStats["delivered"] > 30) && $userTotalSpamRate < $spamRateThreshold && $userTotalHardBounceRate < $hardBounceRateThreshold && $userTotalSoftBounceRate < $softBounceRateThreshold)
                            {
                                // update user sandbox mailserver from bad to good one
                                $report[] = "Moved account to good sandbox mailserver";
                                $type = 4;
                            }
                        }
                    }
                    //should not happen
                    else
                    {
                        $report[] = "Account is on unknown pool type: " . $account["pool_type"] . ", user: " . $account['email'];
                        $report[] = "No pool change done.";
                    }
                break;
            }
            // So here mailserver pool switch needed
            if (!empty($type))
            {
                $pool = $pdo->query($newPoolsql, [':type' => $type], 1);
                if (empty($pool))
                {
                    $report[] = "Error while getting mail server for account  in MPZ, user : " . $account['email'];
                    continue;
                }
                $newpool = $pool['pool_id'];
                //first lets check do we need any change at all??
                if (!empty($account['pool_id']) && $account['pool_id'] == $newpool)
                {
                    //no action is needed at all so lets skip anything else
                    echo "<br />No action is needed, mailserver pool stays the same; next";
                    $report[] = "No action is needed, mailserver pool stays the same; next";
                    continue;
                }
                try
                {
                    $mPZMailMain->associateMailServerPoolToAccount($account['mpz_account_id'], $newpool, $config['mpz_main_user_api_key']);
                    $poolId = $mpzPoolMpping[$newpool]['our_db_mpz_pool_id'];
                    $newPoolType = $mpzPoolMpping[$newpool]['pool_type'];
                    // Update has pool relation for user and mailserver pool
                    $sql = "UPDATE has_mpz_mail_server_pool SET mpz_pool_id=:poolId WHERE user_id=:userId";
                    $pdo->query($sql, ['poolId' => $poolId, 'userId' => $account['id']]);
                    echo "<br />Changing Mailserver pool for ".$account['email']." From ".get_type_of_mailserver_in_words($account['pool_type'])." To ".get_type_of_mailserver_in_words($newPoolType);
                    $report[] = "Changing Mailserver pool for ".$account['email']." From ".get_type_of_mailserver_in_words($account['pool_type'])." To ".get_type_of_mailserver_in_words($newPoolType);
                }
                catch(\Exception $exception)
                {
                    logError("Error while assigning mail server for account  in MPZ, user " . $account['email'], __FILE__, __LINE__, $exception);

                    $message = "Hi support <br />System failed to assign mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $account['email'] . ", mpz :" . $account['mpz_username'] . ", pool : " . $newpool;
                    email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
                    $report[] = "ERROR: Failed to associate account with new pool: $newpool";
                    continue;
                }
            }
            else
            {
                //no action is needed at all so lets skip anything else
                echo "<br />No action is needed, mailserver pool stays the same; next";
                $report[] = "No action is needed, mailserver pool stays the same; next";
                continue;
            }
        }
    }
        //We need the 4 week stats from last 4 week
        // Date 4 week before
        $fourWeekOld = date("Y-m-d", strtotime("-28 days"));
        $sql = "SELECT * FROM mpz_email_usage WHERE user_id = '" . $account['id'] . "' AND type = 'week' AND created_at >= '" . $fourWeekOld . "' ORDER BY id DESC LIMIT 4";
        $weekstats = $pdo->query($sql, [], 2);
        if (!is_array($weekstats)) $weekstats = array();
        $totalstats = ['uniqueClicks' => 0, 'clicks' => 0, 'delivered' => 0, 'requests' => 0, 'softBounces' => 0, 'hardBounces' => 0, 'uniqueOpens' => 0, 'spamReports' => 0, 'viewed' => 0, 'invalid' => 0, 'blocked' => 0, 'unsubscribed' => 0];
        foreach ($weekstats as $stats)
        {
            $totalstats['uniqueClicks'] += $stats['unique_clicks'];
            $totalstats['clicks'] += $stats['clickers'];
            $totalstats['delivered'] += $stats['delivered'];
            $totalstats['requests'] += $stats['sent'];
            $totalstats['softBounces'] += $stats['soft_bounces'];
            $totalstats['hardBounces'] += $stats['hard_bounces'];
            $totalstats['uniqueOpens'] += $stats['unique_views'];
            $totalstats['spamReports'] += $stats['complaints'];
            $totalstats['viewed'] += $stats['viewed'];
            $totalstats['blocked'] += $stats['blocked'];
            $totalstats['invalid'] += $stats['invalid'];
            $totalstats['unsubscribed'] += $stats['unsubscribed'];
        }
        if ($totalstats['requests'] < 500)
        {
            // If last 4 week does not send 500 emails, Then we take one more week and so on in the loop for 5 more week
            $tryCount = 1;
            // Check for at lest 5 more week
            while ($tryCount <= 5)
            {
                $reduceDate = 28 + ($tryCount * 7);
                $oneMoreWeekOldStartDate = date("Y-m-d", strtotime("-" . $reduceDate . " days"));
                $oneMoreWeekOldEndDate = date("Y-m-d", strtotime("-" . ($reduceDate-7) . " days"));
                $sql = "SELECT * FROM mpz_email_usage WHERE user_id = '" . $account['id'] . "' AND type = 'week' AND created_at <= '" . $oneMoreWeekOldEndDate . "' AND created_at >= '" . $oneMoreWeekOldStartDate . "' ORDER BY id DESC LIMIT 1";
                $stats = $pdo->query($sql, [], 1);
                if (!empty($stats))
                {
                    $totalstats['uniqueClicks'] += $stats['unique_clicks'];
                    $totalstats['clicks'] += $stats['clickers'];
                    $totalstats['delivered'] += $stats['delivered'];
                    $totalstats['requests'] += $stats['sent'];
                    $totalstats['softBounces'] += $stats['soft_bounces'];
                    $totalstats['hardBounces'] += $stats['hard_bounces'];
                    $totalstats['uniqueOpens'] += $stats['unique_views'];
                    $totalstats['spamReports'] += $stats['complaints'];
                    $totalstats['viewed'] += $stats['viewed'];
                    $totalstats['blocked'] += $stats['blocked'];
                    $totalstats['invalid'] += $stats['invalid'];
                    $totalstats['unsubscribed'] += $stats['unsubscribed'];
                }
                $tryCount++;
                // Once 500 reached we can exit while loop
                if ($totalstats['requests'] >= 500)
                {
                    break;
                }
            }
            if ($totalstats['requests'] < 300)
            {
                //means not enough emails were sent to do further checking
                echo "<br />Skipping account completely, only sent " . $totalstats['requests'] . " emails in last 9 weeks";
                $report[] = "Skipping account completely, only sent " . $totalstats['requests'] . " emails in last 9 weeks";
                continue;
            }
        }
        $requests = $totalstats['requests'];
        $hardBounces = $totalstats['hardBounces'];
        $softBounces = $totalstats['softBounces'];
        $spamReports = $totalstats['spamReports'];
        $unsubscribed = $totalstats['unsubscribed'];
        $blocked = $totalstats['blocked'];
        $invalid = $totalstats['invalid'];
        $uniqueOpens = $totalstats['uniqueOpens'];
        $uniqueClicks = $totalstats['uniqueClicks'];

        $hardBounceRateLast4Weeks = ($hardBounces / $requests) * 100;
        $softbounceRateLast4Weeks = ($softBounces / $requests) * 100;
        $spamRateLast4Weeks = ($spamReports / $requests) * 100;

        $unsubscribeRateLast4Weeks = ($unsubscribed / $requests) * 100;
        $blockedRateLast4Weeks = ($blocked / $requests) * 100;
        $invalidRateLast4Weeks = ($invalid / $requests) * 100;

        $openRateLast4Weeks = ($uniqueOpens / $requests) * 100;
        $clickRateLast4Weeks = ($uniqueClicks / $requests) * 100;

        echo "<br />Hardbounce: $hardBounceRateLast4Weeks%";
        echo "<br />Softbounce: $softbounceRateLast4Weeks%";
        echo "<br />Spam rate: $spamRateLast4Weeks%";
        echo "<br />Unsub: $unsubscribeRateLast4Weeks%";
        echo "<br />Blocked: $blockedRateLast4Weeks%";
        echo "<br />Invalid: $invalidRateLast4Weeks%";
        echo "<br />Unique opens: $openRateLast4Weeks%";
        echo "<br />Unique clicks: $clickRateLast4Weeks%";
        $report[] = "Sent: $requests";
        $report[] = "Hardbounce: $hardBounceRateLast4Weeks%";
        $report[] = "Softbounce: $softbounceRateLast4Weeks%";
        $report[] = "Spam rate: $spamRateLast4Weeks%";
        $report[] = "Unsub: $unsubscribeRateLast4Weeks%";
        $report[] = "Blocked: $blockedRateLast4Weeks%";
        $report[] = "Invalid: $invalidRateLast4Weeks%";
        $report[] = "Unique opens: $openRateLast4Weeks%"; //== open rate
        $report[] = "Unique clicks: $clickRateLast4Weeks%";

        $previousScore = $account['sender_score'];
        $score = 100;

        //spam complaints
        if ($spamRateLast4Weeks > 0.1)
        {
            // Reduce atleast 50%
            $score -= ($spamRateLast4Weeks * 500); // e.g. .1 x 500 = 50 points deduction
        }
        elseif ($spamRateLast4Weeks > .05)
        {
            // Reduce atleast 20%
            $score -= ($spamRateLast4Weeks * 400); // e.g. .05 x 400 = 20 points deduction
        }
        echo "<br />After spam score: $score";
        $report[] = "After spam score: $score";

        //hardBounces
        if($hardBounceRateLast4Weeks > 15){
            $score -= ($hardBounceRateLast4Weeks * 3); // e.g. 3 x 15 = 45 points deduction
        }
        elseif($hardBounceRateLast4Weeks > 10){
            $score -= ($hardBounceRateLast4Weeks * 2.5); // e.g. 2.5 x 10 = 25 points deduction
        }
        elseif($hardBounceRateLast4Weeks > 5){
            $score -= ($hardBounceRateLast4Weeks * 1.5); // e.g. 1.5 x 5 = 7.5 points deduction
        }
        elseif($hardBounceRateLast4Weeks > 2){
            $score -= ($hardBounceRateLast4Weeks * 1); // e.g. 2 x 1 = 2 points deduction
        }
        elseif($hardBounceRateLast4Weeks > 1){
            $score -= ($hardBounceRateLast4Weeks * .5); // e.g. 1 x .5 = .5 points deduction
        }
        echo "<br />After hardbounce score: $score";
        $report[] = "After hardbounce score $score";

        //soft bounces
        if($softbounceRateLast4Weeks > 10){
            $score -= ($softbounceRateLast4Weeks * 1); // e.g. 1 x 10 = 10 points deduction
        }
        elseif($softbounceRateLast4Weeks > 5){
            $score -= ($softbounceRateLast4Weeks * .8); // e.g. .8 x 5 = 4 points deduction
        }
        elseif($softbounceRateLast4Weeks > 2){
            $score -= ($softbounceRateLast4Weeks * .5); // e.g. 2 x .5 = 1 points deduction
        }
        elseif($softbounceRateLast4Weeks > 1){
            $score -= ($softbounceRateLast4Weeks * .4); // e.g. 1 x .4 = .4 points deduction
        }
        
        echo "<br />After softbounce score: $score";
        $report[] = "After softbounce score $score";

        //blocked and invalid (barely happens)
        $score -= ($blockedRateLast4Weeks * 0.2);
        $score -= ($invalidRateLast4Weeks * 0.2);

        echo "<br />After blocked/invalid score: $score";
        $report[] = "After blocked/invalid score $score";

        //then a few plus points or minus points based on engagement
        //15% is where a user SHOULD be on average
        //open rate > 20% is plus points
        //open rate < 10% is minus points
        //open rate < 5% is mroe minus points
        if ($openRateLast4Weeks > 20)
        {
            $tempG = $openRateLast4Weeks - 20;
            // Allow a maximum 10 point + only
            $tempG = $tempG > 10 ? 10 : $tempG;
            $score += ($tempG);
        }
        elseif ($openRateLast4Weeks < 1)
        {
            $tempG = 15 - $openRateLast4Weeks;
            $score -= ($tempG * .5); //e.g. 14.5 x .5 = 7.25 points deduction
            
        }
        elseif ($openRateLast4Weeks < 2)
        {
            $tempG = 15 - $openRateLast4Weeks;
            $score -= ($tempG * .3); //e.g. 13.5 x .3 = 4.1 points deducted
            
        }
        elseif ($openRateLast4Weeks < 5)
        {
            $tempG = 15 - $openRateLast4Weeks;
            $score -= ($tempG * .1); //e.g. 11 x .1 = 1.1 points deducted
            
        }
        echo "<br />After openrate score: $score";
        $report[] = "After openrate score $score";

        //click rate > 5% is plus
        //click rate < 1 is minus
        if ($clickRateLast4Weeks > 5)
        {
            $tempI = $clickRateLast4Weeks - 5;
            $score += ($tempI * 2);
        }
        $report[] = "After click rate score $score";

        echo "<br />After click rate score: $score";

        $score = round($score);
        if ($score < 1)
        {
            $score = 0;
        }
        if ($score > 100)
        {
            $score = 100;
        }
        echo "<br />Prev score: $previousScore new score: " . round($score);
        $report[] = "Prev score: $previousScore new score: " . round($score);

        // save new score to db
        echo "<br />Setting new sender score: $score (Onboarding: " . $account['onboarding_period'] . " & total delivered: " . $account['delivered'] . ")";
        $pdo->updateDataInDb('users', ['sender_score' => $score], ['id' => $account['id']]);

        if ($account['onboarding_period'] == 1 && $account['delivered'] < 5000)
        {
            //these accounts stay in sandbox
            continue;
        }
        if ($score < 70)
        {
            // Score less than 70 unapprove account
            try
            {
                // deactivate child account
                $response = $mPZMailMain->unApproveAccount($account['mpz_account_id'], $config['mpz_main_user_api_key']);
                $report[] = "Deactivated MPZ for user:" . $account['email'] . ", mpz:" . $account['mpz_username'] . ", score:" . $score;
            }
            catch(\Exception $exception)
            {
                logError("Error while deactivating account statuses in MPZ, acconut:" . $acconut['email'], __FILE__, __LINE__, $exception);
                $report[] = "Error while activating account statuses in MPZ, acconut:" . $acconut['email'];
                $message = "Hi support <br />System failed to deactivate MPZ . Please do this asap manually in MPZ. Buyer email: " . $acconut['email'] . ", mpz: " . $account['mpz_username'];
                email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
            }
            continue;
        }
        if($account['onboarding_period'] == 1) {
            // Below code is for switching mailserver for users outside onboarding period, So onboarding users can skip from here
            continue;
        }
        // determine new pool for account
        $newpool = get_mailserver_pool_id_based_on_sender_score_mpz($account['id'], $score);
        if (empty($newpool))
        {
            $msg = "Could not find the new pool:" . $newpool . " In the mpz_mail_server_pools, score: " . $score . ", For user id " . $account['id'];
            logError($msg . "\n", __FILE__, __LINE__);
            echo $msg . "\n";
            $report[] = $msg . ".";
            continue;
        }
        echo "<br />DEBUG mailserver Pool cron: Acc " . $account['id'] . " New POOL : $newpool";
        $report[] = "New POOL: $newpool";
        //first lets check do we need any change at all??
        if (!empty($account['pool_id']) && $account['pool_id'] == $newpool)
        {
            //no action is needed at all so lets skip anything else
            echo "<br />No action is needed, mailserver pool stays the same; next";
            $report[] = "No action is needed, mailserver pool stays the same; next";
            continue;
        }
        try
        {
            $mPZMailMain->associateMailServerPoolToAccount($account['mpz_account_id'], $newpool, $config['mpz_main_user_api_key']);
            $poolId = $mpzPoolMpping[$newpool]['our_db_mpz_pool_id'];
            $newPoolType = $mpzPoolMpping[$newpool]['pool_type'];
            if (!empty($account['pool_id']))
            {
                // Update has pool relation for user and mailserver pool
                $sql = "UPDATE has_mpz_mail_server_pool SET mpz_pool_id=:poolId WHERE user_id=:userId";
                $pdo->query($sql, ['poolId' => $poolId, 'userId' => $account['id']]);
            }
            else
            {
                $poolInsertSql = "INSERT INTO has_mpz_mail_server_pool (user_id, mpz_pool_id) VALUES (:userid, :poolId)";
                $pdo->query($poolInsertSql, [":userid" => $account['id'], ":poolId" => $poolId]);
            }
            echo "<br />Changing Mailserver pool for ".$account['email']." From ".get_type_of_mailserver_in_words($account['pool_type'])." To ".get_type_of_mailserver_in_words($newPoolType);
            $report[] = "Changing Mailserver pool for ".$account['email']." From ".get_type_of_mailserver_in_words($account['pool_type'])." To ".get_type_of_mailserver_in_words($newPoolType);
        }
        catch(\Exception $exception)
        {
            echo "<br />Failed to associate account with new pool: $newpool Account ID: " . $account['email'];
            logError("Failed to associate account with new pool: $newpool Account ID: " . $account['email'], __FILE__, __LINE__, $exception);

            $subject = "Failed to assign Pool to account!";
            $message = "Hi support
                        <br />System failed to associate new POOL to account email: " . $account['email'] . " (First name: " . $account['first_name'] . ").
                                during  pool switch cron. That means you now manually need to:
                        <br />1. Assign POOL: $newpool 
                        <br /><br />In that order and it needs to be done ASAP. User is not able to use Mailvio atm!
                        <br /><br />Mailvio bot";
            email_to_support($subject, $message, $config);
            $report[] = "ERROR: Failed to associate account with new pool: $newpool";
            continue;
        }
    
}
//sending report
$reportordered = array();
foreach ($report as $k => $part)
{
    //first order on ERRORS
    if (stripos($part, "error:") !== false)
    {
        array_unshift($reportordered, $part); //add at beginning of the array
        
    }
    else
    {
        $reportordered[] = $part;
    }
}
$emailmess = "MPZ Account Pool report started: " . $reportstart;
$emailmess .= "<br />Calculating sender score and associating with mailserver pool for " . count($accounts) . " Users<br /><br />";
foreach ($reportordered as $part)
{
    $emailmess .= $part . "<br />";
}
$emailmess .= "Account  Pool report stopped: " . date('Y-m-d h:i');

//This will be uncommented after testing period 
if ($config['app_domain'] != "mailvio.xyz")
{
    email_to_support_2("Mailvio Deactivated Account/s Report", $emailmess, $config); // to support@mailvio.com
    email_to_support("Mailvio Deactivated Account/s Report", $emailmess, $config); // to mailvio@kvsocial.com
    email_to_techsupport("Mailvio Deactivated Account/s Report", $emailmess, $config); // to steven@kvsocial.com
}
echo "<br />done";