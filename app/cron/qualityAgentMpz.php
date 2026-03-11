<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 64;

use app\config\Database;
use app\integrations\Spamassassin\Client;
use app\integrations\MPZMail;
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../integrations/Sendgrid.php';
require_once __DIR__ . '/../integrations/MPZMail.php';
require_once __DIR__ . '/../integrations/Spamassassin/Client.php';

/*
    This is a cron that acts like a sender quality agent for accounts that are outside the onboarding.
    The goal of this functionality is police our users and protect IP reputation.

    To run the cron manually use - cd app/cron && php qualityAgentMpz.php
    Setup in crontab so that the job is to be executed every dat at 9am
    0 9 * * * cd app/cron && php qualityAgentMpz.php >/dev/null 2>&1
*/
$pdo = new Database();
$pdo->getConnection();
$config = getConfigs();

$report = array();
$repstarted = date('Y-m-d h:i');

/*
Select all people who are NOT in onboarding
*/
$sql = "SELECT DISTINCT u.id, u.email, u.mpz_username, u.mpz_pw, u.mpz_account_id, u.open_rate_review, u.spam_review, u.review_last_credits, u.first_name FROM users AS u
        LEFT JOIN subscriptions AS s ON s.user_id = u.id
        WHERE u.onboarding_period = '0' AND u.mpz_username != ''";
$users = $pdo->query($sql, [], 2);
$now = time();
$count = 0;
$apic = 0;
$mPZMailMain = new MPZMail($config['mpz_api_url']);
foreach ($users as $user)
{
    $count++;
    try
    {
        $mpzAccount = $mPZMailMain->getAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
        if(empty($mpzAccount['Account']) || empty($mpzAccount['Account']['approved'])){
            $mess = "Skipping user already blocked user ".$user['mpz_username']."\n";
            logError($mess, __FILE__, __LINE__);
            $report[] = $mess;
            continue;
        }
        sleep(1);
    }
    catch(\Exception $exception)
    {
        echo "<br />Error " . __LINE__;
        $mess = "MPZ API ERROR ::: In getting user details from mpz ".$user['mpz_username'].", Error : ".$exception->getMessage()."\n";
        logError($mess, __FILE__, __LINE__);
        $report[] = $mess;
        continue;
    }
    $memusagembs = memory_get_usage() / 1024 / 1024;
    if ($memusagembs >= $memoryLimit)
    {
        errorLog('we ran out of memory (' . $memoryLimit . ' MB) after ' . $count . ' accounts, exiting', 'HIGH', __FILE__, __LINE__);
        $report[] = "<br /><br />CRITICAL: process stopped due memory exhaustion ($memusagembs MB; Max set $memoryLimit MB) after $count accounts (from total " . count($users) . " )";
        break; //break loop to finish off and still send report
        
    }

    echo "<br /><br />---------------------------------<br />DEBUG: " . $user['email'];
    $report[] = "<br />User ($count): " . $user['email'];

    //check if we have not hit more then 400 request per minute 3 req are done per loop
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

    //get total status for the user and get for yesterday and this week
    $sql = "SELECT * FROM mpz_email_usage WHERE type = 'total' AND user_id = :userid";
    $params = array(
        ":userid" => $user['id']
    );
    $userEmailStatsTotals = $pdo->query($sql, $params, 1);
    if ($userEmailStatsTotals['delivered'] > 0)
    {
        $openRateTotal = ($userEmailStatsTotals['unique_views'] / $userEmailStatsTotals['delivered']) * 100; //avg openrate since beginning
        $spamRateTotal = ($userEmailStatsTotals['complaints'] / $userEmailStatsTotals['delivered']) * 100; //avg spamrate since beginning
        
    }
    else
    {
        $openRateTotal = false;
        $spamRateTotal = false;
    }
    if ($userEmailStatsTotals['sent'] > 0)
    {
        $hardbouncerateTotal = ($userEmailStatsTotals['hard_bounces'] / $userEmailStatsTotals['sent']) * 100; //avg hard bounce rate since..
        $softbouncerateTotal = ($userEmailStatsTotals['soft_bounces'] / $userEmailStatsTotals['sent']) * 100; //avg soft bounce rate since..
        
    }
    else
    {
        $hardbouncerateTotal = false;
        $spamRateTotal = false;
    }

    //get week stats from current week
    $sql = "SELECT * FROM mpz_email_usage WHERE type = 'week' AND user_id = :userid AND YEARWEEK(`created_at`, 1) = YEARWEEK(CURDATE(), 1)";
    $params = array(
        ":userid" => $user['id']
    );
    $userEmailStatsWeek = $pdo->query($sql, $params, 1);
    if ($userEmailStatsWeek['delivered'] > 0)
    {
        $openRateWeek = ($userEmailStatsWeek['unique_views'] / $userEmailStatsWeek['delivered']) * 100; //avg openrate
        $spamRateWeek = ($userEmailStatsWeek['complaints'] / $userEmailStatsWeek['delivered']) * 100; //avg spamrate
        
    }
    else
    {
        $openRateWeek = false;
        $spamRateWeek = false;
    }

    if ($userEmailStatsWeek['sent'] > 0)
    {
        $hardbouncerateWeek = ($userEmailStatsWeek['hard_bounces'] / $userEmailStatsWeek['sent']) * 100; //avg hard bounce rate
        $softbouncerateWeek = ($userEmailStatsWeek['soft_bounces'] / $userEmailStatsWeek['sent']) * 100; //avg soft bounce rate
        
    }
    else
    {
        $softbouncerateWeek = false;
        $hardbouncerateWeek = false;
    }

    //get day stats from yesterday
    $sql = "SELECT * FROM mpz_email_usage WHERE type = 'day' AND user_id = :userid AND created_at >= CURDATE() - INTERVAL 1 DAY AND created_at < CURDATE();";
    $params = array(
        ":userid" => $user['id']
    );
    $userEmailStatsYesterday = $pdo->query($sql, $params, 1);
    if ($userEmailStatsYesterday['delivered'] > 0)
    {
        $openRateYesterday = ($userEmailStatsYesterday['unique_views'] / $userEmailStatsYesterday['delivered']) * 100; //avg openrate
        $spamRateYesterday = ($userEmailStatsYesterday['complaints'] / $userEmailStatsYesterday['delivered']) * 100; //avg spamrate
        
    }
    else
    {
        $openRateYesterday = false;
        $spamRateYesterday = false;
    }
    if ($userEmailStatsYesterday['sent'] > 0)
    {
        $hardbouncerateYesterday = ($userEmailStatsYesterday['hard_bounces'] / $userEmailStatsYesterday['sent']) * 100; //avg hard bounce rate
        $softbouncerateYesterday = ($userEmailStatsYesterday['soft_bounces'] / $userEmailStatsYesterday['sent']) * 100; //avg soft bounce rate
        
    }
    else
    {
        $hardbouncerateYesterday = false;
        $softbouncerateYesterday = false;
    }

    //first we are doing a daily check to check for big negative spikes in spam rate, hardbounce, open rates
    //we will make checks first check is take inmediate action if volume is big enough (>300 email), 2nd is a warning only
    $vol = 300;
    if ($userEmailStatsYesterday['sent'] > 100)
    { //we only do the checks if user actually sent more than 100 emails otherwise the % rates just don't mean that much
        if ($openRateYesterday && $openRateTotal > 0)
        {
            $or = round($openRateYesterday / $openRateTotal, 2);
            $data = array(
                ":email" => $user['email'],
                ":openrate" => round($or * 100, 2) ,
                ":name" => $user['first_name']
            );

            if ($or < 0.3 && $userEmailStatsYesterday['sent'] > $vol && $openRateYesterday < 3)
            { //means 70%+ decrease of account average on open rate and at least 300 emails sent
                //we set open_rate_review to 1 higher and send a warning email. No further actions is taken
                sendEmail('openRateDay', $data, $config, true);
                $sql = "UPDATE users SET open_rate_review = open_rate_review + 1 WHERE id = '" . $user['id'] . "' AND open_rate_review = '0'";
                $pdo->query($sql, []);
            }
        }

        if ($spamRateYesterday && $spamRateTotal > 0.1)
        {
            $sr = $spamRateYesterday / $spamRateTotal;
            $data = array(
                ":email" => $user['email'],
                ":spamrate" => round($sr * 100, 2) ,
                ":name" => $user['first_name']
            );

            if ($sr > 1.5 && $userEmailStatsYesterday['sent'] > 100 && $spamRateYesterday > 0.08)
            { //means 50% increase of spam rate on normal average
                //we set spam_review to + 1, we deactivate user and send an email to customer & support
                sendEmail('spamRateDay', $data, $config, true);
                $sql = "UPDATE users SET spam_review  = spam_review + 1 WHERE id = '" . $user['id'] . "' AND spam_review = '0'";
                $pdo->query($sql, []);
                $apiCallGood = false;
                try
                {
                    // deactivate child account
                    $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                    $apiCallGood = true;
                    sleep(1);
                }
                catch(\Exception $exception)
                {
                    echo "<br />Error " . __LINE__;
                    $mess = "MPZ API ERROR ::: in de-activating user  " . $user['email'] . " due daily vs total spam rate spike with $sr  (and mpz_user : " . $user['mpz_username'] . "). <br />This must now be set manually asap!";
                    if ($exception !== false && is_object($exception))
                    {
                        $mess .= "<br />Exception data<br />" . json_encode($exception->getMessage());
                    }
                    logError($mess, __FILE__, __LINE__);
                    $report[] = $mess;
                }

                // Email to Support with history
                $deactivationHistorySql = "SELECT reason FROM mpz_user_deactivate_log WHERE user_id = '" . $user['id'] . "'";
                $deactivationHistories = $pdo->query($deactivationHistorySql, [], 2);
                $subject = "Deactivated MPZ user " . $user['mpz_username'];
                $message = "Hi support
                <br />We have deactivated user " . $user['mpz_username'] . " (First name: " . $user['first_name'] . ").From MPZ, Beacuse 50% increase of spam rate on normal average
                <br />";
                if (!empty($deactivationHistories))
                {
                    $message .= "His history of Deactivation : <pre>";
                    foreach ($deactivationHistories as $key => $deactivationHistory)
                    {
                        $message .= ($key + 1) . ") " . $deactivationHistory['reason'] . "\n";
                    }
                    $message .= "</pre>";
                }
                if (!$apiCallGood)
                {
                    $message .= "<br> <strong>IMPORTANT : API call For Deactivating user in MPZ failed. Please manually deactivate the user.</strong>";
                }
                $message .= "<br />Mailvio bot";
                email_to_support($subject, $message, $config); // to mailvio@kvsocial.com
                email_to_support_2($subject, $message, $config); // to support@mailvio.com
                // Add new row
                $insertSql = "INSERT INTO `mpz_user_deactivate_log` (`user_id`, `reason`) VALUES ('" . $user['id'] . "', '50% increase of spam rate on normal average');";
                $pdo->query($insertSql, []);

                $report[] = "Deactivated MPZ for user:" . $user['email'] . ", mpz:" . $user['mpz_username'] . ", beacuse 50% increase of spam rate on normal average";
                echo "<br />Block user for daily spam increase 50%+ ($sr)";
                $apic++;

            }
            elseif ($sr > 1.2 && $spamRateYesterday > 0.08)
            { //means 20-50% increase and at least 100 emails sent
                sendEmail('spamRateDayWarn', $data, $config, true);
                $report[] = "Spam day warning email send (20-50%) " . round($sr * 100, 2);
            }
        }
        if ($hardbouncerateYesterday && $hardbouncerateTotal > 1)
        {
            $hr = $hardbouncerateYesterday / $hardbouncerateTotal;
            $data = array(
                ":email" => $user['email'],
                ":hardbouncerate" => round($hr * 100, 2) ,
                ":name" => $user['first_name']
            );

            if ($hr > 1.5 && $userEmailStatsYesterday['sent'] > 100 && $hardbouncerateYesterday > 2)
            { //means 50% increase of hard bounce rate on normal average and at least 100 emails sent
                //we set spam_review to + 1, we deactivate user and send an email to customer & support
                sendEmail('hardbounceDay', $data, $config, true);
                $sql = "UPDATE users SET spam_review = spam_review + 1 WHERE id = '" . $user['id'] . "' AND spam_review = '0'";
                $pdo->query($sql, []);
                $apiCallGood = false;
                try
                {
                    // Deactivate user
                    $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                    $apiCallGood = true;
                    sleep(1);
                }
                catch(\Exception $exception)
                {
                    echo "<br />Error " . __LINE__;
                    $mess = "MPZ API ERROR ::: in de-activating user  " . $user['email'] . " due daily vs total hardbounce rate spike with $hr  (and mpz_username : " . $user['mpz_username'] . "). <br />This must now be set manually asap!";
                    if ($exception !== false && is_object($exception))
                    {
                        $mess .= "<br />Exception data<br />" . json_encode($exception->getMessage());
                    }
                    logError($mess, __FILE__, __LINE__);
                    $report[] = $mess;
                }
                $report[] = "Deactivated MPZ for user:" . $user['email'] . ", mpz:" . $user['mpz_username'] . ", beacuse daily hardbounce rate spike with $hr";
                // Email to Support with history
                $deactivationHistorySql = "SELECT reason FROM mpz_user_deactivate_log WHERE user_id = '" . $user['id'] . "'";
                $deactivationHistories = $pdo->query($deactivationHistorySql, [], 2);
                $subject = "Deactivated MPZ user " . $user['mpz_username'];
                $message = "Hi support
                        <br />We have deactivated user " . $user['mpz_username'] . " (First name: " . $user['first_name'] . ").From MPZ, Beacuse daily hardbounce rate spike with $hr
                        <br />";
                if (!empty($deactivationHistories))
                {
                    $message .= "His history of Deactivation : <pre>";
                    foreach ($deactivationHistories as $key => $deactivationHistory)
                    {
                        $message .= ($key + 1) . ") " . $deactivationHistory['reason'] . "\n";
                    }
                    $message .= "</pre>";
                }
                if (!$apiCallGood)
                {
                    $message .= "<br> <strong>IMPORTANT : API call For Deactivating user in MPZ failed. Please manually deactivate the user.</strong>";
                }
                $message .= "<br />Mailvio bot";
                email_to_support($subject, $message, $config); // to mailvio@kvsocial.com
                email_to_support_2($subject, $message, $config); // to support@mailvio.com
                // Add new row
                $insertSql = "INSERT INTO `mpz_user_deactivate_log` (`user_id`, `reason`) VALUES ('" . $user['id'] . "', 'Daily hardbounce rate spike with $hr');";
                $pdo->query($insertSql, []);
                $apic++;

            }
            elseif ($hr > 1.2 && $hardbouncerateYesterday > 1.5)
            { //means 20-50% increase in hardbounce compared to normal total avg and at least 100 emaisl sent
                sendEmail('hardbounceDayWarn', $data, $config, true);
                $report[] = "Hardbounce day warning email send (20-50%) " . round($hr * 100, 2);
            }
        } //end hardbounce check
        
    } //end sent more than 100 emails check
    
    //then IF today is Sunday we also do a weekly quality check as per
    //https://app.teamrack.net/books/1/project-mailvio-fa7/page/mailvio-user-quality-agent-blacklist-spam-rules-25b
    if (date('D') == 'Sun')
    {
        //first we go and do check open rate check against last week usage but he must have sent out more than 500 emails
        //users on private IP are not checked at all.
        if ($userEmailStatsWeek['sent'] > $vol)
        {
            //what is current check status?
            switch ($user['open_rate_review'])
            { //0: all good | 1: failed first check | 2: failed 2nd check | .. | 5: 5th check failed account disabled
                    
                case 0: //account is all good not in review
                    if ($openRateWeek < 2)
                    {
                        //mark account in review + sent email
                        $sql = "UPDATE users SET open_rate_review = open_rate_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $data = array(
                            ":email" => $user['email'],
                            ":openrateweek" => round($openRateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('openrateWeek0', $data, $config);
                        $report[] = "Week open rate warn 0: " . round($openRateWeek, 2);
                    }
                break;
                case 1: //failed 1
                    if ($openRateWeek < 2)
                    {
                        //mark account in review + sent email
                        $sql = "UPDATE users SET open_rate_review = open_rate_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $data = array(
                            ":email" => $user['email'],
                            ":openrateweek" => round($openRateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('openrateWeek1', $data, $config);
                        $report[] = "Week open rate warn 1: " . round($openRateWeek, 2);
                    }
                    else
                    { //all good now
                        $sql = "UPDATE users SET open_rate_review = 0 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $report[] = "Week open rate all good " . round($openRateWeek, 2);
                    }
                break;
                case 2: //failed 2 week in a row
                    if ($openRateWeek < 3)
                    {
                        //mark account in review + sent email
                        $sql = "UPDATE users SET open_rate_review = open_rate_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $data = array(
                            ":email" => $user['email'],
                            ":openrateweek" => round($openRateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('openrateWeek2', $data, $config);
                        $report[] = "Week open rate warn 2: " . round($openRateWeek, 2);
                    }
                    else
                    { //all good now
                        $sql = "UPDATE users SET open_rate_review = 0 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $report[] = "Week open rate all good 2: " . round($openRateWeek, 2);
                    }
                break;
                case 3: //failed 3 weeks in a row (4th check)
                    if ($openRateWeek < 3)
                    {
                        //mark account in review + sent email + 7 day pause of emailing
                        $data = array(
                            ":email" => $user['email'],
                            ":openrateweek" => round($openRateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('openrateWeek3', $data, $config);
                        $report[] = "Week open rate warn 3: " . round($openRateWeek, 2);
                        $sql = "UPDATE users SET open_rate_review = open_rate_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $apiCallGood = false;
                        try
                        {
                            // Deactivate user
                            $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                            $apiCallGood = true;
                            sleep(1);
                        }
                        catch(\Exception $exception)
                        {
                            echo "<br />Error " . __LINE__;
                            $mess = "Error: Failed to Deactivate user because its 4th check and open rate is still < 3% for the week average ($openRateWeek%)";
                            if ($exception !== false && is_object($exception))
                            {
                                $mess .= "<br />Exception data<br />" . json_encode($exception->getMessage());
                            }
                            logError($mess, __FILE__, __LINE__);
                            $report[] = $mess;
                        }
                        $mess = "<br />Deactivate user because its 4th check and open rate is still < 3% for the week average ($openRateWeek%)";
                        echo $mess;
                        $report[] = $mess;
                        // Email to Support with history
                        $deactivationHistorySql = "SELECT reason FROM mpz_user_deactivate_log WHERE user_id = '" . $user['id'] . "'";
                        $deactivationHistories = $pdo->query($deactivationHistorySql, [], 2);
                        $subject = "Deactivated MPZ user " . $user['mpz_username'];
                        $message = "Hi support
                            <br />We have deactivated user " . $user['mpz_username'] . " (First name: " . $user['first_name'] . ").From MPZ, Beacuse his 4th check and open rate is still < 3% for the week average ($openRateWeek%)
                            <br />";
                        if (!empty($deactivationHistories))
                        {
                            $message .= "His history of Deactivation : <pre>";
                            foreach ($deactivationHistories as $key => $deactivationHistory)
                            {
                                $message .= ($key + 1) . ") " . $deactivationHistory['reason'] . "\n";
                            }
                            $message .= "</pre>";
                        }
                        if (!$apiCallGood)
                        {
                            $message .= "<br> <strong>IMPORTANT : API call For Deactivating user in MPZ failed. Please manually deactivate the user.</strong>";
                        }
                        $message .= "<br />Mailvio bot";
                        email_to_support($subject, $message, $config); // to mailvio@kvsocial.com
                        email_to_support_2($subject, $message, $config); // to support@mailvio.com

                        // Add new row
                        $insertSql = "INSERT INTO `mpz_user_deactivate_log` (`user_id`, `reason`) VALUES ('" . $user['id'] . "', '4th check and open rate is still < 3% for the week average ($openRateWeek%)');";
                        $pdo->query($insertSql, []);

                        $apic++;
                    }
                    else
                    { //all good now
                        $sql = "UPDATE users SET open_rate_review = 0 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $report[] = "Week open rate 3 all good: " . round($openRateWeek, 2);
                    }

                break;
                case $user['open_rate_review'] >= 4: //failed 4 weeks in a row (5th check)
                    if ($openRateWeek < 3)
                    {
                        //That was the last straw account is disabled and must plee with our support and provide a thorough plan to radically change things
                        $data = array(
                            "email" => $user['email'],
                            "openrateweek" => round($openRateWeek, 2) ,
                            "name" => $user['first_name']
                        );
                        sendEmail('openrateWeek4', $data, $config);
                        $report[] = "Week open rate warn 4: " . round($openRateWeek, 2);
                        $sql = "UPDATE users SET open_rate_review = open_rate_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $apiCallGood = false;
                        try
                        {
                            // Deactivate user
                            $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                            $apiCallGood = true;
                        }
                        catch(\Exception $exception)
                        {
                            echo "<br />Error " . __LINE__;
                            $mess = "MPZ API ERROR ::: in de-activating user  " . $user['email'] . " due 5th check and open rate is still < 3% for the week average ($openRateWeek%)  (and mpz_user : " . $user['mpz_username'] . "). <br />This must now be set manually asap!";
                            if ($exception !== false && is_object($exception))
                            {
                                $mess .= "<br />Exception data<br />" . json_encode($exception->getMessage());
                            }
                            logError($mess, __FILE__, __LINE__);
                            $report[] = $mess;
                        }
                        $mess = "<br />Deactivate user because its 5th check and open rate is still < 3% for the week average ($openRateWeek%)";
                        echo $mess;
                        $report[] = $mess;
                        // Email to Support with history
                        $deactivationHistorySql = "SELECT reason FROM mpz_user_deactivate_log WHERE user_id = '" . $user['id'] . "'";
                        $deactivationHistories = $pdo->query($deactivationHistorySql, [], 2);
                        $subject = "Deactivated MPZ user " . $user['mpz_username'];
                        $message = "Hi support
                            <br />We have deactivated user " . $user['mpz_username'] . " (First name: " . $user['first_name'] . ").From MPZ, Beacuse his 5th check and open rate is still < 3% for the week average ($openRateWeek%)
                            <br />";
                        if (!empty($deactivationHistories))
                        {
                            $message .= "His history of Deactivation : <pre>";
                            foreach ($deactivationHistories as $key => $deactivationHistory)
                            {
                                $message .= ($key + 1) . ") " . $deactivationHistory['reason'] . "\n";
                            }
                            $message .= "</pre>";
                        }
                        if (!$apiCallGood)
                        {
                            $message .= "<br> <strong>IMPORTANT : API call For Deactivating user in MPZ failed. Please manually deactivate the user.</strong>";
                        }
                        $message .= "<br />Mailvio bot";
                        email_to_support($subject, $message, $config); // to mailvio@kvsocial.com
                        email_to_support_2($subject, $message, $config); // to support@mailvio.com

                        // Add new row
                        $insertSql = "INSERT INTO `mpz_user_deactivate_log` (`user_id`, `reason`) VALUES ('" . $user['id'] . "', '5th check and open rate is still < 3% for the week average ($openRateWeek%)');";
                        $pdo->query($insertSql, []);
                        sleep(1);
                        $apic++;
                    }
                    else
                    { //all good now
                        $sql = "UPDATE users SET open_rate_review = 0 WHERE id = " . $user['id'] . "";
                        $pdo->query($sql, []);
                        $report[] = "Week open rate all good 4: " . round($openRateWeek, 2);
                    }
                break;
            }
        }
        //then we will run checks against spam rate and hard bounce rate
        //user must have sent at least 300 emails in last week and users on private IP will be ignored
        if ($userEmailStatsWeek['sent'] > $vol)
        {
            switch ($user['spam_review'])
            {
                case 0: //first check
                    if ($hardbouncerateWeek > 3.99 || $spamRateWeek > 0.1)
                    {
                        //mark account in review + sent email
                        $sql = "UPDATE users SET spam_review = spam_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $data = array(
                            ":email" => $user['email'],
                            ":spamrateweek" => round($spamRateWeek, 2) ,
                            ":hbrateweek" => round($hardbouncerateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('spamrateWeek0', $data, $config);
                        $report[] = "Week spam/hardbounce rate warn 0. Spam " . round($spamRateWeek, 2) . " HB: " . round($hardbouncerateWeek, 2);
                    }
                break;
                case 1: //2nd check
                    if ($hardbouncerateWeek > 2.99 || $spamRateWeek > 0.1)
                    {
                        $data = array(
                            ":email" => $user['email'],
                            ":spamrateweek" => round($spamRateWeek, 2) ,
                            ":hbrateweek" => round($hardbouncerateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('spamrateWeek1', $data, $config);
                        $report[] = "Week spam/hardbounce rate warn 1. Spam " . round($spamRateWeek, 2) . " HB: " . round($hardbouncerateWeek, 2);

                        //mark account in review + sent email + 7 day pause of emailing
                        $sql = "UPDATE users SET spam_review = spam_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $apiCallGood = false;
                        try
                        {
                            // Deactivate user
                            $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                            $apiCallGood = true;
                            sleep(1);
                        }
                        catch(\Exception $exception)
                        {
                            echo "<br />Error " . __LINE__;
                            $mess = "MPZ API ERROR ::: in de-activating user  " . $user['email'] . " spam week time-out.  HB: $hardbouncerateWeek%, Spam: $spamRateWeek% for the week average.(and mpz_user : " . $user['mpz_username'] . "). <br />This must now be set manually asap!";
                            if ($exception !== false && is_object($exception))
                            {
                                $mess .= "<br />Exception data<br />" . json_encode($exception->getMessage());
                            }
                            logError($mess, __FILE__, __LINE__);
                            $report[] = $mess;
                        }
                        $mess = "<br />Deactivate user because his 2nd spamrates are too high. HB: $hardbouncerateWeek%, Spam: $spamRateWeek% for the week average. ";
                        echo $mess;
                        $report[] = $mess;
                        // Email to Support with history
                        $deactivationHistorySql = "SELECT reason FROM mpz_user_deactivate_log WHERE user_id = '" . $user['id'] . "'";
                        $deactivationHistories = $pdo->query($deactivationHistorySql, [], 2);
                        $subject = "Deactivated MPZ user " . $user['mpz_username'];
                        $message = "Hi support
                            <br />We have deactivated user " . $user['mpz_username'] . " (First name: " . $user['first_name'] . ").From MPZ, Beacuse his 2nd spamrates are too high. HB: $hardbouncerateWeek%, Spam: $spamRateWeek% for the week average
                            <br />";
                        if (!empty($deactivationHistories))
                        {
                            $message .= "His history of Deactivation : <pre>";
                            foreach ($deactivationHistories as $key => $deactivationHistory)
                            {
                                $message .= ($key + 1) . ") " . $deactivationHistory['reason'] . "\n";
                            }
                            $message .= "</pre>";
                        }
                        if (!$apiCallGood)
                        {
                            $message .= "<br> <strong>IMPORTANT : API call For Deactivating user in MPZ failed. Please manually deactivate the user.</strong>";
                        }
                        $message .= "<br />Mailvio bot";
                        email_to_support($subject, $message, $config); // to mailvio@kvsocial.com
                        email_to_support_2($subject, $message, $config); // to support@mailvio.com

                        // Add new row
                        $insertSql = "INSERT INTO `mpz_user_deactivate_log` (`user_id`, `reason`) VALUES ('" . $user['id'] . "', '2nd spamrates are too high. HB: $hardbouncerateWeek%, Spam: $spamRateWeek% for the week average');";
                        $pdo->query($insertSql, []);
                        $apic++;
                    }
                    else
                    {
                        //all good and back to normal
                        $sql = "UPDATE users SET spam_review = 0 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $report[] = "Week spam/hardbounce rate back good 1. Spam " . round($spamRateWeek, 2) . " HB: " . round($hardbouncerateWeek, 2);
                    }
                break;
                case 2: //3rd check
                    if ($hardbouncerateWeek > 1.99 || $spamRateWeek > 0.099)
                    { //bad case
                        $data = array(
                            ":email" => $user['email'],
                            ":spamrateweek" => round($spamRateWeek, 2) ,
                            ":hbrateweek" => round($hardbouncerateWeek, 2) ,
                            ":name" => $user['first_name']
                        );
                        sendEmail('spamrateWeek2', $data, $config);
                        $report[] = "Week spam/hardbounce rate warn 2. Spam " . round($spamRateWeek, 2) . " HB: " . round($hardbouncerateWeek, 2);

                        //That was the last straw account is disabled and must plee with our support and provide a thorough plan to radically change things
                        

                        $sql = "UPDATE users SET spam_review = spam_review + 1 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $apiCallGood = false;
                        try
                        {
                            // Deactivate user
                            $response = $mPZMailMain->unApproveAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
                            $apiCallGood = true;
                            sleep(1);
                        }
                        catch(\Exception $exception)
                        {
                            echo "<br />Error " . __LINE__;
                            $mess = "ERROR: in de-activating user  " . $user['email'] . " due 3rd time failure on spam check. HB: $hardbouncerateWeek%, Spam: $spamRateWeek%.(and mpz_user : " . $user['mpz_username'] . "). <br />This must now be set manually asap!";
                            if ($exception !== false && is_object($exception))
                            {
                                $mess .= "<br />Exception data<br />" . json_encode($exception->getMessage());
                            }
                            logError($mess, __FILE__, __LINE__);
                            $report[] = $mess;
                        }
                        $mess = "<br />Deactivate user because his 3rd and final time check failed for spam review. HB: $hardbouncerateWeek%, Spam: $spamRateWeek%";
                        echo $mess;
                        $report[] = $mess;
                        // Email to Support with history
                        $deactivationHistorySql = "SELECT reason FROM mpz_user_deactivate_log WHERE user_id = '" . $user['id'] . "'";
                        $deactivationHistories = $pdo->query($deactivationHistorySql, [], 2);
                        $subject = "Deactivated MPZ user " . $user['mpz_username'];
                        $message = "Hi support
                            <br />We have deactivated user " . $user['mpz_username'] . " (First name: " . $user['first_name'] . ").From MPZ, Beacuse his 3rd and final time check failed for spam review. HB: $hardbouncerateWeek%, Spam: $spamRateWeek%
                            <br />";
                        if (!empty($deactivationHistories))
                        {
                            $message .= "His history of Deactivation : <pre>";
                            foreach ($deactivationHistories as $key => $deactivationHistory)
                            {
                                $message .= ($key + 1) . ") " . $deactivationHistory['reason'] . "\n";
                            }
                            $message .= "</pre>";
                        }
                        if (!$apiCallGood)
                        {
                            $message .= "<br> <strong>IMPORTANT : API call For Deactivating user in MPZ failed. Please manually deactivate the user.</strong>";
                        }
                        $message .= "<br />Mailvio bot";
                        email_to_support($subject, $message, $config); // to mailvio@kvsocial.com
                        email_to_support_2($subject, $message, $config); // to support@mailvio.com
                        // Add new row
                        $insertSql = "INSERT INTO `mpz_user_deactivate_log` (`user_id`, `reason`) VALUES ('" . $user['id'] . "', '3rd and final time check failed for spam review. HB: $hardbouncerateWeek%, Spam: $spamRateWeek%');";
                        $pdo->query($insertSql, []);

                        $apic++;
                    }
                    else
                    {
                        //its all good again
                        $sql = "UPDATE users SET spam_review = 0 WHERE id = '" . $user['id'] . "'";
                        $pdo->query($sql, []);
                        $report[] = "Week spam/hardbounce rate all good 2. Spam " . round($spamRateWeek, 2) . " HB: " . round($hardbouncerateWeek, 2);
                    }
                break;
            }
        }

    }
}
$report[] = 'Starting spam check for campaign.';
// Get all user_email_content which haven't checked for spam, and check them for spam
$sql = "SELECT uec.*, u.email FROM user_email_content uec LEFT JOIN users AS u ON uec.user_id = u.id WHERE checked = '0'";
$userEmailContents = $pdo->query($sql, [], 2);
$spamassasinClient = new Client($config['spamassasin']);
foreach ($userEmailContents as $userEmailContent)
{
    $messageId = generateMessageId("test@mailvio.com", "chck", $userEmailContent['campaignID']);
    $message = "To: test@mailvio.com\n";
    $message .= "From: test@mailvio.com\n";
    $message .= "Message-ID: " . $messageId . "\n";
    $message .= "Subject: " . $userEmailContent['subject'] . "\n";
    $message .= 'Content-Type: text/html; charset="UTF-8"' . "\n";
    $message .= 'Content-Transfer-Encoding: 8bit' . "\n\n";
    $message .= $userEmailContent['email_content'] . "\n\n";
    try
    {
        $spamReport = $spamassasinClient->getSpamReport($message);
        $sqlSpamUpdate = "UPDATE user_email_content SET checked = '1', spam_score = :score, flagged= :flagged  WHERE id = '" . $userEmailContent['id'] . "' ";
        $flagged = !empty($spamReport->isSpam) ? 1 : 0;
        $pdo->query($sqlSpamUpdate, [":score" => $spamReport->score, ":flagged" => $flagged]);
        $mess = "Spam Score Result </br> For user_email_content_id : " . $userEmailContent['id'] . ", For campaignID : " . $userEmailContent['campaignID'] . ", Owner : " . $userEmailContent['email'] . ", subject :" . $userEmailContent['subject'] . ", date_sent :" . $userEmailContent['date_sent'] . ", spam_score :" . $spamReport->score . ", flagged : " . $flagged . "</br>";
        $report[] = $mess;
    }
    catch(\Exception $e)
    {
        $mess = "ERROR: Error while checking spam score: Error: Error while checking spam score. Response - " . $e->getMessage() . ", For user_email_content_id : " . $userEmailContent['id'] . ", For campaignID : " . $userEmailContent['campaignID'] . ", subject :" . $userEmailContent['subject'] . ", date_sent :" . $userEmailContent['date_sent'];
        logError($mess, __FILE__, __LINE__);
        $report[] = $mess;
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

$emailmess = "Quality Agent report started: " . $repstarted;
$emailmess .= "<br />Checking open rate, hardbounce rate and spam rate for " . count($users) . " Users<br /><br />";
foreach ($reportordered as $part)
{
    $emailmess .= $part . "<br />";
}
$emailmess .= "Quality Agent report ended: " . date('Y-m-d h:i');
if ($config['app_domain'] != "mailvio.xyz")
{
    email_to_support('Quality Agent report', $emailmess, $config); // to mailvio@kvsocial.com
    email_to_support_2('Quality Agent report', $emailmess, $config); // to support@mailvio.com
}
echo "<br />done";
/**
 * send email to user
 *
 * @param string $emailtype
 * @param array $contentData Should have keys ":email", ":name"
 * @param array $config Contain config data
 * @param boolean $tosupport
 * @return boolean
 */
function sendEmail($emailtype, $contentData, $config, $tosupport = false)
{
    switch ($emailtype)
    {
        case "openRateDay":
            $subject = "Mailvio - open rate is lower then normal";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openRateDay.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openRateDay_plain");
        break;
        case "spamRateDay":
            $subject = "Mailvio spam rate is up";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_spamRateDay.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_spamRateDay_plain");
        break;
        case "hardbounceDay":
            $subject = "Mailvio hard bounce rate is up";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_hardbounceDay.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_hardbounceDay_plain");
        break;
        case "openRateWarnDay":
            $subject = "Mailvio - your open rates are suddenly way down";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openRateWarnDay.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openRateWarnDay_plain");
        break;
        case "hardbounceDayWarn":
            $subject = "Mailvio - your hard bounce rate shot up :(";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_hardbounceDayWarn.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_hardbounceDayWarn_plain");
        break;
        case "spamRateDayWarn":
            $subject = "Mailvio - your spam rate shot up :( ";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_spamRateDayWarn.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_spamRateDayWarn_plain");
        break;
        case "openrateWeek0":
            $subject = "Mailvio open rate review ";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek0.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek0_plain");
        break;
        case "openrateWeek1":
            $subject = "Improving your open rates";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek1.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek1_plain");
        break;
        case "openrateWeek2":
            $subject = "Higher open rates is better for you";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek2_mpz.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek2_plain_mpz");
        break;
        case "openrateWeek3":
            $subject = "Your open rates are a serious problem";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek3_mpz.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek3_plain_mpz");
        break;
        case "openrateWeek4":
            $subject = "Mailvio account limited due low open rate";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek4.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_openrateWeek4_plain");
        break;
        case "spamrateWeek0":
            $subject = "Mailvio - your spam rates must improve asap";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_spamrateWeek0.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_spamrateWeek0_plain");
        break;
        case "spamrateWeek1":
            $subject = "Mailvio account limited due spam";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_spamrateWeek1_mpz.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_spamrateWeek1_plain_mpz");
        break;
        case "spamrateWeek2":
            $subject = "Mailvio account limited due spam";
            $contentHtml = file_get_contents(__DIR__ . "/../mail/qa_spamrateWeek2.html");
            $contentPlain = file_get_contents(__DIR__ . "/../mail/qa_spamrateWeek2_plain");
        break;
        default:
            //should not happen
            return false;
    }

    $contentHtml = put_values_into_string($contentData, $contentHtml);
    $contentPlain = put_values_into_string($contentData, $contentPlain);
    $sendgrid = new \app\integrations\Sendgrid();
    try
    {
        // send email
        $sendgrid->send($subject, $contentData[':email'], $contentHtml, $contentPlain);
    }
    catch(\Exception $exception)
    {
        logError("Error while sending email (subj: $subject) to " . $contentData[':email'] . " about email stats quality", __FILE__, __LINE__, $exception);
        echo "<br />Failed to sent the email (subj: $subject) to " . $contentData[':email'] . " about email stats quality";
    }
    if ($tosupport)
    {
        //is for extra debugging turn on or off uncommenting
        //email_to_support($subject, $contentHtml, $config);
        
    }
    return true;
}
/**
 * Generates message id for Email
 *
 * @param string $fromEmail
 * @param string $type
 * @param string $id
 * @return mixed
 */
function generateMessageId($fromEmail, $type, $id)
{
    $emailParts = explode("@", $fromEmail);
    if (count($emailParts) == 2)
    {
        $domain = $emailParts[1];
        $timeStamp = time();
        if (strlen($id) < 7)
        {
            $diff = 7 - strlen($id);
            $id = strrev($id . substr($timeStamp, 0, $diff));
        }
        $thirdNumber = substr($timeStamp . $id, 0, 13);
        $messageId = "<" . $timeStamp . "." . $id . '.' . $thirdNumber . '.' . $type . '@' . $domain . '>';
        return $messageId;
    }

    return null;
}