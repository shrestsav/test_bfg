<?php

require_once '../../../includes/helpers.php';
require_once "../../../integrations/MPZMail.php";
require_once "../../middlewares/dashboardAuthenticated.php";
require_once "../../../integrations/Sendgrid.php";

$MPZAPI = "https://apiv2.mailvio.com";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

// Checks for required parameters
if (!isset($_GET['user-id'])) {
    apiResponse(422, "Missing Parameter.");
}

// Get user from session
$user = $_SESSION['dashboardAuthenticatedUser'];

$requesterID = $user['id'];
$approverID = $_GET['user-id'];

// Check if account is authorized
$checkAccountAuthorizedSQL = "SELECT * FROM account_authorization WHERE requester_id=:requesterID && approver_id=:approverID && status=1";
$checkAccountAuthorized = $pdo->query($checkAccountAuthorizedSQL, [
    ':requesterID' => $requesterID,
    ':approverID' => $approverID
], 1);

if (!$checkAccountAuthorized) {
    apiResponse(403, "Account not authorized");
}

// Get MPZ API KEY for the authorized account
$approverSQL = "SELECT id, mpz_api_key, first_name, last_name FROM users WHERE id=:approverID";
$approver = $pdo->query($approverSQL, [
    ':approverID' => $approverID,
], 1);

if (!$approver) {
    apiResponse(404, "User not found");
}

$mpz = new \app\integrations\MPZMail($MPZAPI);
try {
    $groups = $mpz->getGroupsByApiKey($approver['mpz_api_key']);

    // Clean up groups
    $groups = array_map(function ($group) {
        return [
            "id" => $group['id'],
            "groupName" => $group['groupName'],
            "totalSubscribers" => $group['totalSubscribers'],
            "checked" => true // check all groups by default
        ];
    }, $groups);

    // Filter groups whose subscriber count > 0
    $groups = array_values(array_filter($groups, function ($group) {
        return $group['totalSubscribers'] > 0;
    }));
}
catch (\Exception $e) {
    apiResponse(400, $e->getMessage());
}

// Prepare fromName, fromAddress and replyAddress
try {
    $domains = $mpz->getDomainsByApiKey($approver['mpz_api_key']);

    if (!isset($domains['domains']) || count($domains['domains']) == 0) {
        apiResponse(400, "This account does not have any domains registered as sending domains.");
    }

    // Filter verified domains only
    $domains = array_values(array_filter($domains['domains'], function ($domain) {
        return $domain['verified'] == true;
    }));

    $fromName = $approver['first_name'] . ' ' . $approver['last_name'];
}
catch (\Exception $e) {
    apiResponse(400, $e->getMessage());
}

apiResponse(200, "Data Loaded Successfully", [
    'groups' => $groups,
    'domains' => $domains,
    'campaignDetails' => [
        'fromName' => $fromName
    ]
]);
exit;
