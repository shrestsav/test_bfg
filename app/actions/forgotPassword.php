<?php
    require_once '../includes/Database.php';
    require_once '../includes/helpers.php';
    require_once '../integrations/Sendgrid.php';

    $post = $_POST;

    // check if $_POST is not empty
    if (!empty($post)){

        // check if all required input values are present in post
        $email = strip_tags(trim($post['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)){
            redirect_to_error_page(400, "Please fill out a valid email address.");
        }

        $pdo = new \app\config\Database();
        $pdo->getConnection();

        // Create a user entry in Mailvio db
        $user = $pdo->selectDataFromDb('users', ['first_name','email'], ['email' => $email]);

        if (!$user){
            redirect_to_error_page(400, "User with the given email does not exist");
        }

        // get configs
        $config = config();

        // send forgot password email to user with link to reset the password
        $contentHtml = file_get_contents(__DIR__ . '/../mail/reset_password_link.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/reset_password_link_plain');

        $encryptedData = crypt_data(json_encode([
            'email' => $email,
            'valid_until' => date('Y-m-d H:i:s' , time() + 24 * 60 * 60)
        ]) , 'encrypt');

        $resetPasswordLink = "https://app.{$config['app_domain']}/reset-password.php?data={$encryptedData}";

        $contentData = [
            ':first_name' => $user['first_name'],
            ':reset_link' => $resetPasswordLink
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $r = $sendgrid->send("Mailvio password reset (valid 24h)", $email, $contentHtml, $contentPlain);
        }
        catch (Exception $exception){
            logError("Error while sending forgot password email ", __FILE__, __LINE__, $exception);
            redirect_to_error_page(500 , "Error while sending forgot password email, please contact support");
        }

        // redirect to login page
        header("Location: https://app.mailvio.com/login?pwreset=1");
        die();
    }
