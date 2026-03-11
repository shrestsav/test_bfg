<?php
set_time_limit(0);
ini_set('max_execution_time', '0');

    require_once '../includes/Database.php';
    require_once '../includes/helpers.php';
    require_once '../integrations/Sendinblue.php';
    require_once '../integrations/Sendgrid.php';
    require_once '../includes/blockedEmails.php'; //$blocked

    $blockedEmailProviders = array(
        'yahoo.com','gmail.com','hotmail.com','outlook.com','icloud.com','mail.com','zoho.com','yandex.ru','protonmail.com'
    );

    /**
     * Function to send an email to support asking to manually associate ip to child account with master account
     *
     * @param $email
     * @param $ip
     */
    function sendEmailToSupportForAssociateIpToChildAccount($email, $ip, $config){
        // send welcome email to user
        $contentHtml = file_get_contents(__DIR__ . '/../mail/support_email_associate_ip.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/support_email_associate_ip_plain');

        $contentData = [
            ':email' => $email,
            ':ip' => $ip,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendinblue = new \app\integrations\Sendinblue($config['sib_neil']);
        //$sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $subject = "Mailvio registration issue with associating ip to child account";
            $sendinblue->sendTransactionalEmail("support@kyvio.com", $subject, $contentHtml, $contentPlain);
            //$sendgrid->send($subject, "support@kyvio.com", $contentHtml, $contentPlain);
        }
        catch (\Exception $exception){
            logError("Error while sending email to support to associate an ip to child account", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "The system failed to send email to support for manual ip association to the given account, please contact <a href='http://support.kyvio.com'>support</a>";
            echo json_encode($ajaxresponse);
            exit;
        }
    }

    /**
     * Function to send an email to support asking to manually add a sender domain with master account
     *
     * @param $email
     * @param $domain
     */
    function sendEmailToSupportForAddingSenderDomain($email, $domain, $config){
        // send welcome email to user
        $contentHtml = file_get_contents(__DIR__ . '/../mail/support_email_sender_domain.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/support_email_sender_domain_plain');

        $contentData = [
            ':email' => $email,
            ':domain' => $domain,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendinblue = new \app\integrations\Sendinblue($config['sib_neil']);
        //$sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $subject = "Mailvio registration issue with creating sender domain";
            $sendinblue->sendTransactionalEmail("support@kyvio.com", $subject, $contentHtml, $contentPlain);
            //$sendgrid->send($subject, "support@kyvio.com", $contentHtml, $contentPlain);
        }
        catch (\Exception $exception){
            logError("Error while sending email to support to create a sender domain", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "The system failed to send email to support for manual sender domain creation for the given account, please contact <a href='http://support.kyvio.com'>support</a>";
            echo json_encode($ajaxresponse);
            exit;
        }
    }

    function sendEmailToSupport($message,$config){
        $sendinblue = new \app\integrations\Sendinblue($config['sib_neil']);
        //$sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $subject = "URGENT: Mailvio manual action needed!!";
            $sendinblue->sendTransactionalEmail("support@kyvio.com", $subject, $message, $message);
            //$sendgrid->send($subject, "support@kyvio.com", $message, $message);
        }
        catch (\Exception $exception){
            logError("Error while sending email to support to create a sender domain", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "The system failed to send email to support, please contact <a href='http://support.kyvio.com'>support</a>";
            echo json_encode($ajaxresponse);
            exit;
        }
    }

    /**
     * Function to send an email to support asking to manually craete a sender with master account
     *
     * @param $email
     * @param $firstName
     * @param $ip
     */
    function sendEmailToSupportForCreatingSender($email, $firstName, $ip, $config){
        // send welcome email to user
        $contentHtml = file_get_contents(__DIR__ . '/../mail/support_email_sender_domain.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/support_email_sender_domain_plain');

        $contentData = [
            ':email' => $email,
            ':firstName' => $firstName,
            ':ip' => $ip,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendinblue = new \app\integrations\Sendinblue($config['sib_neil']);
        //$sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $subject = "Mailvio registration issue with creating sender";
            $sendinblue->sendTransactionalEmail("support@kyvio.com", $subject, $contentHtml, $contentPlain);
            //$sendgrid->send($subject, "support@kyvio.com", $contentHtml, $contentPlain);
        }
        catch (\Exception $exception){
            logError("Error while sending email to support to create a sender", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "The system failed to send email to support for manual sender creation, please contact <a href='http://support.kyvio.com'>support</a>";
            echo json_encode($ajaxresponse);
            exit;
        }
    }

    $post = $_POST;

    // check if $_POST is not empty
    if (!empty($post) ){

        // check if all required input values are present in post
        if (!isset($post['encrypted_data']) ||
            !isset($post['first_name']) ||
            !isset($post['last_name']) ||
            !isset($post['password']) ||
            !isset($post['company_name']) ||
            !isset($post['sender_name']) ||
            !isset($post['sender_email'])
        ){
            $ajaxresponse['error'] = "Please fill out all requested data on the registration page";
            echo json_encode($ajaxresponse);
            exit;
        }

        if (!preg_match('/^[\p{L} ]+$/u', $post['first_name'])){
            $ajaxresponse['error'] = "Fill out a valid first name!";
            echo json_encode($ajaxresponse);
            exit;
        }

        if (!preg_match('/^[\p{L} -]+$/u', $post['last_name'])){
            $ajaxresponse['error'] = "Fill out a valid last name!";
            echo json_encode($ajaxresponse);
            exit;
        }

        if (!preg_match('/^[\p{L} 0-9-]+$/u', $post['company_name'])){
            $ajaxresponse['error'] = "Fill out a valid company name!";
            echo json_encode($ajaxresponse);
            exit;
        }

        if (!preg_match('/^[\p{L} ]+$/u', $post['sender_name'])){
            $ajaxresponse['error'] = "Fill out a valid sender name!";
            echo json_encode($ajaxresponse);
            exit;
        }

        if(!filter_var($post['sender_email'], FILTER_VALIDATE_EMAIL)) {
            $ajaxresponse['error'] = "Sender email value should be a valid email address";
            echo json_encode($ajaxresponse);
            exit;
        }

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

        $user_data = strip_tags(trim($post['encrypted_data']));
        $firstName = strip_tags(trim($post['first_name']));
        $lastName = strip_tags(trim($post['last_name']));
        $password = strip_tags(trim($post['password']));
        $companyName = strip_tags(trim($post['company_name']));
        $senderName = strip_tags(trim($post['sender_name']));
        $senderEmail = strip_tags(trim($post['sender_email']));

        $data = crypt_data($user_data, 'decrypt');
        $data = json_decode($data , true);
        if ($data == false){
            $ajaxresponse['error'] = "Invalid data submitted, tampered with encrypted data. Please contact support at support@kyvio.com";
            echo json_encode($ajaxresponse);
            exit;
        }
        $email = $data['email'];

        //blocked email checks
        $edat2 = explode('@',$senderEmail);
        if(in_array($edat2[1], $blocked) || in_array($edat2[1], $blockedEmailProviders) ){
            //sender email can NOT be a free or disposable email
            $ajaxresponse['error'] = "Your sender email is in our blocked list, contact support@kyvio.com for help. Remember you can NOT use a free email provider as sender email!";
            echo json_encode($ajaxresponse);
            exit;
        }

        // get configs
        $config = getConfigs();

        $pdo = new \app\config\Database();
        $pdo->getConnection();

        // Get user from db and update name
        $user = $pdo->selectDataFromDb('users' , ['id'] , ['email' => $email]);
        if(!$user){
            $ajaxresponse['error'] = "User not found, contact support@kyvio.com for help. Error: ".__LINE__;
            echo json_encode($ajaxresponse);
            exit;
        }

        //now set users normal credits in our db based on products he has bought
        $sql = "SELECT p.* FROM products AS p LEFT JOIN subscriptions AS s ON p.id = s.product_id WHERE s.user_id = :userid AND (s.status = '1' OR (s.status ='0' AND s.period = 'onetime'))";
        $products = $pdo->query($sql,[":userid" => $user['id']],2);
        $totalsmscredits = 0; $totalemailcredits = 0;$dailylimit = 0;
        foreach($products as $k => $product){
            $totalemailcredits = $totalemailcredits + $product['email_credits'];
            $totalsmscredits = $totalsmscredits + $product['sms_credits'];
        }
        $dailylimit = rand(250,300); //if they don't use it it will stray under activation safe us some money

        //now lets create everything in SIB
        $sendinblue = new \app\integrations\Sendinblue($config['sendinblue']);
        try {
            // Create a reseller child account in Sendinblue
            $sibAccount = $sendinblue->createChildAccount([
                'email'       =>  $email,
                'firstName'   =>  $firstName,
                'lastName'    =>  $lastName,
                'companyName' =>  $companyName,
                'password'    =>  $password
            ]);
        }
        catch (\Exception $exception){
            logError("Error while creating user in Sendinblue. Values from SIB account: $email, $firstName, $lastName, $companyName, $password", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "The system failed to create your account please try to change your password and make sure not to repeat a previous password or use a very common password (like 'password' or 'qwerty'). If that does not help please contact <a href='http://support.kyvio.com'>support</a> (".__LINE__.")";
            echo json_encode($ajaxresponse);
            exit;
        }

        if (!isset($sibAccount['authKey'])){
            logError("Error while creating user in Sendinblue ($email, $firstName, $lastName, $companyName, $password). Missing auth key in response. ".print_r($sibAccount, true), __FILE__, __LINE__);
            $ajaxresponse['error'] = "The system failed to create an account, please contact <a href='http://support.kyvio.com'>support</a> and provide the details you used to create your account. (".__LINE__.")";
            echo json_encode($ajaxresponse);
            exit;
        }

        //first time so user_credits entry needs to be created
        $sql = "INSERT INTO user_credits (user_id,email_credits,sms_credits,daily_limit) VALUES (:userid,'$totalemailcredits','$totalsmscredits','$dailylimit')";
        $pdo->query($sql,[":userid" => $user['id']]);

        $childAuthKey = $sibAccount['authKey'];

        //authkey is critical so save that directly
        $pw = password_hash($password, PASSWORD_DEFAULT); //save hashed pw on our side too for later use
        $sql = "UPDATE users SET first_name = :fname, last_name = :lname, auth_key = :key, password = :pw WHERE id = :userid";
        $pdo->query($sql,[":fname"=> $firstName,":lname" => $lastName, ":userid" => $user['id'], ":key" => $childAuthKey, ":pw" => $pw]);

        $poolIpsWithDomains = get_pool_ips();
        $sandboxIp = $poolIpsWithDomains['sandbox_good_pool_ips'][array_rand($poolIpsWithDomains['sandbox_good_pool_ips'])];
        $sandboxIpId = $poolIpsWithDomains['pool_ips_ids'][$sandboxIp];
        $sandboxIpDomain = $poolIpsWithDomains['pool_ip_domains'][$sandboxIp];

        try {
            // associate pool ip with newly created account
            $sendinblue->associateIpToChildAccount($childAuthKey, ['ip' => $sandboxIp]);
        }
        catch (\Exception $exception){
            logError("Error while associating pool sandbox ip to account in Sendinblue Sandbox IP: |$sandboxIp| \n CHild auth Key: $childAuthKey", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "Your account has been created but needs manual action from support, they have been informed. You can login to your account but not sent emails yet.";

            // send email to support and ask to do this action manually
            sendEmailToSupportForAssociateIpToChildAccount($email, $sandboxIp, $config);
        }

        /**
         * Create has ip relation for user and pool ip
         */
        $sql = "INSERT INTO has_ip(user_id,pool_ip_id) VALUES ('{$user['id']}', '{$sandboxIpId}')";
        $pdo->query($sql, []);

        sleep(1);
        try {
            // create a domain with sender email domain $edat2[1] = sender domain based on sender email.
            $sendinblue->createDomain($childAuthKey , ['domain' => $edat2[1]]);
        }
        catch (\Exception $exception){
            logError("Error while creating sender domain Sendinblue ".$edat2[1], __FILE__, __LINE__, $exception);

            // send email to support and ask to do this action manually
            sendEmailToSupportForAddingSenderDomain($email, $edat2[1], $config);
        }

        $sendinblueChild = new \app\integrations\Sendinblue($childAuthKey);
        try {
            // create a sender
            $sendinblueChild->createSender([
                'email'     => $senderEmail,
                'name'      => $senderName,
                'ip'        => $sandboxIp,
                'ipdomain'  => $sandboxIpDomain
            ]);
        }
        catch (\Exception $exception){
            logError("Error while creating sender email: |$email| Name: |$senderName| IP: |$sandboxIp|", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "Your account has been created but needs manual action from support, they have been informed. You can login to your account but not sent any emails yet.";
            // send email to support and ask to do this action manually
            sendEmailToSupportForCreatingSender($email, $senderName, $sandboxIp, $config);
        }

        try {
            // activate child account statuses
            $sendinblue->updateChildAccountActivationStatus($childAuthKey, [
                'transactionalEmail' => true,
                'transactionalSms'   => true,
                'marketingAutomation' => true
            ]);
        }
        catch (\Exception $exception){
            logError("Error while activating account statuses in Sendinblue", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "Your account has been created but needs manual action from support, they have been informed. You can login to your account but not sent any emails yet.";
            $message = "Hi support <br />System failed to activated modules for a new user. Please do this asap manually. Sender email: $senderEmail. Buyer email: ".$user['email'];
            sendEmailToSupport($message, $config);
        }

        //send mailvio welcome email
        $contentHtml = file_get_contents(__DIR__ . '/../mail/registration_welcome.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/registration_welcome_plain');

        $contentData = [
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $subject = "Mailvio - login details inside";
            //$sendinblue->sendTransactionalEmail($email, $subject, $contentHtml, $contentPlain);
            $sendgrid->send($subject, $email, $contentHtml, $contentPlain);
        }
        catch (\Exception $exception){
            logError("Error while sending welcome email", __FILE__, __LINE__, $exception);
            //$ajaxresponse['error'] = "Error sending your welcome email.");
        }

        sleep(1);
        //now set credits.
        //We start with dailylimit for email credits for everybody as part of our onboarding safety process
        try{
            $deb = 0;
            if($dailylimit > 0 && $totalsmscredits > 0){
                $deb = 1;
                $sendinblue->addCreditsToChildAccount($childAuthKey, ['email' => $dailylimit, 'sms' => $totalsmscredits]);
            }
            elseif($dailylimit > 0){
                $deb = 2;
                $sendinblue->addCreditsToChildAccount($childAuthKey, ['email' => $dailylimit]);
            }
            elseif($totalsmscredits > 0){
                $deb = 3;
                $sendinblue->addCreditsToChildAccount($childAuthKey, ['sms' => $totalsmscredits]);
            }
        }
        catch (\Exception $exception){
            logError("Error setting credits to start dailylimit: |$dailylimit| sms: |$totalsmscredits| (Error: $deb)\nAuth key: $childAuthKey", __FILE__, __LINE__, $exception);
            $ajaxresponse['error'] = "Our apologies we had an error setting your first day email credits (Error: $deb). Our support team is informed and will fix it ASAP!";
            $message = "Hello<br />System failed to set credits to new Mailvio account! Dailylimit credits: $dailylimit | SMS credits: $totalsmscredits. Please set them manually asap, and inform devs about the issue. Auth key: $childAuthKey<br />Email: $email<br />Name: $firstName<br />(Error: $deb)";
            sendEmailToSupport($message, $config);
        }

        $ajaxresponse['success'] = "Your new Mailvio account has been created successfully, you can now continue and login to your account.";
        echo json_encode($ajaxresponse);
        exit;
    }
    else{
        $ajaxresponse['error'] = "No data received";
        echo json_encode($ajaxresponse);
        exit;
    }
    exit;
