<?php
    set_time_limit(0);
    ini_set('max_execution_time', '0');

    require_once "../middlewares/adminSessionTimeout.php";
    require_once "../middlewares/adminAuthenticated.php";
    require_once "../../includes/helpers.php";
    require_once "../../includes/Database.php";
    require_once "../../integrations/MPZMail.php";
    require_once "../../integrations/Sendgrid.php";
    require_once "../../includes/blockedEmails.php"; //$blocked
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

    /**
     *  If post is not empty process the user creation
     */
    if (!empty($post)) {
        $response = [];

        /**
         * Check if all required input values are present in post
         */
        if (!isset($post['email']) ||
            !isset($post['password']) ||
            !isset($post['first_name']) ||
            !isset($post['last_name']) ||
            !isset($post['company_name']) ||
            !isset($post['product_ids'][0]) ||
            $post['product_ids'][0] == ""
        ) {
            $response['errors'][] = "Please fill out all requested data";
            echo json_encode($response);
            exit;
        }

        $validFormData = true;

        if (!filter_var($post['email'], FILTER_VALIDATE_EMAIL)) {
            $response['errors'][] = "Email value should be a valid email address";
            $validFormData = false;
        }

        if (strlen($post['password']) < 8) {
            $response['errors'][] = "Password should be at minimum 8 characters. Please fix that and try again";
            $validFormData = false;
        }

        $letter = preg_match('@[A-Za-z]@', $post['password']);
        $number = preg_match('@[0-9]@', $post['password']);
        $specialChars = preg_match('@[^\w]@', $post['password']);
        if (!$letter || !$number || !$specialChars) {
            $response['errors'][] = "Password should have at least 1 letter, 1 number and 1 special character (#, @, $ etc). Yes we know these requirement can be annoying but until we have password-less solutions for everybody a necessary evil for security as that is no joke and nor is your list!";
            $validFormData = false;
        }

        if (stripos('password', $post['password']) !== false || stripos('qwerty', $post['password']) !== false) {
            $response['errors'][] = "Password contains too common phrases (e.g. 'password' or 'qwerty') and therefor is too weak, please create a stronger password.";
            $validFormData = false;
        }

        if (!preg_match('/^[a-z ,.\'-]+$/i', $post['first_name'])) {
            $response['errors'][] = "Fill out a valid first name!";
            $validFormData = false;
        }

        if (!preg_match('/^[a-z ,.\'-]+$/i', $post['last_name'])) {
            $response['errors'][] = "Fill out a valid last name!";
            $validFormData = false;
        }

        /**
         * If form data is not valid , redirect back to create page
         */
        if ($validFormData == false){
            echo json_encode($response);
            exit;
        }

        /**
         * Strip HTML and PHP tags from a string
         */
        $email = strip_tags(trim($post['email']));
        $sql = "SELECT email FROM users WHERE email = '".$email."'";
        $emailAleadyExist= $pdo->query($sql, [], 1);
        if(!empty($emailAleadyExist)){
            $response['errors'][] = "Email already in use!";
            echo json_encode($response);
            exit;
        }
        $password = strip_tags(trim($post['password']));
        $passwordEncoded = password_hash(strip_tags(trim($post['password'])), PASSWORD_DEFAULT);
        $companyName = strip_tags(trim($post['company_name']));
        $firstName = strip_tags(trim($post['first_name']));
        $lastName = strip_tags(trim($post['last_name']));
        $country = !empty($post['country']) ? strip_tags(trim($post['country'])) : null;
        $city = !empty($post['city']) ? strip_tags(trim($post['city'])) : null;
        $zip = !empty($post['zip']) ? strip_tags(trim($post['zip'])) : null;
        $openRateReview = !empty($post['open_rate_review']) ? 1 : 0;
        $openSpamReview = !empty($post['spam_rate_review']) ? 1 : 0;
        $onboardingPeriod = !empty($post['onboarding_period']) ? 1 : 0;
        $productIds = explode(",", $post['product_ids'][0]);
        /**
         * Create a user in our db
         */
        $createUserSql = "INSERT INTO users (email,first_name,last_name,password,country,city,zip,open_rate_review,spam_review,onboarding_period) VALUES(:email,:fname,:lname,:password,:country,:city,:zip,:opr,:sr,:op)";
        $params = array(
            ":email" => $email,
            ":fname" => $firstName,
            ":lname" => $lastName,
            ":password" => $passwordEncoded,
            ":country" => $country,
            ":city" => $city,
            ":zip" => $zip,
            ":opr" => $openRateReview,
            ":sr" => $openSpamReview,
            ":op" => $onboardingPeriod,
        );
        $pdo->query($createUserSql, $params);
        $userId = $pdo->lastInsertId();
        /**
         * Get the selected products from db
         */
        $products = $pdo->selectDataFromDb('products', [], ['id' => $productIds], true);
        $mpzPlanId = NULL;
        foreach($products as $product){
            $mpzPlanId = $product['mpz_plan_id'];
            switch($product['period']){
                case "1":
                    $period = "year";
                    break;
                case "2":
                    $period = "month";
                    break;
                case "3":
                    $period = "onetime";
                    break;
                default:
                    $period = "onetime";
            }
            $dataToInsert = [
                'user_id' => $userId,
                'product_id' => $product['id'],
                'status' => 1,
                'period' => $period
            ];
            $expire_date = get_expire_date($period);
            if(!empty($expire_date)) {
                $dataToInsert['expire_date'] = $expire_date;
            }
            $pdo->insertDataToDb('subscriptions', $dataToInsert);
        }
        $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
        try
        {
            // Create account in MPZMail
            $data = ['emailAddress' => $email, 'firstName' => $firstName, 'lastName' => $lastName, 'password' => $password, 'accountName' => $companyName, 'url' => $config['mpz_app_url'] ];
            $mPZMailAccount = $mPZMail->createAccount($data);
        }
        catch(\Exception $exception)
        {
            $sql = "DELETE FROM users WHERE id= '".$userId."'";
            $pdo->query($sql, [],1);
            logError("Error while creating user in MPZMail. Values from MPZMail account: $email, $firstName, $lastName, $password", __FILE__, __LINE__, $exception);
            $msg = $exception->getMessage();
            if ($error = json_decode($msg, true))
            {
                if (!empty($error['apiresponse']['error']))
                {
                    $response['errors'][] = $error['apiresponse']['error'];
                    echo json_encode($response);
                    exit;
                }
            }
            $response['errors'][] = "The system failed to create your account please try to change your password and make sure not to repeat a previous password or use a very common password (like 'password' or 'qwerty').";
            echo json_encode($response);
            exit;
        }
        if (!isset($mPZMailAccount['accountMasterId']) || !isset($mPZMailAccount['apiKey']))
        {
            logError("Error while creating user in MPZ ($email, $firstName, $lastName, $password). Missing auth key in response. " . json_encode($mPZMailAccount, true) , __FILE__, __LINE__);
            $response['errors'][] = "The system failed to create an account";
            echo json_encode($response);
            exit;
        }
        //accountMasterId, apiKey, emailAddress and password is critical so save that directly
        $pw = crypt_data($password); //save encrypted pw on our side too for later use
        $sql = "UPDATE users SET mpz_username = :mpz_username, mpz_pw = :mpz_pw, mpz_api_key = :mpz_api_key, mpz_account_id = :mpz_account_id WHERE id = :userid";
        $pdo->query($sql, [":mpz_username" => $email, ":mpz_account_id" => $mPZMailAccount['accountMasterId'], ":userid" => $userId, ":mpz_api_key" => $mPZMailAccount['apiKey'], ":mpz_pw" => $pw]);
        try
        {
            // activate child account
            $response = $mPZMail->approveAccount($mPZMailAccount['accountMasterId'], $config['mpz_main_user_api_key']);
        }
        catch(\Exception $exception)
        {
            logError("Error while activating account statuses in MPZ", __FILE__, __LINE__, $exception);
            $response['errors'][] = "Account created, Approve account got error. Need to manually approve account and assign correct Mailserver";
            echo json_encode($response);
            exit;
        }
        // Now assign correct mailserver pool to user
        // Get user type
        $userType = get_user_type($userId);
        // Sql to get the correct pool for user
        $sql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
        if ($onboardingPeriod == 1 && $userType == 'ME')
        {
            // ME sandbox
            $type = 1;
        }
        elseif ($userType == 'ME')
        {
            // Mailserver pool for ME score (80-100) with type = 2
            $type = 2;
        }
        elseif ($onboardingPeriod == 1 && $userType == 'MP')
        {
            // MP sandbox good
            $type = 4;
        }
        elseif ($userType == 'MP')
        {
            // Mailserver pool for MP score (90-100) with type = 6
            $type = 6;
        }
        $pool = $pdo->query($sql, [':type' => $type], 1);
        if (empty($pool))
        {
            logError("Error while getting mail server pool for account  in MPZ, type : " . $type, __FILE__, __LINE__);
            $response['errors'][] = "Error while getting mail server pool for account  in MPZ, type : " . $type. " ".get_type_of_mailserver_in_words($type);
            echo json_encode($response);
            exit;
        }
        $newpool = $pool['pool_id'];
        try
        {
            $mPZMail->associateMailServerPoolToAccount($mPZMailAccount['accountMasterId'], $newpool, $config['mpz_main_user_api_key']);
            $poolId = get_mpz_pool_mapping()[$newpool]['our_db_mpz_pool_id'];
            $poolInsertSql = "INSERT INTO has_mpz_mail_server_pool (user_id, mpz_pool_id) VALUES (:userid, :poolId)";
            $pdo->query($poolInsertSql, [":userid" => $userId, ":poolId" => $poolId]);
        }
        catch(\Exception $exception)
        {
            logError("Error while assigning mail server pool for account  in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'] . ", pool : " . $newpool, __FILE__, __LINE__, $exception);
            $response['errors'][] = "Error while assigning mail server pool for account  in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'] . ", pool : " . $newpool;
            echo json_encode($response);
            exit;
        }

        try {
            $mpzAccount = $mPZMail->getAccount($mPZMailAccount['accountMasterId'], $config['mpz_main_user_api_key']);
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
            $mpzAccountUpdated = $mPZMail->updateAccount($mPZMailAccount['accountMasterId'], $mpzAccount['Account'], $config['mpz_main_user_api_key']);
        }
        catch(\Exception $exception)
        {
            logError("Error while updating  account plan in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'], __FILE__, __LINE__, $exception);
            $response['errors'][] = "Error while updating  account plan in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId']."(".$email.")";
            echo json_encode($response);
            exit;
        }

        /**
         * Send welcome email to created user
         */
        if(!sendWelcomeEmail([
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'onboarding_period' => $onboardingPeriod
        ], $password)){
            $response['errors'][] = "Account created and all good but error while sending welcome email";
            echo json_encode($response);
            exit;
        }

        /**
         * If there were errors while creating a user redirect back to create page and show the errors,if not redirect to users page
         */
        echo json_encode($response);
        exit;
    }

    /**
     * Send mailvio welcome email
     *
     * @param $user
     */
    function sendWelcomeEmail($user, $password){
        $contentHtml = file_get_contents('../../mail/registration_welcome_new.html');
        $contentPlain = file_get_contents('../../mail/registration_welcome_new_plain');
        $contentData = [
            ':first_name' => $user['first_name'],
            ':buyer_email' => $user['email'],
            ':password' => $password,
            ':mailvio_control_center' => "https://app.".config('app_domain')."/login",
            ':support_base_url' => config('support_base_url')
        ];
        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        try {
            $r = $sendgrid->send("Welcome new Mailvian!", $user['email'], $contentHtml, $contentPlain);
        }
        catch (\Exception $exception){
            logError("Error while sending welcome email", __FILE__, __LINE__, $exception);
            return false;
        }
        return true;
    }
