<?php
    require_once '../../includes/helpers.php';
    require_once "../../integrations/MPZMail.php";
    require_once "../middlewares/dashboardAuthenticated.php";

    /**
     * Get configs
     */
    $config = getConfigs();

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
    $ssoToken = null;

    try {
        $ssoTokenRequest = $mPZMail->getSsoToken($user['mpz_username'], crypt_data($user['mpz_pw'], 'decrypt'), $config['mpz_app_url']);
        $ssoToken = $ssoTokenRequest['token'];
    } catch (Exception $exception){
        logError("Error while getting sso for user in Sendinblue via Senders interface.Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
    }

    echo json_encode(['token' => $ssoToken]);
    exit;
