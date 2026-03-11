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
        if ( (!empty($post['expire_date']) && !is_array($post['expire_date']) ) || (!empty($post['subscription_id']) && !is_array($post['subscription_id']) ) ) {
            $_SESSION['update_user_subscription_errors'][] = "Fill out a valid data!";
            $validFormData = false;
        }
        /**
         * If form data is not valid , redirect back to edit page
         */
        if ($validFormData == false){
            header("Location: /admin/editUser?id=$userId");
            exit;
        }
        $expArray = [];
        $paymentSubscriptionIdArray = [];
        foreach ($post['expire_date'] as $subscriptionId => $expireDate) {
            $now       = new DateTime();
            $expireDateObj = DateTime::createFromFormat('Y-m-d', $expireDate);
            // Past or invalid date
            if ($expireDateObj < $now)
            {
                 continue;
            }
            $expArray[$subscriptionId] = $expireDate;
        }
        foreach ($post['subscription_id'] as $subscriptionId => $paymentSubscriptionId) {
            if(is_numeric($subscriptionId) && is_string($paymentSubscriptionId)){
                $paymentSubscriptionIdArray[$subscriptionId] = $paymentSubscriptionId;
            }
        }
        // Mass update all data in one query
        if(!empty($expArray)){
            $updateSql = "UPDATE subscriptions SET expire_date  = CASE ";
            foreach ($expArray as $id => $expireDate) {
                $updateSql .= "WHEN id = '".$id."' THEN '".$expireDate."' ";
            }
            $updateSql = $updateSql." ELSE `expire_date` END";
            $updateSql .="  WHERE id IN (".implode(',', array_keys($expArray)).") AND user_id = '".$userId."' AND period <> 'onetime'";
            $pdo->query($updateSql, []);
            // When successful Expiredate update
            $removeUserFromDeleteListSql = "UPDATE users SET to_be_deleted_set_date  = NULL WHERE id =  '".$userId."'";
            $pdo->query($removeUserFromDeleteListSql, []);
        }
        // Bulk update all subscription_id in one query
        if(!empty($paymentSubscriptionIdArray)){
            $updateSql = "UPDATE subscriptions SET subscription_id  = CASE ";
            foreach ($paymentSubscriptionIdArray as $id => $paymentSubscriptionId) {
                $updateSql .= "WHEN id = '".$id."' THEN '".$paymentSubscriptionId."' ";
            }
            $updateSql = $updateSql." ELSE `subscription_id` END";
            $updateSql .="  WHERE id IN (".implode(',', array_keys($paymentSubscriptionIdArray)).") AND user_id = '".$userId."'";
            $pdo->query($updateSql, []);
        }
        $sql = "SELECT * FROM subscriptions WHERE user_id = '".$userId."'";
        $existingSubs = $pdo->query($sql, [],2);
        $existingSubsArray = [];
        foreach ($existingSubs as $key => $sub) {
            $existingSubsArray[$sub['id']] = $sub;
        }
        $statusUpdated = false;
        $newStatus = false;
        foreach ($post['status'] as $subscriptionId => $status) {
            if(is_numeric($status) && is_numeric($subscriptionId) && is_numeric($userId) && ($status != $existingSubsArray[$subscriptionId]['status'])){
                $statusUpdated = true;
                $newStatus = $status; 
                $sql = "UPDATE subscriptions SET status = '".$status."' WHERE user_id ='".$userId."' AND id='".$subscriptionId."'";
                $pdo->query($sql, []);
            }
        }
        $productUpdated = false;
        $newProductId = false;
        foreach ($post['product'] as $subscriptionId => $product_id) {
            if(is_numeric($product_id) && is_numeric($subscriptionId) && is_numeric($userId) && ($product_id != $existingSubsArray[$subscriptionId]['product_id'])){
                $productUpdated = true;
                $newProductId = $product_id; 
                $sql = "UPDATE subscriptions SET product_id = '".$product_id."' WHERE user_id ='".$userId."' AND id='".$subscriptionId."'";
                $pdo->query($sql, []);
            }
        }
        if($statusUpdated || $productUpdated)
        {
            $sql = "SELECT s.product_id, s.status, u.mpz_account_id, u.mpz_username FROM users AS u LEFT JOIN subscriptions AS s ON u.id = s.user_id WHERE u.id = :userid ";
            $usersubs = $pdo->query($sql, [":userid" => $userId ], 2);
            $deactivate = true;
            if(is_array($usersubs) && count($usersubs) > 0){
                foreach($usersubs as $k => $row){
                    if($row['status'] == 1){
                        $deactivate = false;
                        break;
                    }
                }
            }
        }
        if($statusUpdated)
        {
            // OFF, Refund
            if(in_array($newStatus, [0,3]) && $deactivate){
                try
                {
                    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
                    // deactivate child account
                    $response = $mPZMail->unApproveAccount($usersubs[0]['mpz_account_id'], $config['mpz_main_user_api_key'], "User Refunded");
                }
                catch(\Exception $exception)
                {
                    logError("Error while deactivating account status in MPZ, acconut:" . $usersubs[0]['mpz_username'], __FILE__, __LINE__, $exception);
                    $_SESSION['update_user_subscription_errors'][] = "Error while deactivating account status in MPZ, acconut:" . $usersubs[0]['mpz_username'].", Please manaully Update that from MPZ";
                    header("Location: /admin/editUser?id=$userId");
                    exit;
                }
            }
            // Activating account back
            elseif($newStatus == 1 && !$deactivate){
                try
                {
                    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
                    // activate child account
                    $response = $mPZMail->approveAccount($usersubs[0]['mpz_account_id'], $config['mpz_main_user_api_key']);
                }
                catch(\Exception $exception)
                {
                    logError("Error while activating account status in MPZ, acconut:" . $usersubs[0]['mpz_username'], __FILE__, __LINE__, $exception);
                    $_SESSION['update_user_subscription_errors'][] = "Error while activating account status in MPZ, acconut:" . $usersubs[0]['mpz_username']. ", Please manaully Update that from MPZ";
                    header("Location: /admin/editUser?id=$userId");
                    exit;
                }
            }
        }
        // Change mpz planId
        if($productUpdated)
        {
            $sql = "SELECT * FROM products WHERE id = :product_id";
            $product = $pdo->query($sql, [":product_id" => $newProductId ], 1);
            if(empty($product["mpz_plan_id"]))
            {
                logError("Error while changing package for user:" . $usersubs[0]['mpz_username'].", No mpz plan for ".$product['name'], __FILE__, __LINE__);
                $_SESSION['update_user_subscription_errors'][] = "Error while changing package for user:" . $usersubs[0]['mpz_username'].", No mpz plan for ".$product['name'];
                header("Location: /admin/editUser?id=$userId");
                exit;
            }
            try {
                $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
                $mpzAccount = $mPZMail->getAccount($usersubs[0]['mpz_account_id'], $config['mpz_main_user_api_key']);
                $mpzAccount['Account']['AccountBillingId'] = $product["mpz_plan_id"];
                $mpzAccountUpdated = $mPZMail->updateAccount($usersubs[0]['mpz_account_id'], $mpzAccount['Account'], $config['mpz_main_user_api_key']);
            }
            catch(\Exception $exception)
            {
                logError("Error while updating  account plan in MPZ, mpzuser :" . $usersubs[0]['mpz_account_id'], __FILE__, __LINE__, $exception);
                $_SESSION['update_user_subscription_errors'][] = "Error while updating  account plan in MPZ, mpzuser :" . $usersubs[0]['mpz_account_id'].", needs manual action to update it.";
            }
        }
        /**
         * Redirect back
         */
        header("Location: /admin/editUser?id=$userId");
        exit;
    }

