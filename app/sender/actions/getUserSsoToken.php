<?php
    require_once '../../includes/helpers.php';
    require_once "../../integrations/Sendinblue.php";
    require_once "../middlewares/dashboardAuthenticated.php";

    /**
     * Get configs
     */
    $config = getConfigs();

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    $sendinblue = new \app\integrations\Sendinblue($config['sendinblue']);
    $ssoToken = null;

    try {
        $ssoTokenRequest = $sendinblue->getSsoToken($user['auth_key']);
        $ssoToken = $ssoTokenRequest['token'];
    } catch (Exception $exception){
        logError("Error while getting sso for user in Sendinblue via Senders interface.Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
    }

    echo json_encode(['token' => $ssoToken]);
    exit;
