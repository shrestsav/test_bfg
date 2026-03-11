<?php

require_once '../../../includes/helpers.php';

/**
 * Get configs
 */
$config = getConfigs();
$dashboardLoginUrl = $config['mailvio_dashboard_domain'] . "/login";
/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

// Check if data parameter exists, else redirect user with error message
if (!isset($_GET['data']) || $_GET['data'] == '') {
    header("Location: $dashboardLoginUrl?type=error&message=Error:%20URL%20Parameters%20missing.");
    exit;
}

$decodedData = json_decode(crypt_data($_GET['data'], "decrypt"), true); // Decode the request data
$requesterID = $decodedData['requester_id'];
$requesterEmail = $decodedData['requester_email'];
$approverID = $decodedData['approver_id'];
$currentDateTime = gmdate("Y-m-d H:i:s"); // current timestamp in UTC

$updateAccountAuthorization = "UPDATE account_authorization SET status = 1, updated_at=:currentDateTime WHERE requester_id = :requesterID && approver_id = :approverID";
$pdo->query($updateAccountAuthorization, [
    ':currentDateTime' => $currentDateTime,
    ':requesterID' => $requesterID,
    ':approverID' => $approverID,
]);

// Redirect user with success message
header("Location: $dashboardLoginUrl?type=success&message=Account%20access%20given%20to%20$requesterEmail%20successfully.");
exit;
