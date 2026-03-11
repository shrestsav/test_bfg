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

/**
 * CRON: Processes Mass Campaigns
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

// Get User IDs of accounts who have given authority to logged in user
$pendingMassCampaignsSQL = "SELECT AA.approver_id, AMC.id, AMC.authorized_id, AMC.start_date, AMC.from_name, AMC.from_address, AMC.reply_address, AMC.groups, AMC.campaign_data FROM authorized_mpz_campaigns as AMC 
    LEFT JOIN account_authorization as AA ON AMC.authorized_id = AA.id 
    WHERE AMC.status = 0
    limit 25";
$pendingMassCampaigns = $pdo->query($pendingMassCampaignsSQL, [], 2);

if (count($pendingMassCampaigns) == 0) {
    echo "No pending Mass Campaigns to process" . "\n\n";
    exit;
}

// Get MPZ apiKey for selectedUsers
$selectedUserIDs = array_unique(array_column($pendingMassCampaigns, 'approver_id'));
$in = '(' . implode(',', $selectedUserIDs) . ')';
$mpzAPIKeys = $pdo->query("SELECT id, mpz_api_key FROM users WHERE id IN " . $in, [], 2);


foreach ($pendingMassCampaigns as $pendingCampaign) {
    $rowID = $pendingCampaign['id'];

    $selectedUserID = $pendingCampaign['approver_id'];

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

    // Prepare group data
    $groups = json_decode($pendingCampaign['groups'], true);
    $groups = array_map(function ($value) {
        return [
            "id" => $value,
            "include" => true
        ];
    }, $groups);

    // Prepare campaign Data
    $campaignData = json_decode($pendingCampaign['campaign_data'], true);
    $campaignData['Groups'] = $groups;
    $campaignData['fromName'] = $pendingCampaign['from_name'];
    $campaignData['fromAddress'] = $pendingCampaign['from_address'];
    $campaignData['replyAddress'] = $pendingCampaign['reply_address'];

    // Create Campaign 
    try {
        $mpzMail = $mpz->createCampaign($selectedUserMpzApiKey, $campaignData);
        $createdCampaignID = $mpzMail['apiresponse']['Campaign']['id'];

        // Update campaign data on table returned from transpond
        $campaignInsertStatement = "UPDATE authorized_mpz_campaigns SET campaign_id=:campaign_id, transpond_status=:transpond_status, status=1, campaign_data=NULL, updated_at = :updated_at WHERE id = :row_id";
        $campaignInsertQuery = $pdo->query($campaignInsertStatement, [
            ":campaign_id" => $createdCampaignID,
            ":row_id" => $rowID,
            ":transpond_status" => "Draft",
            ":updated_at" => date('Y-m-d H:i:s'),
        ]);
    }
    catch (\Exception $e) {
        $mess = $e->getMessage() . "\n";
        logError($mess, __FILE__, __LINE__);
        continue;
    }

    // Start the campaign
    try {
        $mpzMail = $mpz->startCampaign($selectedUserMpzApiKey, $createdCampaignID);

        $transpondStatus = $mpzMail['apiresponse']['status'];

        // Update campaign status to processed
        $updateCampaignStatus = $pdo->query("UPDATE authorized_mpz_campaigns SET transpond_status = :transpondStatus, status=2, updated_at = :updatedAt WHERE id = :rowID && campaign_id = :createdCampaignID", [
            ':transpondStatus' => $transpondStatus,
            ':rowID' => $rowID,
            ':createdCampaignID' => $createdCampaignID,
            ":updatedAt" => date('Y-m-d H:i:s'),
        ]);
    }
    catch (\Exception $e) {
        $mess = $e->getMessage() . "\n";
        logError($mess, __FILE__, __LINE__);
        continue;
    }

    // pause for random time between 1-3 seconds before processing next campaign stats in order to not hit the limits of API calls
    sleep(rand(1, 3));
}

echo count($pendingMassCampaigns) . " Mass Campaigns processed" . "\n";
exit;
