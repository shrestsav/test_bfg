<?php
    require_once "../../integrations/Sendinblue.php";
    require_once "../middlewares/dashboardAuthenticated.php";

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    $post = $_POST;

    $sendinblue = new \app\integrations\Sendinblue($user['auth_key']);

    $response['success'] = false;

    try {
        $deleteAccountSendersRequest = $sendinblue->deleteSender($post['sender_id']);
        $response['success'] = true;
    } catch (Exception $exception){
        logError("Error while deleting account sender in Sendinblue via Senders interface. Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
        $response['errors'][] = "The system failed to delete the account sender. Please contact support at support@kyvio.com";
    }

    echo json_encode($response);
    exit;