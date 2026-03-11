<?php
require_once "../includes/helpers.php";
require_once '../includes/Database.php';
require_once '../integrations/MPZMail.php';

/**
 * Start session
 */
session_start();

/**
 * Set the db connection
 */
$pdo = new \app\config\Database();
$pdo->getConnection();

/**
 * Get configs
 */
$config = getConfigs();

$post = $_POST;

if (!empty($post)) {
    /**
     * if username or password is missing from post data redirect to login page
     */
    if (!isset($post['username']) || !isset($post['password'])) {
        $_SESSION["error"] = 'Username or password missing.';
        header('Location: /login');
        exit;
    }

    $username = strip_tags(trim($post['username']));
    $password = strip_tags(trim($post['password']));

    // Instead of checking the validity of username and password on our side, we check it directly on mpz side
    $MPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
    $ssoTokenRequest = $MPZMail->getSsoTokenWithErrorResponse($username, $password, $config['mpz_app_url']);

    // If there is an error, show the error message on FE
    if ($ssoTokenRequest['status'] == "error") {
        $_SESSION["error"] = $ssoTokenRequest['apiresponse']['error'];
        header('Location: /login');
        exit;
    }

    // If the response doesnot contain token, return with error
    if (!isset($ssoTokenRequest['apiresponse']['token'])) {
        $_SESSION["error"] = "Error with response, contact support.";
        header('Location: /login');
        exit;
    }

    $mpzPW = crypt_data($password); // crypt data for mpz_pw field
    $passwordHash = password_hash($password, PASSWORD_DEFAULT); // create password hash for password field

    // Update password, mpz_pw for the logged in user
    // This is the smart way to update the password on our side if user updates their password directly on mpz side
    $sql = "UPDATE users SET password=:passwordHash, mpz_pw=:mpzPW, mpz_credentials_valid = true WHERE email=:email";
    $pdo->query($sql, [
        ":email" => $username,
        ":passwordHash" => $passwordHash,
        ":mpzPW" => $mpzPW,
    ]);

    $getUserSql = "SELECT * FROM users WHERE email=:email";
    $user = $pdo->query($getUserSql, [":email" => $username], 1);

    // If the user doesnot exist in our database, return error
    if ($user == false) {
        $_SESSION["error"] = 'Invalid username';
        header('Location: /login');
        exit;
    }

    /**
     * set user auth status to dashboard in session
     */
    $_SESSION['dashboardAuthenticated'] = true;
    $_SESSION['dashboardAuthenticatedUser'] = $user;

    /**
     * redirect to v1-or-v2,if user is mpz user. else to dashboard
     */
    if (!empty($user['mpz_username']) && !empty($user['mpz_pw'])) {
        header('Location: /v1-or-v2');
    }
    else {
        header('Location: /mailvio2-register');
    }
    exit;
}
else {
    /**
     * redirect to login page
     */
    header('Location: /login');
    exit;
}
