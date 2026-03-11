<?php

require_once '../../../includes/helpers.php';
require_once "../../../integrations/MPZMail.php";
require_once "../../middlewares/dashboardAuthenticated.php";
require_once "../../../integrations/Sendgrid.php";

/**
 * Initialize database connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

$user = $_SESSION['dashboardAuthenticatedUser']; // Get user from session

// Checks for required parameters
if (!isset($_POST['approver-email']) || !isset($_POST['type'])) {
    apiResponse(422, "Missing Parameters. Required approver-email.");
}

$type = trim($_POST['type']); // new-request || resend-request
$approverEmail = trim($_POST['approver-email']);

// Validate Email
if (!filter_var($approverEmail, FILTER_VALIDATE_EMAIL)) {
    apiResponse(422, "Invalid email format");
}

// Get approver account details
$getApproverData = "SELECT id, email, first_name FROM users where email=:email";
$approver = $pdo->query($getApproverData, [":email" => $approverEmail], 1);

// If user is requesting approval from his own account
if ($approverEmail == $user['email']) {
    apiResponse(403, "You cannot make request to your own account");
}

// If user is not found, throw error
if (!$approver) {
    apiResponse(404, "User is not registered on Mailvio");
}

$requesterID = $user['id'];
$approverID = $approver['id'];

// Check if authorization request already exists in table
$checkIfAlreadyExistsSQL = "SELECT * FROM account_authorization WHERE requester_id=:requesterID && approver_id=:approverID";
$checkIfAlreadyExists = $pdo->query($checkIfAlreadyExistsSQL, [
    ':requesterID' => $requesterID,
    ':approverID' => $approverID
], 1);
if ($checkIfAlreadyExists && $checkIfAlreadyExists['deleted_at'] == NULL && $type == 'new-request') {
    apiResponse(403, "You've already sent authorization request to this account.");
}

// Return with error if Email was not sent
if (!sendRequestAccessEmail($user, $approver)) {
    apiResponse(500, "Something went wrong");
}

$currentDateTime = gmdate("Y-m-d H:i:s"); // current timestamp in UTC

if ($type == 'new-request') {
    // If request already exists and was deleted, update existing record
    if ($checkIfAlreadyExists && $checkIfAlreadyExists['deleted_at'] != NULL) {
        $sql = "UPDATE account_authorization SET status=0, deleted_at=NULL WHERE requester_id=:requesterID && approver_id=:approverID";
        $pdo->query($sql, [
            ':requesterID' => $requesterID,
            ':approverID' => $approverID
        ]);
    }
    // Else insert record into table
    else {
        $sql = "INSERT INTO account_authorization (requester_id, approver_id, created_at, updated_at) VALUES ($requesterID, $approverID, '$currentDateTime', '$currentDateTime')";
        $pdo->query($sql, []);
    }
}

apiResponse(200, "Access Request sent successfully", $approver);

/**
 * Send Access Request Email
 *
 * @param object $user User data
 * @param object $approver Approver data
 * @return bool
 */
function sendRequestAccessEmail($user, $approver) {
    $contentHtml = file_get_contents('../../../mail/request_account_access_for_mass_broadcast.html');
    $contentPlain = file_get_contents('../../../mail/request_account_access_for_mass_broadcast_plain');
    $data = [
        "requester_id" => $user['id'],
        "requester_email" => $user['email'],
        "requester_name" => $user['first_name'] . " " . $user['last_name'],
        "approver_id" => $approver['id']
    ];
    $encryptedData = crypt_data(json_encode($data)); // Encrypt the data before sending
    $contentData = [
        ':approver_name' => $approver['first_name'],
        ':requester_name' => $user['first_name'],
        ':requester_email' => $user['email'],
        ':approval_url' => config('mailvio_dashboard_domain') . "/sender/actions/mass-broadcast/approveAccountAccess?data=$encryptedData"
    ];
    $contentHtml = put_values_into_string($contentData, $contentHtml);
    $contentPlain = put_values_into_string($contentData, $contentPlain);

    $sendgrid = new \app\integrations\Sendgrid();

    try {
        $r = $sendgrid->send("Requesting Account Access for Mass Broadcasting", $approver['email'], $contentHtml, $contentPlain);
    }
    catch (\Exception $exception) {
        logError("Error while sending welcome email", __FILE__, __LINE__, $exception);
        return false;
    }
    return true;
}

exit;
