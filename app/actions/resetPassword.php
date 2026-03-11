<?php
    require_once '../includes/Database.php';
    require_once '../includes/helpers.php';
    require_once '../integrations/Sendgrid.php';
    require_once '../integrations/MPZMail.php';
    $post = $_POST;

    // check if $_POST is not empty
    if (!empty($post)){

        // check if all required input values are present in post
        if (!isset($post['encrypted_data']) ||
            !isset($post['password'])
        ){
            $ajaxresponse['error'] = "Missing data, make sure you filled out a password!";
            echo json_encode($ajaxresponse);
            exit;
        }

        $data = crypt_data($post['encrypted_data'], 'decrypt');
        $data = json_decode($data , true);

        $email = $data['email'];
        $password = strip_tags(trim($post['password']));

        if(strlen($post['password']) < 8){
            $ajaxresponse['error'] = "Your password should be at minimum 8 characters. Please fix that and try again";
            echo json_encode($ajaxresponse);
            exit;
        }

        $letter = preg_match('@[A-Za-z]@', $post['password']);
        $number    = preg_match('@[0-9]@', $post['password']);
        $specialChars = preg_match('@[^\w]@', $post['password']);
        if(!$letter || !$number || !$specialChars){
            $ajaxresponse['error'] = "Your password should have at least 1 letter, 1 number and 1 special character (#, @, $ etc). Yes we know these requirement can be annoying but until we have password-less solutions for everybody a necessary evil for security as that is no joke and nor is your list!";
            echo json_encode($ajaxresponse);
            exit;
        }

        if(stripos('password', $post['password']) !== false ||  stripos('qwerty', $post['password']) !== false){
            $ajaxresponse['error'] = "Your password contains too common phrases (e.g. 'password' or 'qwerty') and therefor is too weak, please create a stronger password.";
            echo json_encode($ajaxresponse);
            exit;
        }

        $currentDate = date('Y-m-d H:i:s');
        if ($currentDate > $data['valid_until']){
            $ajaxresponse['error'] = "The link you followed is expired, you will need to re-request your password reset link at <a href=\"https://mailvio.com/forgot-password\">mailvio.com/forgot-password</a>";
            echo json_encode($ajaxresponse);
            exit;
        }

        $pdo = new \app\config\Database();
        $pdo->getConnection();
        // Create a user entry in Mailvio db
        $user = $pdo->selectDataFromDb('users', ['first_name', 'auth_key','email', 'mpz_username', 'mpz_pw', 'mpz_api_key', 'mpz_account_id', 'mpz_auth_token', 'mpz_auth_token_expire_at'], ['email' => $email]);
        if (!$user || empty($user['mpz_username']) ){
            $ajaxresponse['error'] = "User with the given email does not exist, please contact support@kyvio.com for help.";
            echo json_encode($ajaxresponse);
            exit;
        }

        // get configs
        $config = config();
        if(!empty($user['mpz_username'])) {
            $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
            try
            {
                // Update password on mpz user account
                $userMpzApiKey = $user['mpz_api_key'];
                $userMpzPassword = crypt_data($user['mpz_pw'], 'decrypt');
                $response = $mPZMail->resetPassword($userMpzApiKey, $password, $userMpzPassword);

                // Update mpz_pw on our database
                $sql = "UPDATE users SET mpz_pw = :pw WHERE email = :email";
                $pdo->query($sql,[":email" => $email, ":pw" => crypt_data($password)]);
            }
            catch(\Exception $exception)
            {
                logError("Error while setting pw of a child account in reset pw page. $password and auth key: ".json_encode($user), __FILE__, __LINE__, $exception);
                $exc = $exception->getMessage();
                $ajaxresponse['error'] = "Try again in a few minutes or contact support support@kyvio.com. Password: $password and Exception: $exc";
                echo json_encode($ajaxresponse);
                exit;
            }
        }
        //now also update the pw on our side:
        $sql = "UPDATE users SET password = :pw WHERE email = :email";
        $pw = password_hash($password, PASSWORD_DEFAULT); //save hashed pw on our side too for later use
        $pdo->query($sql,[":email" => $email, ":pw" => $pw]);

        // send reset success password email to user
        $contentHtml = file_get_contents(__DIR__ . '/../mail/reset_password_success.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/reset_password_success_plain');

        $contentData = [
            ':first_name' => $user['first_name'],
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $r = $sendgrid->send("Mailvio password has been reset", $email, $contentHtml, $contentPlain);
        }
        catch (Exception $exception){
            logError("Error while sending pw reset successfully email ", __FILE__, __LINE__, $exception);
            //redirect_to_error_page(500 , "Error while sending password reset email however your password is successfully reset. You can login at mailvio.com/login with your new password.");
        }

        $ajaxresponse['success'] = "Your password is reset, you can now login with your new password";
        echo json_encode($ajaxresponse);
        exit;
    }
