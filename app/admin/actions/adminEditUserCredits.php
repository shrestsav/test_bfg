<?php
    set_time_limit(0);
    ini_set('max_execution_time', '0');

    require_once "../middlewares/adminSessionTimeout.php";
    require_once "../middlewares/adminAuthenticated.php";
    require_once "../../includes/Database.php";
    require_once "../../includes/helpers.php";
    require_once "../../integrations/Sendinblue.php";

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

    if(!is_array($config["mailviounlimproduct"]) && count($config["mailviounlimproduct"]) < 1){
        $mess = "CRITICAL|".__FILE__."|".__LINE__."| Config value for mailviounlimproduct is empty or not an array - critical!! exitting";
        logError($mess, __FILE__, __LINE__);
        exit;
    }

    unset($_SESSION['update_user_errors']);
    unset($_SESSION['update_user_credits_errors']);

    /**
     *  If post is not empty process the user creation
     */
    if (!empty($post)) {

        $userId = isset($post['user_id']) && !empty($post['user_id']) ? $post['user_id'] : null;

        /**
         * If user id is missing from post data redirect to users page
         */
        if (is_null($userId)){
            header("Location: /admin/users");
            exit;
        }

        $validFormData = true;

        if (!empty($post['email_credits']) && !filter_var($post['email_credits'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_credits_errors'][] = "Fill out a valid email credits!";
            $validFormData = false;
        }
        if (!empty($post['email_ot_credits']) && !filter_var($post['email_ot_credits'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_credits_errors'][] = "Fill out a valid onetime email credits!";
            $validFormData = false;
        }
        if (!empty($post['sms_credits']) && !filter_var($post['sms_credits'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_credits_errors'][] = "Fill out a valid sms credits!";
            $validFormData = false;
        }
        if (!empty($post['sms_ot_credits']) && !filter_var($post['sms_ot_credits'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_credits_errors'][] = "Fill out a valid onetime sms credits!";
            $validFormData = false;
        }
        if (!empty($post['daily_limit']) && !filter_var($post['daily_limit'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_credits_errors'][] = "Fill out a valid daily limit!";
            $validFormData = false;
        }
        if (!empty($post['max_contacts']) && !filter_var($post['max_contacts'], FILTER_VALIDATE_INT)) {
            $_SESSION['update_user_credits_errors'][] = "Fill out a valid max contacts!";
            $validFormData = false;
        }

        /**
         * If form data is not valid , redirect back to edit page
         */
        if ($validFormData == false){
            header("Location: /admin/editUser?id=$userId");
            exit;
        }

        /**
         * Get user with credits
         */
        $selectUserWithCreditsSql = "SELECT u.* ,uc.email_credits,uc.email_ot_credits,uc.sms_credits,uc.sms_ot_credits,uc.daily_limit,uc.max_contacts
                                    FROM users AS u
                                    LEFT JOIN user_credits AS uc
                                    ON uc.user_id = u.id
                                    WHERE u.id=:user_id";
        $user = $pdo->query($selectUserWithCreditsSql, [':user_id' => $userId], 1);

        //determine if user is unlimited or not
        $getUserSubscriptionsSql = "SELECT p.id as prodid
                                    FROM subscriptions as s
                                    LEFT JOIN products as p ON s.product_id = p.id
                                    WHERE user_id=:userId";
        $userSubscriptions = $pdo->query($getUserSubscriptionsSql, [':userId' => $userId], 2);

        //lets determien if user is unlimited user or not
        $userIsUnlimited = false;
        //logError("unlimitedprodids config ".$config["mailviounlimproduct"]." : ".json_encode($config["mailviounlimproduct"]), __FILE__, __LINE__);
        foreach($userSubscriptions as $k => $row){
            if(in_array($row['prodid'], $config["mailviounlimproduct"]) ){
                $userIsUnlimited = true;
                break;
            }
        }

        /**
         * Check if the credit values are updated
         */
        $emailCredits = $user['email_credits'];
        $emailOtCredits = $user['email_ot_credits'];
        $smsCredits = $user['sms_credits'];
        $smsOtCredits = $user['sms_ot_credits'];
        $dailyLimit = $user['daily_limit'];
        $creditsUpdated = false;

        if ($post['email_credits'] != $user['email_credits']){
            $emailCredits = $post['email_credits'];
            $creditsUpdated = true;
        }
        if ($post['email_ot_credits'] != $user['email_ot_credits']){
            $emailOtCredits = $post['email_ot_credits'];
            $creditsUpdated = true;
        }
        if ($post['sms_credits'] != $user['sms_credits']){
            $smsCredits = $post['sms_credits'];
            $creditsUpdated = true;
        }
        if ($post['sms_ot_credits'] != $user['sms_ot_credits']){
            $smsOtCredits = $post['sms_ot_credits'];
            $creditsUpdated = true;
        }
        if ($post['daily_limit'] != $user['daily_limit']){
            $dailyLimit = $post['daily_limit'];
            $creditsUpdated = true;
        }

        /**
         * if max_contacts is updated
         */
        if ($post['max_contacts'] != $user['max_contacts']){
            /**
             * Update the user in our db
             */
            $updateUserCreditsSql = "UPDATE user_credits SET max_contacts= :max_contacts WHERE user_id=:user_id";
            $pdo->query($updateUserCreditsSql, ["max_contacts" => $post["max_contacts"], "user_id" => $userId]);
        }

        /**
         * If at least 1 type of credits is updated make a requset to SIB for updating the credits there
         */
        if ($creditsUpdated){

            $sendinblue = new \app\integrations\Sendinblue($config['sendinblue']);
            $allEmailCredits = $emailCredits + $emailOtCredits;
            $allSmsCredits = $smsCredits + $smsOtCredits;

            try {
                if ($user['onboarding_period'] == 1 || $userIsUnlimited) {
                    /**
                     * If daily limit is greater than email credits use email limits value in SIB
                    */
                    if($dailyLimit > $allEmailCredits){
                        $allEmailCredits = $allEmailCredits;
                    }
                    else{
                        $allEmailCredits = $dailyLimit;
                    }
                    if($allEmailCredits > $config['maxunlimited_credits']) $allEmailCredits = $config['maxunlimited_credits']; //max daily credits in system
                    $sendinblue->setCreditsforChildAccount($user['auth_key'], $allEmailCredits, $allSmsCredits);
                }
                else {
                    if($allEmailCredits > 5000000) $allEmailCredits = 5000000; //max total credits for any account
                    $sendinblue->setCreditsforChildAccount($user['auth_key'], $allEmailCredits, $allSmsCredits);
                }
            }
            catch (\Exception $exception){
                logError("Error while setting credits to user in Sendinblue via Admin. Values from SIB account: {$user['email']}", __FILE__, __LINE__, $exception);
                $_SESSION['update_user_credits_errors'][] = "Error setting credits for account in Sendinblue. Error: ".$exception->getMessage();
                header("Location: /admin/editUser?id=$userId");
                exit;
            }

            /**
             * Loop over the post data to see which params have values so they will be updated in our db
             */
            $tableFillableFields = [
                'email_credits',
                'email_ot_credits',
                'sms_credits',
                'sms_ot_credits',
                'daily_limit'
            ];

            $updateSqlKeyValuePairs = "";
            $params = [
                ':user_id' => $userId
            ];

            foreach ($post as $key => $value){
                /**
                 * Check if $key is set to fillable table field name
                 */
                if (!in_array($key, $tableFillableFields)) continue;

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
             * Update the user in our db
             */
            $updateUserCreditsSql = "UPDATE user_credits SET {$updateSqlKeyValuePairs} WHERE user_id=:user_id";
            $pdo->query($updateUserCreditsSql, $params);

        }

        /**
         * Redirect back
         */
        header("Location: /admin/editUser?id=$userId");
        exit;
    }
