<?php

require_once '../../../includes/helpers.php';
require_once "../../middlewares/dashboardAuthenticated.php";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

// Checks for required parameters
if (!isset($_GET['authorization_id']) || !isset($_GET['type'])) {
    apiResponse(422, "Missing Parameters.");
}

$user = $_SESSION['dashboardAuthenticatedUser']; // Get user from session
$userID = $user['id'];
$authorizationID = $_GET['authorization_id'];
$type = $_GET['type'];
$currentDateTime = gmdate("Y-m-d H:i:s"); // current timestamp in UTC

// Delete authorization
if ($type == 'requested-accounts') {
    $sqlStatement = "UPDATE account_authorization SET status=0, deleted_at=:currentDateTime WHERE id=:authorizationID && requester_id=:userID";
} 
else if ($type == 'self-approved-accounts') {
    $sqlStatement = "UPDATE account_authorization SET status=0, deleted_at=:currentDateTime WHERE id=:authorizationID && approver_id=:userID";
}

$deleteAuthorizationRecord = $pdo->query($sqlStatement, [
    ':currentDateTime' => $currentDateTime,
    ':authorizationID' => $authorizationID,
    ':userID' => $userID
]);

if ($deleteAuthorizationRecord) {
    apiResponse(200, "Deleted Successfully");
} 
else {
    apiResponse(400, "Something went wrong");
}

exit;
