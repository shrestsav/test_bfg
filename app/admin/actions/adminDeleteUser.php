<?php
    set_time_limit(0);
    ini_set('max_execution_time', '0');

    require_once "../middlewares/adminSessionTimeout.php";
    require_once "../middlewares/adminAuthenticated.php";
    require_once "../../includes/helpers.php";
    require_once "../../includes/Database.php";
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

    $get = $_GET;
    unset($_GET);

    /**
     *  If post is not empty process the user creation
     */
    if (!empty($get)) {
        $response['success'] = false;

        /**
         * Check if all required input values are present in post
         */
        if (!isset($get['id'])) {
            $response['errors'][] = "Missing ID in request";
            echo json_encode($response);
            exit;
        }

        /**
         * Strip HTML and PHP tags from a string
         */
        $userId = strip_tags(trim($get['id']));

        $selectUserSql = "SELECT email,password,mpz_account_id  FROM users WHERE id=:userId";
        $params = [":userId" => $userId];
        $user = $pdo->query($selectUserSql, $params, 1);

        if (is_null($user)){
            $response['errors'][] = "User with given ID was not found";
            echo json_encode($response);
            exit;
        }

        try {
            /**
             * Delete the user in our db
             */
            $deleteUserSql = "DELETE FROM users WHERE id=:userId";
            $pdo->query($deleteUserSql, $params);
        }
        catch (\Exception $exception){
            logError("Error while deleting user in Mailvio via Admin. Values from MPZ account: {$user['email']}", __FILE__, __LINE__, $exception);
            $response['errors'][] = "Error while deleting user in Mailvio";
            echo json_encode($response);
            exit;
        }

        if (!empty($user['mpz_account_id'])){
            $mPZMailMain = new MPZMail($config['mpz_api_url']);
            try {
                /**
                 * Delete  account in MPZ
                 */
                $response = $mPZMailMain->deleteAccount($user['mpz_account_id'], $config['mpz_main_user_api_key']);
            }
            catch (\Exception $exception){
                logError("Error while deleting user in MPZ via Admin. Values from MPZ account: {$user['email']}", __FILE__, __LINE__, $exception);
                $response['errors'][] = "User is deleted in our Mailvio App but we got an error while deleting user in MPZ. Login to MPZ admin account and make sure this user is deleted there too (Do this RIGHT NOW - do NOT forget this)! User email: {$user['email']}";
                echo json_encode($response);
                exit;
            }
        }

        $response['success'] = true;
        echo json_encode($response);
        exit;
    }
