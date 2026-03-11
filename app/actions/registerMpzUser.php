<?php
set_time_limit(0);
ini_set('max_execution_time', '0');
require_once "../sender/middlewares/dashboardAuthenticated.php";
require_once '../includes/Database.php';
require_once '../includes/helpers.php';
require_once '../integrations/MPZMail.php';

/**
 * Get user from session
 */
$user = $_SESSION['dashboardAuthenticatedUser'];
$post = $_POST;
// check if $_POST is not empty
if (!empty($post))
{
    // If user already have account in Mailvio v2
    if(!empty($user['mpz_username']))
    {
        $ajaxresponse['error'] = "You already have a Mailvio v2 account. You can not register another account.";
        echo json_encode($ajaxresponse);
        exit;
    }
    // If user passed onboarding period and score < 70
    if( $user['onboarding_period'] == 0 && $user['sender_score'] < 70)
    {
        $ajaxresponse['error'] = "Your sender score is less than 70. You are not allowed to create an account in Mailvio v2. Please contact <a href='http://support.kyvio.com'>support</a> if you need any help";
        echo json_encode($ajaxresponse);
        exit;
    }
    // check if all required input values are present in post
    if ( !isset($post['password']) || !isset($post['confirm_password']))
    {
        $ajaxresponse['error'] = "Please fill out all requested data on the registration page";
        echo json_encode($ajaxresponse);
        exit;
    }
    if (!preg_match('/^[\p{L} ]+$/u', $post['account_name']))
    {
        $ajaxresponse['error'] = "Fill out a valid company name!";
        echo json_encode($ajaxresponse);
        exit;
    }
    if (strlen($post['password']) < 8)
    {
        $ajaxresponse['error'] = "Your password should be at minimum 8 characters. Please fix that and try again";
        echo json_encode($ajaxresponse);
        exit;
    }
    $letter = preg_match('@[A-Za-z]@', $post['password']);
    $number = preg_match('@[0-9]@', $post['password']);
    $specialChars = preg_match('@[^\w]@', $post['password']);
    if (!$letter || !$number || !$specialChars)
    {
        $ajaxresponse['error'] = "Your password should have at least 1 letter, 1 number and 1 special character (#, @, $ etc). Yes we know these requirement can be annoying but until we have password-less solutions for everybody a necessary evil for security as that is no joke and nor is your list!";
        echo json_encode($ajaxresponse);
        exit;
    }

    if (stripos('password', $post['password']) !== false || stripos('qwerty', $post['password']) !== false)
    {
        $ajaxresponse['error'] = "Your password contains too common phrases (e.g. 'password' or 'qwerty') and therefor is too weak, please create a stronger password.";
        echo json_encode($ajaxresponse);
        exit;
    }
    if($post['password'] != $post['confirm_password'])
    {
        $ajaxresponse['error'] = "Passwords do not match. Please re-enter password.";
        echo json_encode($ajaxresponse);
        exit;
    }
    $email = strtolower(strip_tags(trim($user['email'])));
    $accountName = strip_tags(trim($post['account_name']));
    $firstName = strip_tags(trim($user['first_name']));
    $lastName = strip_tags(trim($user['last_name']));
    $password = strip_tags(trim($post['password']));
    // get configs
    $config = getConfigs();

    $pdo = new \app\config\Database();
    $pdo->getConnection();
    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
    try
    {
        // Create account in MPZMail
        $data = ['emailAddress' => $email, 'firstName' => $firstName, 'lastName' => $lastName, 'password' => $password, 'accountName' => $accountName, 'url' => $config['mpz_app_url'], ];
        $mPZMailAccount = $mPZMail->createAccount($data);
    }
    catch(\Exception $exception)
    {
        logError("Error while creating user in MPZMail. Values from MPZMail account: $email, $firstName, $lastName, $password", __FILE__, __LINE__, $exception);
        $msg = $exception->getMessage();
        if ($error = json_decode($msg, true))
        {
            if (!empty($error['apiresponse']['error']))
            {
                $ajaxresponse['error'] = $error['apiresponse']['error'];
                echo json_encode($ajaxresponse);
                exit;
            }
        }
        $ajaxresponse['error'] = "The system failed to create your account please try to change your password and make sure not to repeat a previous password or use a very common password (like 'password' or 'qwerty'). If that does not help please contact <a href='http://support.kyvio.com'>support</a> (" . __LINE__ . ")";
        echo json_encode($ajaxresponse);
        exit;
    }
    if (!isset($mPZMailAccount['accountMasterId']) || !isset($mPZMailAccount['apiKey']))
    {
        logError("Error while creating user in MPZ ($email, $firstName, $lastName, $password). Missing auth key in response. " . json_encode($mPZMailAccount, true) , __FILE__, __LINE__);
        $ajaxresponse['error'] = "The system failed to create an account, please contact <a href='http://support.kyvio.com'>support</a> and provide the details you used to create your account. (" . __LINE__ . ")";
        echo json_encode($ajaxresponse);
        exit;
    }
    //accountMasterId, apiKey, emailAddress and password is critical so save that directly
    $pw = crypt_data($password); //save encrypted pw on our side too for later use
    $sql = "UPDATE users SET mpz_username = :mpz_username, mpz_pw = :mpz_pw, mpz_api_key = :mpz_api_key, mpz_account_id = :mpz_account_id WHERE id = :userid";
    $pdo->query($sql, [":mpz_username" => $email, ":mpz_account_id" => $mPZMailAccount['accountMasterId'], ":userid" => $user['id'], ":mpz_api_key" => $mPZMailAccount['apiKey'], ":mpz_pw" => $pw]);
    try
    {
        // activate child account
        $response = $mPZMail->approveAccount($mPZMailAccount['accountMasterId'], $config['mpz_main_user_api_key']);
    }
    catch(\Exception $exception)
    {
        logError("Error while activating account statuses in MPZ", __FILE__, __LINE__, $exception);
        $ajaxresponse['error'] = "Your account has been created but needs manual action from support, they have been informed. You can login to your account but not sent any emails yet.";
        $message = "Hi support <br />System failed to activate modules for a new user. Please do this asap manually in MPZ. Buyer email: " . $user['email'] . ", mpz_user :" . $email.", error :".$exception->getMessage();
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        echo json_encode($ajaxresponse);
        exit;
    }
    // Update session data
    $user['mpz_api_key'] = $mPZMailAccount['apiKey'];
    $user['mpz_account_id'] = $mPZMailAccount['accountMasterId'];
    $user['mpz_username'] = $email;
    $user['mpz_pw'] = $pw;
    $_SESSION['dashboardAuthenticatedUser'] = $user;
    // Now assign correct mailserver pool to user
    // Get user type
    $userType = get_user_type($user['id']);
    // Sql to get the correct pool for user
    $sql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
    if ($user['onboarding_period'] == 1 && $userType == 'ME')
    {
        // ME sandbox
        $type = 1;
    }
    elseif ($userType == 'ME')
    {
        switch ($user['sender_score'])
        {
            // Mailserver pool for ME score (80-100) with type = 2
            case $user['sender_score'] >= 80:
                $type = 2;
            break;
            // Mailserver pool for ME score (70-80) with type = 3    
            case $user['sender_score'] < 80 && $user['sender_score'] >= 70:
                $type = 3;
            break;
        }
    }
    elseif ($user['onboarding_period'] == 1 && $userType == 'MP')
    {
        // MP sandbox good
        $type = 4;
        $sqlCurrent = "SELECT * FROM has_ip hi 
            LEFT JOIN pool_ips pi ON hi.pool_ip_id  = pi.id
            WHERE user_id = '" . $user['id'] . "'";
        $currentIpPool = $pdo->query($sqlCurrent, [], 1);
        // Check if user is in MP sandbox bad
        if (!empty($currentIpPool) && $currentIpPool['is_sandbox_ip'] == 1)
        {
            $type = 5;
        }
    }
    elseif ($userType == 'MP')
    {
        switch ($user['sender_score'])
        {
            // Mailserver pool for MP score (90-100) with type = 6
            case $user['sender_score'] >= 90:
                $type = 6;
            break;
            // Mailserver pool for MP score (80-90) with type = 7
            case $user['sender_score'] < 90 && $user['sender_score'] >= 80:
                $type = 7;
            break;
            // Mailserver pool for MP score (70-80) with type = 8
            case $user['sender_score'] < 80 && $user['sender_score'] >= 70:
                $type = 8;
            break;
        }
    }
    $pool = $pdo->query($sql, [':type' => $type], 1);
    if (empty($pool))
    {
        logError("Error while getting mail server pool for account  in MPZ, type : " . $type, __FILE__, __LINE__);
        $ajaxresponse['error'] = "Your account has been created but needs manual action from support, they have been informed. You can login to your account but not sent any emails yet.";
        $message = "Hi support <br />System failed to find mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $user['email'] . ", mpz :" . $email . ", type of mailserver tried : " . get_type_of_mailserver_in_words($type);
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        echo json_encode($ajaxresponse);
        exit;
    }
    $newpool = $pool['pool_id'];
    try
    {
        $mPZMail->associateMailServerPoolToAccount($user['mpz_account_id'], $newpool, $config['mpz_main_user_api_key']);
        $poolId = get_mpz_pool_mapping()[$newpool]['our_db_mpz_pool_id'];

        $poolInsertSql = "INSERT INTO has_mpz_mail_server_pool (user_id, mpz_pool_id) VALUES (:userid, :poolId)";
        $pdo->query($poolInsertSql, [":userid" => $user['id'], ":poolId" => $poolId]);
    }
    catch(\Exception $exception)
    {
        logError("Error while assigning mail server pool for account  in MPZ, mpzuser :" . $user['mpz_account_id'] . ", pool : " . $newpool, __FILE__, __LINE__, $exception);
        $ajaxresponse['error'] = "Your account has been created but needs manual action from support, they have been informed. You can login to your account but not sent any emails yet.";
        $message = "Hi support <br />System failed to assign mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $user['email'] . ", mpz :" . $email . ", pool id : " . $newpool.", type of mailserver tried : " . get_type_of_mailserver_in_words($type). ", error : ".$exception->getMessage();
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        echo json_encode($ajaxresponse);
        exit;
    }
    /**
    * Update mpz plan
    * Get user's subscriptions with products
    */
    $getUserSubscriptionsSql = "SELECT p.mpz_plan_id
                                        FROM subscriptions as s
                                        LEFT JOIN products as p ON s.product_id = p.id
                                        WHERE user_id=:userId AND s.status = '1' AND p.status = '1'";
    $userSubscriptions = $pdo->query($getUserSubscriptionsSql, [':userId' => $user['id']], 2);
    $mpzPlanId = NULL;
    // Get higher plan id
    if(!empty($userSubscriptions)) {
        foreach ($userSubscriptions as  $userSubscription) {
            if($mpzPlanId < $userSubscription['mpz_plan_id']) {
                $mpzPlanId = $userSubscription['mpz_plan_id'];
            }
        }
    }

    try {
        $mpzAccount = $mPZMail->getAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
        if(!empty($mpzPlanId)) {
            $mpzAccount['Account']['AccountBillingId'] = $mpzPlanId;
        }
        $mpzAccount['Account']['invoice'] = true;
        $mpzAccount['Account']['options']['invoiceMadeTo'] = 'agency';
        $mpzAccount['Account']['options']['links'] = [
            'junk' => true,
            'update' => false,
            'preview' => false,
            'unsubscribe' => true
        ];
        $mpzAccountUpdated = $mPZMail->updateAccount($user['mpz_account_id'], $mpzAccount['Account'], $config['mpz_main_user_api_key']);
    }
    catch(\Exception $exception)
    {
        logError("Error while updating  account plan in MPZ, mpzuser :" . $user['mpz_account_id'], __FILE__, __LINE__, $exception);
        $ajaxresponse['error'] = "Your account has been created but have some issue in setting your plan, needs manual action from support, they have been informed.";
        $message = "Hi support <br />System failed to update the account plan for user. Please do this asap manually in MPZ. Buyer email: " . $user['email'] . ", mpz :" . $email . ", error : ".$exception->getMessage();
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        echo json_encode($ajaxresponse);
        exit;
    }
    $ajaxresponse['success'] = "Your Mailvio v2 account has been created succesfully. You can now continue and login to your new Mailvio v2 account as well as your old Mailvio v1 account. Note that Mailvio 1 will be online until end of April (+/-) so please start moving over soon (or contact our  <a href='http://support.kyvio.com'>support</a> for help with this!).";
    echo json_encode($ajaxresponse);
    exit;
}
else
{
    $ajaxresponse['error'] = "No data received";
    echo json_encode($ajaxresponse);
    exit;
}
exit;