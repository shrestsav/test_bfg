<?php

require_once '../../../includes/helpers.php';
require_once "../../middlewares/dashboardAuthenticated.php";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

$user = $_SESSION['dashboardAuthenticatedUser']; // Get user from session

if (isset($_GET['parent_campaign_id'])) {
    $parentCampaignID = $_GET['parent_campaign_id'];

    $sentMassCampaignsSQL = "SELECT 
        AMC.from_name, 
        AMC.from_address, 
        AMC.transpond_status, 
        AMC.total_sent, 
        AMC.total_opens, 
        AMC.total_clicks, 
        AMC.hard_bounces FROM authorized_mpz_campaigns as AMC 
        LEFT JOIN account_authorization as AA ON AA.id = AMC.authorized_id
        WHERE AA.requester_id=:id AND AMC.parent_campaign_id = :parent_campaign_id";

    $sentMassCampaigns = $pdo->query($sentMassCampaignsSQL, [
        ":id" => $user['id'],
        ":parent_campaign_id" => $parentCampaignID
    ], 2);

    apiResponse(200, "Sent Campaigns Data", $sentMassCampaigns);
}
else {
    // Get Sent Campaigns
    $sentMassCampaignsSQL = "SELECT 
        AMC.parent_campaign_id, 
        AMC.campaign_name, 
        AMC.total_subscribers, 
        AMC.total_opens, 
        AMC.total_clicks, 
        AMC.hard_bounces, 
        AMC.soft_bounces, 
        AMC.unique_opens, 
        AMC.unique_clicks, 
        AMC.total_sent, 
        AMC.total_dropped, 
        AMC.total_unsubscribes, 
        AMC.total_junk_reports, 
        AMC.unique_junk_reports, 
        AMC.from_address FROM authorized_mpz_campaigns as AMC 
        LEFT JOIN account_authorization as AA ON AA.id = AMC.authorized_id
        WHERE AA.requester_id=:id";

    $sentMassCampaigns = $pdo->query($sentMassCampaignsSQL, [":id" => $user['id']], 2);

    $data = [];
    foreach ($sentMassCampaigns as $campaign) {
        $campaignID = $campaign['parent_campaign_id'];
        if (!isset($data[$campaignID])) {
            $data[$campaignID] = [
                "campaign_name" => "",
                "total_subscribers" => 0,
                "total_opens" => 0,
                "total_clicks" => 0,
                "hard_bounces" => 0,
                "soft_bounces" => 0,
                "unique_opens" => 0,
                "unique_clicks" => 0,
                "total_sent" => 0,
                "total_dropped" => 0,
                "total_unsubscribes" => 0,
                "total_junk_reports" => 0,
                "unique_junk_reports" => 0,
                "from_addresses" => []
            ];
        }

        $data[$campaignID]["parent_campaign_id"] = $campaignID;
        $data[$campaignID]["campaign_name"] = $campaign['campaign_name'];
        $data[$campaignID]["total_subscribers"] += $campaign['total_subscribers'];
        $data[$campaignID]["total_opens"] += $campaign['total_opens'];
        $data[$campaignID]["total_clicks"] += $campaign['total_clicks'];
        $data[$campaignID]["hard_bounces"] += $campaign['hard_bounces'];
        $data[$campaignID]["soft_bounces"] += $campaign['soft_bounces'];
        $data[$campaignID]["unique_opens"] += $campaign['unique_opens'];
        $data[$campaignID]["unique_clicks"] += $campaign['unique_clicks'];
        $data[$campaignID]["total_sent"] += $campaign['total_sent'];
        $data[$campaignID]["total_dropped"] += $campaign['total_dropped'];
        $data[$campaignID]["total_unsubscribes"] += $campaign['total_unsubscribes'];
        $data[$campaignID]["total_junk_reports"] += $campaign['total_junk_reports'];
        $data[$campaignID]["unique_junk_reports"] += $campaign['unique_junk_reports'];
        $data[$campaignID]["from_addresses"][] = $campaign['from_address'];
    }

    apiResponse(200, "Sent Campaigns Data", array_values($data));
}
