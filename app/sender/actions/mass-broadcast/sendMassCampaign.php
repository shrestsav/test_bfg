<?php

require_once '../../../includes/helpers.php';
require_once "../../middlewares/dashboardAuthenticated.php";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

$user = $_SESSION['dashboardAuthenticatedUser']; // Get user from session

$requesterID = $user['id'];


// Get User IDs of accounts who have given authority to logged in user
$authorizedAccounts = $pdo->query("SELECT * FROM account_authorization WHERE requester_id=:requesterID && status=1", [':requesterID' => $requesterID], 2);
$authorizedAccountsIDs = array_column($authorizedAccounts, 'approver_id'); // Filter just approver IDs

// Collect Request Data
$requestData = getRequestDataBody();

// Checks for required parameters
if (
    !isset($requestData['campaignData']) ||
    !isset($requestData['selectedUsers'])
) {
    apiResponse(422, "Missing Parameters.");
}

$campaignData = $requestData['campaignData'];
$selectedUsers = $requestData['selectedUsers'];

// Checks if passed parameters have valid data
if (
    !is_array($campaignData) ||
    !is_array($selectedUsers) ||
    count($campaignData) == 0 ||
    count($selectedUsers) == 0
) {
    apiResponse(422, "Missing Data.");
}

$parentCampaignID = $campaignData['campaignID'];
unset($campaignData['campaignID']); // Unset campaignID attribute

foreach ($requestData['selectedUsers'] as $selectedUser) {
    $userCampaignData = $campaignData;

    // If user has modified the template, use that instead of default one
    if (isset($selectedUser['templateHtml']) && $selectedUser['templateHtml'] != '') {
        $userCampaignData['templateHtml'] = $selectedUser['templateHtml'];
    }

    $fromName = $selectedUser['fromName'];
    $fromAddress = $selectedUser['fromAddress'];
    $replyAddress = $selectedUser['replyAddress'];

    // Filter just checked groups
    $groups = array_values(array_filter($selectedUser['groups'], function ($value) use ($selectedUser) {
        return $value['checked'];
    }));

    // Prepare group data
    $groups = array_map(function ($value) {
        return $value['id'];
    }, $groups);

    // Atleast 1 group should be selected
    if (count($groups) == 0) {
        continue;
    }

    // Filter account authorization table details to use on authorized_mpz_campaigns table
    $accountAuthorizations = array_filter($authorizedAccounts, function ($accountAuthorization) use ($requesterID, $selectedUser) {
        return $accountAuthorization['requester_id'] == $requesterID && $accountAuthorization['approver_id'] == $selectedUser['user_id'];
    });

    if (count($accountAuthorizations) == 0) {
        continue;
    }

    // Reset array keys so filter value is placed at 0 index
    $accountAuthorizations = array_values($accountAuthorizations);
    $accountAuthorizationsID = $accountAuthorizations[0]['id'];

    // Format Start Date
    $dateTime = date_create($userCampaignData['startDate']);
    $startDate = date_format($dateTime, "Y-m-d H:i:s");

    // Insert Record in database
    $campaignInsertStatement = "INSERT INTO authorized_mpz_campaigns (authorized_id, parent_campaign_id, start_date, from_name, from_address, reply_address, `groups`, campaign_name, campaign_data) 
        VALUES (:authorized_id, :parent_campaign_id, :start_date, :from_name, :from_address, :reply_address, :groups, :campaign_name, :campaign_data)";
    $campaignInsertQuery = $pdo->query($campaignInsertStatement, [
        ":authorized_id" => $accountAuthorizationsID,
        ":parent_campaign_id" => $parentCampaignID,
        ":start_date" => $startDate,
        ":from_name" => $fromName,
        ":from_address" => $fromAddress,
        ":reply_address" => $replyAddress,
        ":groups" => json_encode($groups),
        ":campaign_name" => $userCampaignData["campaignName"],
        ":campaign_data" => json_encode($userCampaignData),
    ]);
}

apiResponse(200, "Mass Campaign has been Scheduled");

/**
 * Function to filter request data
 * @return array Request data as array
 */
function getRequestDataBody() {
    $body = file_get_contents('php://input');

    if (empty($body)) {
        return [];
    }

    // Parse json body and notify when error occurs
    $data = json_decode($body, true);
    if (json_last_error()) {
        trigger_error(json_last_error_msg());
        return [];
    }

    return $data;
}
exit;
