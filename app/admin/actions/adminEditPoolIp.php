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

    unset($_SESSION['update_poolip_errors']);

    /**
     *  If post is not empty process the user creation
     */
    if (!empty($post)) {

        $poolipId = isset($post['id']) && !empty($post['id']) ? $post['id'] : null;

        /**
         * If pool ip id is missing from post data redirect to edit page
         */
        if (is_null($poolipId)){
            header("Location: /admin/ip-stats");
            exit;
        }

        /**
         * Set default values to those fileds which are empty
         */
        $post['is_sandbox_ip'] = empty($post['is_sandbox_ip']) ? 0 : 1;
        $post['status'] = empty($post['status']) ? 0 : 1;

        /**
         * Get the pool ip
         */
        $poolipSql = "SELECT * FROM pool_ips WHERE id=:id";
        $poolIp = $pdo->query($poolipSql, [":id" => $poolipId], 1);

        $validFormData = true;

        if (!empty($post['ip']) && !filter_var($post['ip'], FILTER_VALIDATE_IP)) {
            $_SESSION['update_poolip_errors'][] = "Fill out a valid ip address!";
            $validFormData = false;
        }
        if (empty($post['domain'])) {
            $_SESSION['update_poolip_errors'][] = "Fill out a valid domain!";
            $validFormData = false;
        }
        if (!empty($post['level']) && !filter_var($post['level'], FILTER_VALIDATE_INT) || in_array($post['level'], [1,2,3,4,5,6,7]) == false) {
            $_SESSION['update_poolip_errors'][] = "Fill out a valid level value!";
            $validFormData = false;
        }

        /**
         * if sandbox is being updated
         */
        if ($poolIp['is_sandbox_ip'] != $post['is_sandbox_ip']){
            /**
             * Check if there are more sandbox ips
             */
            $sql = "SELECT id FROM pool_ips WHERE `is_sandbox_ip`=1 AND status=1";
            $sandboxPoolips = $pdo->query($sql , [], 2);

            if (count($sandboxPoolips) <= 1){
                $_SESSION['update_poolip_errors'][] = "There are no more active sandbox ips!";
                $validFormData = false;
            }
        }

        /**
         * If form data is not valid , redirect back to edit page
         */
        if ($validFormData == false){
            header("Location: /admin/ip-management?id=$poolipId");
            exit;
        }

        /**
         * Loop over the post data to see which params have values so they will be updated in our db
         */
        $tableFillableFields = [
            'ip',
            'domain',
            'is_sandbox_ip',
            'status',
            'level'
        ];

        $updateSqlKeyValuePairs = "";
        $params = [
            'id' => $poolipId
        ];

        foreach ($post as $key => $value){
            /**
             * Check if $key is set to fillable table field name
             */
            if (!in_array($key, $tableFillableFields)) continue;

            /**
             * exclude id from update key => pair values as id is for where clause
             */
            if ($key != 'id'){
                $updateSqlKeyValuePairs .= "$key=:$key,";
            }

            $params[":$key"] = strip_tags(trim($value));
        }

        /**
         * remove the last , from sting
         */
        $updateSqlKeyValuePairs = rtrim($updateSqlKeyValuePairs, ",");

        /**
         * Update the pool ip in our db
         */
        $updatePoolipSql = "UPDATE pool_ips SET {$updateSqlKeyValuePairs} WHERE id=:id";
        $pdo->query($updatePoolipSql, $params);

        /**
         * Redirect back
         */
        header("Location: /admin/ip-stats");
        exit;
    }



