<?php

require_once '../../../includes/helpers.php';
require_once "../../middlewares/dashboardAuthenticated.php";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

$user = $_SESSION['dashboardAuthenticatedUser']; // Get user from session
$data = [];

// Checks for required parameters
if (!isset($_GET['requested_accounts']) && !isset($_GET['self_approved_accounts'])) {
    apiResponse(422, "Missing Parameters.");
}

if (isset($_GET['requested_accounts']) && $_GET['requested_accounts'] == 1) {
    // Get approver account details
    $getRequestedAccountsSQL = "SELECT AA.id as authorization_id, U.id as user_id, U.email, U.first_name, U.last_name, AA.status FROM users as U 
        RIGHT JOIN account_authorization as AA ON U.id = AA.approver_id 
        WHERE AA.requester_id=:id AND AA.deleted_at IS NULL";

    if (isset($_GET['approved']) && $_GET['approved'] == 1) {
        $getRequestedAccountsSQL .= " AND AA.status=1";
    }
    $getRequestedAccounts = $pdo->query($getRequestedAccountsSQL, [":id" => $user['id']], 2);
    $data['requested_accounts'] = $getRequestedAccounts;
}

if (isset($_GET['self_approved_accounts']) && $_GET['self_approved_accounts'] == 1) {
    // Get requester account details
    $getSelfApprovedAccountsSQL = "SELECT AA.id as authorization_id, U.id as user_id, U.email, U.first_name, U.last_name, AA.status FROM users as U 
            RIGHT JOIN account_authorization as AA ON U.id = AA.requester_id 
            WHERE AA.approver_id=:id
            AND AA.status=1";

    $getSelfApprovedAccounts = $pdo->query($getSelfApprovedAccountsSQL, [":id" => $user['id']], 2);
    $data['self_approved_accounts'] = $getSelfApprovedAccounts;
}

apiResponse(200, "Accounts Loaded", $data);
exit;
