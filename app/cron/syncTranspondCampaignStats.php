<?php

namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 32;

require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../integrations/Sendgrid.php';
require_once __DIR__ . '/../integrations/MPZMail.php';
require_once __DIR__ . '/../vendor/autoload.php';

$start = microtime(true);

/**
 * CRON: Processes Stats for 200 Campaigns every hour
 * - Campaigns already synced in last 24 hour will skipped
 */

$MPZAPI = "https://apiv2.mailvio.com";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

/**
 * Initialize MPZ
 */
$mpz = new \app\integrations\MPZMail($MPZAPI);

$before24Hour = date("Y-m-d H:i:s", strtotime("-1 day"));

// Get 200 campaigns to be synced
$campaignsToBeSyncedSQL = "SELECT AA.approver_id, AMC.id, AMC.authorized_id, AMC.campaign_id, AMC.status, AMC.last_synced_on FROM authorized_mpz_campaigns as AMC 
    LEFT JOIN account_authorization as AA ON AMC.authorized_id = AA.id 
    WHERE AMC.status = 2 AND
    AMC.transpond_status != 'Errored' AND
    (AMC.last_synced_on < '$before24Hour' OR AMC.last_synced_on IS NULL)
    ORDER BY AMC.last_synced_on ASC
    limit 200";
$campaignsToBeSynced = $pdo->query($campaignsToBeSyncedSQL, [], 2);

if (count($campaignsToBeSynced) == 0) {
    echo "No campaigns stats to be processed" . "\n";
    exit;
}

echo "Campaign stats sync process started.\n\n";

// Get MPZ apiKey for selectedUsers
$selectedUserIDs = array_unique(array_column($campaignsToBeSynced, 'approver_id'));
$in = '(' . implode(',', $selectedUserIDs) . ')';
$mpzAPIKeys = $pdo->query("SELECT id, mpz_api_key FROM users WHERE id IN " . $in, [], 2);

foreach ($campaignsToBeSynced as $campaign) {
    $rowID = $campaign['id'];

    $selectedUserID = $campaign['approver_id'];

    // Filter the mpz api key for approver 
    $selectedUserMpzApiKey = '';
    foreach ($mpzAPIKeys as $userApiKey) {
        if ($userApiKey['id'] == $selectedUserID) {
            $selectedUserMpzApiKey = $userApiKey['mpz_api_key'];
            break;
        }
    }

    // Skip if MPZ API KEY does not exist for user
    if ($selectedUserMpzApiKey == '' || is_null($selectedUserMpzApiKey)) {
        $mess = "User ID: " . $selectedUserID . " does not have mpzApiKey." . "\n";
        logError($mess, __FILE__, __LINE__);
        continue;
    }

    // Get Campaign Details
    try {
        $getCampaignDetails = $mpz->getCampaignDetails($campaign['campaign_id'], $selectedUserMpzApiKey);
        $campaignStatus = $getCampaignDetails['Campaign']['status'];
    }
    catch (\Exception $e) {
        $mess = $e->getMessage() . "\n";
        logError($mess, __FILE__, __LINE__);
        continue;
    }

    // Get Campaign Stats
    try {
        $getCampaignStats = $mpz->getCampaignStatsByID($campaign['campaign_id'], $selectedUserMpzApiKey);
        $campaignStats = $getCampaignStats['Stats'];
    }
    catch (\Exception $e) {
        $mess = $e->getMessage() . "\n";
        logError($mess, __FILE__, __LINE__);
        continue;
    }

    // Update campaign stats details
    $updateCampaign = $pdo->query(
        "UPDATE authorized_mpz_campaigns SET 
        transpond_status = :transpond_status, 
        last_synced_on = :last_synced_on, 
        total_subscribers = :total_subscribers, 
        total_opens = :total_opens, 
        total_clicks = :total_clicks,
        hard_bounces = :hard_bounces,
        soft_bounces = :soft_bounces,
        unique_opens = :unique_opens,
        unique_clicks = :unique_clicks,
        total_sent = :total_sent,
        total_dropped = :total_dropped,
        total_unsubscribes = :total_unsubscribes,
        total_junk_reports = :total_junk_reports,
        unique_junk_reports = :unique_junk_reports,
        updated_at = :updated_at
        WHERE id = :row_id",
        [
            ':transpond_status' => $campaignStatus,
            ':row_id' => $rowID,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':last_synced_on' => date('Y-m-d H:i:s'),
            ':total_subscribers' => $campaignStats['Total Subscribers'] ?? 0,
            ':total_opens' => $campaignStats['Total Opens'] ?? 0,
            ':total_clicks' => $campaignStats['Total Clicks'] ?? 0,
            ':hard_bounces' => $campaignStats['Hard Bounces'] ?? 0,
            ':soft_bounces' => $campaignStats['Soft Bounces'] ?? 0,
            ':unique_opens' => $campaignStats['Unique Opens'] ?? 0,
            ':unique_clicks' => $campaignStats['Unique Clicks'] ?? 0,
            ':total_sent' => $campaignStats['Total Sent'] ?? 0,
            ':total_dropped' => $campaignStats['Total Dropped'] ?? 0,
            ':total_unsubscribes' => $campaignStats['Total Unsubscribes'] ?? 0,
            ':total_junk_reports' => $campaignStats['Total Junk Reports'] ?? 0,
            ':unique_junk_reports' => $campaignStats['Unique Junk Reports'] ?? 0,
        ]
    );

    // pause for random time between 1-3 seconds before processing next campaign stats in order to not hit the limits of API calls
    sleep(rand(1, 3));
}

$time_elapsed_secs = microtime(true) - $start;
echo count($campaignsToBeSynced) . " Campaigns stats synced. " . "\n\n" . "Time took: $time_elapsed_secs seconds.";
exit;
