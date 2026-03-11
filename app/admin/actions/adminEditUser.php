<?php
    set_time_limit(0);
    ini_set('max_execution_time', '0');

    require_once "../middlewares/adminSessionTimeout.php";
    require_once "../middlewares/adminAuthenticated.php";
    require_once "../../includes/Database.php";
    require_once "../../includes/helpers.php";
    require_once "../../integrations/MPZMail.php";
    use app\integrations\MPZMail;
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

    unset($_SESSION['update_user_errors']);
    unset($_SESSION['update_user_credits_errors']);

    /**
     *  If post is not empty process the user creation
     */
    if (!empty($post)) {
        $mPZMail = new MPZMail($config['mpz_api_url']);
        $userId = isset($post['user_id']) && !empty($post['user_id']) ? $post['user_id'] : null;

        /**
         * If user id is missing from post data redirect to users page
         */
        if (is_null($userId)){
            header("Location: /admin/users");
            exit;
        }

        $validFormData = true;
        $password = strip_tags(trim($post['password'] ?? ''));
        $resetPassword = false;
        if(!empty($password)) {
            if(strlen($password) < 8){
                $_SESSION['update_user_errors'][] = "Your password should be at minimum 8 characters. Please fix that and try again";
                $validFormData = false;
            }
            $letter = preg_match('@[A-Za-z]@', $password);
            $number    = preg_match('@[0-9]@', $password);
            $specialChars = preg_match('@[^\w]@', $password);
            if(!$letter || !$number || !$specialChars){
                $_SESSION['update_user_errors'][] = "Your password should have at least 1 letter, 1 number and 1 special character (#, @, $ etc). Yes we know these requirement can be annoying but until we have password-less solutions for everybody a necessary evil for security as that is no joke and nor is your list!";
                $validFormData = false;
            }

            if(stripos('password', $password) !== false ||  stripos('qwerty', $password) !== false){
                $_SESSION['update_user_errors'][] = "Your password contains too common phrases (e.g. 'password' or 'qwerty') and therefor is too weak, please create a stronger password.";
                $validFormData = false;
            }
            $resetPassword = true;
        }
        if (!empty($post['first_name']) && !preg_match('/^[a-z ,.\'-]+$/i', $post['first_name'])) {
            $_SESSION['update_user_errors'][] = "Fill out a valid first name!";
            $validFormData = false;
        }
        if (!empty($post['last_name']) && !preg_match('/^[a-z ,.\'-]+$/i', $post['last_name'])) {
            $_SESSION['update_user_errors'][] = "Fill out a valid last name!";
            $validFormData = false;
        }
        if (!empty($post['sender_score']) && !filter_var($post['sender_score'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_errors'][] = "Fill out a valid sender score!";
            $validFormData = false;
        }
        if (!empty($post['review_last_credits']) && !filter_var($post['review_last_credits'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_errors'][] = "Fill out a valid review last credits!";
            $validFormData = false;
        }
        if (!empty($post['created_at'])){
            try {
                $dateTimeObject = new DateTime($post['created_at']);
            } catch (Exception $exc) {
                $_SESSION['update_user_errors'][] = "Fill out a valid created at date!";
                $validFormData = false;
            }
        }
        if (!empty($post['updated_at'])){
            try {
                $dateTimeObject = new DateTime($post['updated_at']);
            } catch (Exception $exc) {
                $_SESSION['update_user_errors'][] = "Fill out a valid updated at date!";
                $validFormData = false;
            }
        }
        if (!empty($post['deleted_at'])){
            try {
                $dateTimeObject = new DateTime($post['deleted_at']);
            } catch (Exception $exc) {
                $_SESSION['update_user_errors'][] = "Fill out a valid deleted at date!";
                $validFormData = false;
            }
        }

        /**
         * If form data is not valid , redirect back to edit page
         */
        if ($validFormData == false){
            header("Location: /admin/editUser?id=$userId");
            exit;
        }
        /**
         * Set default values to those fileds which are empty
         */
        $post['can_mass_campaign'] = empty($post['can_mass_campaign']) ? 0 : 1;
        $post['open_rate_review'] = empty($post['open_rate_review']) ? 0 : 1;
        $post['spam_review'] = empty($post['spam_review']) ? 0 : 1;
        $post['onboarding_period'] = empty($post['onboarding_period']) ? 0 : 1;
        $post['sleep_account'] = empty($post['sleep_account']) ? 0 : 1;

        /**
         * Get user with credits
         */
        $selectUserWithCreditsSql = "SELECT u.*  FROM users AS u WHERE u.id=:user_id";
        $user = $pdo->query($selectUserWithCreditsSql, [':user_id' => $userId], 1);
        if ($user['onboarding_period'] != $post['onboarding_period']){
            // Now assign correct mailserver pool to user
            // Get user type
            $userType = get_user_type($user['id']);
            // Sql to get the correct pool for user
            $sql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
            if ($post['onboarding_period'] == 1 && $userType == 'ME')
            {
                // ME sandbox
                $type = 1;
            }
            elseif ($userType == 'ME')
            {
                // Mailserver pool for ME score (80-100) with type = 2
                $type = 2;
            }
            elseif ($post['onboarding_period'] == 1 && $userType == 'MP')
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
                $_SESSION['update_user_errors'][] = "Error while getting mail server pool for account  in MPZ, type : " . $type. " ".get_type_of_mailserver_in_words($type);
                header("Location: /admin/editUser?id=$userId");
                exit;
            }
            $newpool = $pool['pool_id'];
            try
            {
                $mPZMail->associateMailServerPoolToAccount($user['mpz_account_id'], $newpool, $config['mpz_main_user_api_key']);
                $poolId = get_mpz_pool_mapping()[$newpool]['our_db_mpz_pool_id'];
                $sql = "UPDATE has_mpz_mail_server_pool SET mpz_pool_id=:poolId WHERE user_id=:userId";
                $pdo->query($sql, ['poolId' => $poolId, 'userId' => $userId]);
            }
            catch(\Exception $exception)
            {
                logError("Error while assigning mail server pool for account  in MPZ, mpzuser :" . $user['email'] . ", pool : " . $newpool, __FILE__, __LINE__, $exception);
                $_SESSION['update_user_errors'][] = "Error while assigning mail server pool for account  in MPZ, mpzuser :" . $user['email'] . ", pool : " . $newpool;
                header("Location: /admin/editUser?id=$userId");
                exit;
            }

        }
        /**
         * if need to reset the password
         */
        $dataApi =[
            'firstName' => $post['first_name'],
            'lastName' => $post['last_name']
        ];
        if($resetPassword) {
            $dataApi['currentPassword'] = crypt_data($user['mpz_pw'], 'decrypt');
            $dataApi['password'] = $password;
        }

        // Update User account details on MPZ
        try{
            $userMpzApiKey = $user['mpz_api_key'];
            $mPZMail->updateAccountFromAdmin($userMpzApiKey, $dataApi);
        }
        catch (Exception $exception){
            $exceptionMessage = $exception->getMessage();
            $errorResponse = json_decode($exceptionMessage, true);

            if ($errorResponse != NULL && $errorResponse["status"] == "error" && isset($errorResponse["apiresponse"]["error"])) {
                $_SESSION['update_user_errors'][] = $errorResponse["apiresponse"]["error"];
            }
            else {
                $_SESSION['update_user_errors'][] = "Error in updating account, Please try again.";
            }
        }
        if (!empty($_SESSION["update_user_errors"])) {
            header("Location: /admin/editUser?id=$userId");
            exit;
        }
        if($resetPassword) {
            $sql = "UPDATE users SET password=:pwmain, mpz_pw = :pw WHERE id = :userId";
            $pwmain = password_hash($password, PASSWORD_DEFAULT); //save hashed pw on our side too for later use
            $pdo->query($sql,[":userId" => $userId, ":pw" => crypt_data($password), ":pwmain" => $pwmain]);
        }
        if (isset($_SESSION["update_user_errors"])){
            header("Location: /admin/editUser?id=$userId");
            exit;
        }

        /**
         * Loop over the post data to see which params have values so they will be updated in our db
         */
        $tableFillableFields = [
            'first_name',
            'last_name',
            'country',
            'city',
            'zip',
            'sender_score',
            'spam_review',
            'open_rate_review',
            'can_mass_campaign',
            'onboarding_period',
            'created_at',
            'updated_at',
            'deleted_at',
            'note'
        ];

        $updateSqlKeyValuePairs = "";
        $params = [
            'user_id' => $post['user_id']
        ];
        foreach ($post as $key => $value){
            /**
             * Check if $key is set to fillable table field name
             */
            if (!in_array($key, $tableFillableFields) || ($user[$key] == $value)) continue;

            /**
             * exclude user_id from update key => pair values as user_id is for where clause
             */
            if ($key != 'user_id'){
                $updateSqlKeyValuePairs .= "$key=:$key,";
            }
            $params[":$key"] = strip_tags(trim($value));
        }
        /**
         * remove the last , from sting
         */
        $updateSqlKeyValuePairs = rtrim($updateSqlKeyValuePairs, ",");

        /**
         * If $updateSqlKeyValuePairs equal to 0 means no data need to be updated for user.
         */
        if (strlen($updateSqlKeyValuePairs) == 0){
            header("Location: /admin/editUser?id=$userId");
            exit;
        }

        /**
         * Update the user in our db
         */
        $updateUserSql = "UPDATE users SET {$updateSqlKeyValuePairs} WHERE id=:user_id";
        $pdo->query($updateUserSql, $params);

        /**
         * Redirect back
         */
        header("Location: /admin/editUser?id=$userId");
        exit;
    }

