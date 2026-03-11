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
// Get all user_email_content which haven't checked for spam, and check them for spam
$sql = "SELECT uec.*, u.email FROM user_email_content uec LEFT JOIN users AS u ON uec.user_id = u.id WHERE checked = '0' limit 10";

$userEmailContents = $pdo->query($sql, [], 2);
$spamassasinClient = new Client($config['spamassasin']);
$report = [];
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
        // echo print_r($spamReport); die;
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

echo print_r($report); die;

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