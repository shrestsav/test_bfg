<?php
    require_once "../../integrations/Sendinblue.php";
    require_once "../../includes/helpers.php";
    require_once "../middlewares/dashboardAuthenticated.php";
    require_once '../../includes/blockedEmails.php'; //$blocked

    /**
     * Get configs
     */
    $config = getConfigs();

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    $post = $_POST;

    $response = [];

    $blockedEmailProviders = array(
        'yahoo.com','gmail.com','hotmail.com','outlook.com','icloud.com','mail.com','zoho.com','yandex.ru','protonmail.com'
    );

    $post['email'] = strtolower(trim($post['email']));
    if (!isset($post['email']) || !filter_var($post['email'], FILTER_VALIDATE_EMAIL)) {
        $response['errors'][] = "Sender email value should be a valid email address";
    }

    if (!isset($post['name']) || !preg_match('/^[A-Za-z ,.\'-]+$/i', $post['name'])) {
        $response['errors'][] = "Fill out a valid sender name!";
    }

    if (isset($response['errors'])){
        echo json_encode($response);
        exit;
    }

    //blocked email checks
    $edat2 = explode('@',$post['email']);
    $edat2[1] = strtolower(trim($edat2[1]));
    if(in_array($edat2[1], $blocked) || in_array($edat2[1], $blockedEmailProviders) ){
        //sender email can NOT be a free or disposable email
        $response['errors'][] = "Your sender email is in our blocked list, contact support@kyvio.com for help. Remember you can NOT use a free email provider as sender email!";
    }

    //blocked email checks
    $edat2 = explode('@',$post['email']);
    $edat2[1] = strtolower(trim($edat2[1]));
    if(in_array($edat2[1], $blocked) || in_array($edat2[1], $blockedEmailProviders) ){
        //sender email can NOT be a free or disposable email
        $response['errors'][] = "Your sender email is in our blocked list, contact support@kyvio.com for help. Remember you can NOT use a free email provider as sender email!";
    }

    if (isset($response['errors'])){
        echo json_encode($response);
        exit;
    }

    $sendinblue = new \app\integrations\Sendinblue($user['auth_key']);

    //step 1 do we need to add new domain?
    $senders = [];
    try {
        $accountSendersRequest = $sendinblue->getAccountSenders();
        $senders = $accountSendersRequest['senders'];
    }
    catch (Exception $exception){
        logError("Error while getting account senders in Sendinblue via Senders interface. Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
        $response['errors'][] = "The system failed to retrieve your account senders. It is possible we are currently experiencing heavy load. Please try again in a few minutes. If the problem persist please contact support.";
        //that means creating sender is useless
        echo json_encode($response);
        exit;
    }

    sleep(3);

    $domainexist = false;
    foreach($senders as $k => $sender){
        $domaindat = explode('@', $sender['email']);
        $senderdom = $domaindat[1];
        if(strtolower(trim($senderdom)) == strtolower(trim($edat2[1])) ){
            $domainexist = true;
            break;
        }
    }

    if($domainexist == false){
        try {
            $sendinbluereseller = new \app\integrations\Sendinblue($config['sendinblue']);
            // create a domain with sender email domain $edat2[1] = sender domain based on sender email.
            $sendinbluereseller->createDomain($user['auth_key'], ['domain' => $edat2[1]]);
        }
        catch (\Exception $exception){
            logError("Error while creating sender domain Sendinblue ".$edat2[1], __FILE__, __LINE__, $exception);
            $response['errors'][] = "The system failed to add the domain from your email. Please contact support at support@kyvio.com - make sure to mention the exact details you used to create the sender.";

            //that means creating sender is useless
            echo json_encode($response);
            exit;
        }
    }

    sleep(3);

    try {
        $accountIps = $sendinblue->getAccountDedicatedIps();

        $ip = $accountIps['ips'][0]['ip'];
        $ipDomain = get_pool_ips()['pool_ip_domains'][$ip];

        $createAccountSendersRequest = $sendinblue->createSender([
            'name' => $post['name'],
            'email' => $post['email'],
            'ip' => $ip,
            'ipdomain' => $ipDomain
        ]);
    }
    catch (Exception $exception){
        logError("Error while creating account sender for in Sendinblue via Senders interface. Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
        $response['errors'][] = "The system failed to create an account sender. Please contact support.";
    }

    echo json_encode($response);
    exit;
