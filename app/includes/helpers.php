<?php

if (!function_exists('config')) {

    require_once __DIR__ .'/config.php';

    /**
     * Method to return main app configs
     *
     * @param $key
     * @return array
     */
    function config($key = null)
    {
        $configs = getConfigs();

        if (is_null($key)){
            return $configs;
        }

        return isset($configs[$key]) ? $configs[$key] : null;
    }
}


if (!function_exists('logError')) {
    /**
    *    Method to log any errors in the application
    *
    *    @param string $error - error message human readable that describes what happened
    *    @param string $file - __FILE__ value for debuggin
    *    @param int $line - __LINE__ line number value
    *    @param object $exception Optional object if relevant to display tech error message
    *    @return true
    */
    function logError($error, $file, $line, $exception = false){
        $ed = false;
        if($exception !== false && is_object($exception)){
           $ed = " Exception data: " .$exception->getMessage();
        }
        fwrite(fopen('php://stderr', 'w') , "CRITICAL|{$file}|{$line}|".$error.$ed);
        return true;
    }
}

if (!function_exists('debugLog')){
    /**
     * Function to write debug logs
     *
     * @param $message
     * @param $file
     * @param $line
     */
    function debugLog($message, $file, $line){
        fwrite(fopen('php://stdout', 'w') , "LOW|{$file}|{$line}|{$message}\r\n");
    }
}

if (!function_exists('errorLog')){
    /**
     * Function to write error logs
     *
     * @param $message
     * @param $priority
     * @param $file
     * @param $line
     */
    function errorLog($message, $priority, $file, $line){
        fwrite(fopen('php://stderr', 'w') , "{$priority}|{$file}|{$line}|{$message}\r\n");
    }
}

if (!function_exists('response')) {
    /**
     * Method to return response with data and code
     *
     * @param $data
     * @param int $code
     * @param array $headers
     * @return string
     */
    function response($data, $code = 200, $headers = [])
    {
        // clear the old headers
        header_remove();

        // set the actual code
        http_response_code($code);

        $status = [
            200 => '200 OK',
            400 => '400 Bad Request',
            500 => '500 Internal Server Error'
        ];

        // set default headers
        header("Status: {$status[$code]}");
        header("Content-Type: application/json");

        // set custom headers
        foreach ($headers as $key => $value) {
            header("{$key}: {$value}");
        }

        echo json_encode([
            'data' => $data,
            'code' => $code
        ]);

        exit;
    }
}

if (!function_exists('apiResponse')) {
    /**
     * Method to return API response data with status code
     *
     * @param int $code
     * @param string $message
     * @param array $data
     * @return void
     */
    function apiResponse($code = 200, $message, $data = [])
    {
        // Clear the old headers
        header_remove();
        // Set the actual code
        http_response_code($code);
        // Set response header
        header("Content-Type: application/json");

        $successStatusCodes = [200, 201, 202, 203, 204];
        $errorStatusCodes = [400, 401, 402, 403, 404, 500, 501];

        $success = false;

        if (in_array($code, $successStatusCodes)) {
            $success = true;
        }
        elseif (in_array($code, $errorStatusCodes)) {
            $success = false;
        }
        
        echo json_encode([
            "success" => $success,
            "message" => $message,
            "data" => $data,
        ]);

        exit;
    }
}

if (!function_exists('redirect_to_error_page')) {
    /**
     * Method to redirect to the url
     *
     * @param $code
     * @param $message
     * @return string
     */
    function redirect_to_error_page($code, $message)
    {
        $appUrl = "https://app.".config('app_domain')."/";

        $encodedMessage = urlencode($message);

        // redirect to given url
        header("Location: {$appUrl}{$code}?error={$encodedMessage}");
        exit();
    }
}

if (!function_exists('crypt_data')) {

    /**
     * Function to encrypt/decrypt data
     *
     *
     * @param $data
     * @param string $action
     *
     * @return bool|string
     */
    function crypt_data($data , $action = 'encrypt') {
        $output = false;

        $encrypt_method = "AES-256-CBC";
        $secret_key = 'mailvio823Hrej232';
        $secret_iv = 'mailvio0329321';

        // iv - encrypt method AES-256-CBC expects 16 bytes - else you will get a warning
        $iv = substr(hash('sha256', $secret_iv), 0, 16);

        if( $action == 'encrypt' ) {
            $output = base64_encode(openssl_encrypt($data, $encrypt_method, $secret_key, 0, $iv)); //returns data base64 encoded by default
        }
        elseif( $action == 'decrypt' ){
            $output = openssl_decrypt(base64_decode($data), $encrypt_method, $secret_key, 0, $iv);
        }

        return $output;
    }
}

if (!function_exists('generate_random_string')){
    /**
     * Function to generate a random string
     *
     * @param int $length
     * @return bool|string
     */
    function generate_random_string($length = 10) {
        return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
    }
}

if (!function_exists('put_values_into_string')){
    /**
     * Replaces $data array keys with values into string
     *
     * @param $data
     * @param $content
     *
     * @return mixed
     */
    function put_values_into_string($data, $content){
        foreach ($data as $key => $value){
            $content = str_replace($key, $value, $content);
        }
        return $content;
    }
}

if(!function_exists('email_to_support')){
    /**
    * Send an email to support in case stuff goes wrong and manual action is needed.
    * IMPORTANT: the message will be wrapped in valid HTML tags in this function so only send the BODY in HTML format!
    *
    *@param $subject string subject of the email
    *@param $message string HTML message of the email
    *@param $config old not used anymore.. let it be here for backwards compability
    *@return boolean true if send, false if not
    */
    function email_to_support($subject, $message, $config = false){
        require_once '../integrations/Sendgrid.php';
        $message = "<html><head></head><body>".$message."</body></html>";

        try {
            // send email
            $sendgrid = new \app\integrations\Sendgrid();
            $sendgrid->send($subject, "mailvio@kvsocial.com", $message, $message);
            return true;
        }
        catch (\Exception $exception){
            logError("Error while sending email to support", __FILE__, __LINE__, $exception);
            return false;
        }
    }
}

if(!function_exists('email_to_support_2')){
    /**
    * Send an email to support in case stuff goes wrong and manual action is needed. i.e support@mailvio.com
    * IMPORTANT: the message will be wrapped in valid HTML tags in this function so only send the BODY in HTML format!
    *
    *@param $subject string subject of the email
    *@param $message string HTML message of the email
    *@param $config old not used anymore.. let it be here for backwards compability
    *@return boolean true if send, false if not
    */
    function email_to_support_2($subject, $message, $config = false){
        require_once '../integrations/Sendgrid.php';
        $message = "<html><head></head><body>".$message."</body></html>";

        try {
            // send email
            $sendgrid = new \app\integrations\Sendgrid();
            $sendgrid->send($subject, "support@mailvio.com", $message, $message);
            return true;
        }
        catch (\Exception $exception){
            logError("Error while sending email to support", __FILE__, __LINE__, $exception);
            return false;
        }
    }
}

if(!function_exists('email_to_techsupport')){
    /**
    * Send an email to support in case stuff goes wrong and manual action is needed.
    * IMPORTANT: the message will be wrapped in valid HTML tags in this function so only send the BODY in HTML format!
    *
    *@param $subject string subject of the email
    *@param $message string HTML message of the email
    *@param $config array old - left here for backwards comp
    *@return boolean true if send, false if not
    */
    function email_to_techsupport($subject, $message, $config = false){
        require_once '../integrations/Sendgrid.php';
        $message = "<html><head></head><body>".$message."</body></html>";

        $sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $sendgrid->send($subject, "steven@kvsocial.com", $message, $message);
            return true;
        }
        catch (\Exception $exception){
            logError("Error while sending email to support", __FILE__, __LINE__, $exception);
            return false;
        }
    }
}

if(!function_exists('email_to_neil')){
    /**
     * Send an email to support in case stuff goes wrong and manual action is needed.
     * IMPORTANT: the message will be wrapped in valid HTML tags in this function so only send the BODY in HTML format!
     *
     *@param $subject string subject of the email
     *@param $message string HTML message of the email
     *@param $config array old left for backwards comp
     *@return boolean true if send, false if not
     */
    function email_to_neil($subject, $message, $config = false){
        require_once '../integrations/Sendgrid.php';
        $message = "<html><head></head><body>".$message."</body></html>";

        $sendgrid = new \app\integrations\Sendgrid();
        try {
            // send email
            $sendgrid->send($subject, "support@kyvio.com", $message, $message);
            return true;
        }
        catch (\Exception $exception){
            logError("Error while sending email to support", __FILE__, __LINE__, $exception);
            return false;
        }
    }
}

if(!function_exists('get_pool_ip_based_on_sender_score')){

    require_once __DIR__ .'/Database.php';

    /**
     * Function to get the pool ip based on the user's sender score value
     *
     * @param $senderScore
     *
     * @return string
     */
    function get_pool_ip_based_on_sender_score($senderScore){
        $pdo = new \app\config\Database();
        $pdo->getConnection();

        $poolIpsSql = "SELECT * FROM pool_ips WHERE status = 1 AND is_sandbox_ip = 0";
        $poolIps = $pdo->query($poolIpsSql, [], 2);

        $poolIpsWithLevelAsKey = [];
        $poolIpsLevels = [];

        foreach ($poolIps as $poolIp){
            $poolIpsLevels[] = $poolIp['level'];
            $poolIpsWithLevelAsKey[$poolIp['level']][] =  $poolIp['ip'];
        }

        $ip = false;

        switch (count($poolIpsWithLevelAsKey)){
            case 4:
                if ($senderScore >= 0 && $senderScore <= 40){
                    $level = $poolIpsLevels[0];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 40 && $senderScore <= 60){
                    $level = $poolIpsLevels[1];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 60 && $senderScore <= 80){
                    $level = $poolIpsLevels[2];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 80){
                    $level = $poolIpsLevels[3];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                break;
            case 5:
                if ($senderScore >= 0 && $senderScore <= 40){
                    $level = $poolIpsLevels[0];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 40 && $senderScore <= 60){
                    $level = $poolIpsLevels[1];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 60 && $senderScore <= 80){
                    $level = $poolIpsLevels[2];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 80 && $senderScore <= 90){
                    $level = $poolIpsLevels[3];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 90){
                    $level = $poolIpsLevels[4];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                break;
            case 6:
                if ($senderScore >= 0 && $senderScore <= 40){
                    $level = $poolIpsLevels[0];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 40 && $senderScore <= 60){
                    $level = $poolIpsLevels[1];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 60 && $senderScore <= 70){
                    $level = $poolIpsLevels[2];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 70 && $senderScore <= 80){
                    $level = $poolIpsLevels[3];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 80 && $senderScore <= 90){
                    $level = $poolIpsLevels[4];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 90){
                    $level = $poolIpsLevels[5];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                break;
            case 7:
                if ($senderScore >= 0 && $senderScore <= 40){
                    $level = $poolIpsLevels[0];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 40 && $senderScore <= 50){
                    $level = $poolIpsLevels[1];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 50 && $senderScore <= 60){
                    $level = $poolIpsLevels[2];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 60 && $senderScore <= 70){
                    $level = $poolIpsLevels[3];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 70 && $senderScore <= 80){
                    $level = $poolIpsLevels[4];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 80 && $senderScore <= 90){
                    $level = $poolIpsLevels[5];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                elseif ($senderScore > 90){
                    $level = $poolIpsLevels[6];
                    $ip = isset($poolIpsWithLevelAsKey[$level])
                        ? $poolIpsWithLevelAsKey[$level][array_rand($poolIpsWithLevelAsKey[$level])]
                        : false;
                }
                break;
        }

        return $ip;
    }
}

if(!function_exists('get_pool_ips')){

    require_once __DIR__ .'/Database.php';

    /**
     * Function to get the pool ips
     *
     * @return array
     */
    function get_pool_ips($productId = false){

        $pdo = new \app\config\Database();
        $pdo->getConnection();

        $poolIpsSql = "SELECT * FROM pool_ips";
        $poolIpsData = $pdo->query($poolIpsSql, [], 2);
        $result = [];

        foreach ($poolIpsData as $ipsData){
            if ($ipsData['status'] == 1 && $ipsData['is_sandbox_ip'] == 0){
                $result["active_pool_ips"][] = $ipsData['ip'];
            }
            if ($ipsData['status'] == 1 && $ipsData['is_sandbox_ip'] > 0){
                switch($productId){
                    case 21: //if productId == 21 ('Mailvio 25k Warmed Up IP + Training') then only put is_sandbox_ip == 3 in the sandbox pool
                    case 23: //if productId == 23 ('Mailvio 25k Warmed Up IP + Training Monthly') then only put is_sandbox_ip == 3 in the sandbox pool
                        if($ipsData['is_sandbox_ip'] == 3){
                            $result["sandbox_good_pool_ips"][] = $ipsData['ip'];
                        }
                        elseif($ipsData['is_sandbox_ip'] == 1){ //bad user's sandbox ip
                            $result["sandbox_bad_pool_ips"][] = $ipsData['ip'];
                        }
                        break;

                    default: //default to just normal sandbox ip assignment
                        if($ipsData['is_sandbox_ip'] == 2){ //good sandbox ips
                            $result["sandbox_good_pool_ips"][] = $ipsData['ip'];
                        }
                        elseif($ipsData['is_sandbox_ip'] == 1){ //bad user's sandbox ip
                            $result["sandbox_bad_pool_ips"][] = $ipsData['ip'];
                        }
                }
            }

            $result["pool_ips"][] = $ipsData['ip'];
            $result["pool_ips_ids"][$ipsData['ip']] = $ipsData['id'];
            $result["pool_ip_domains"][$ipsData['ip']] = $ipsData['domain'];
        }

        return $result;
    }
}
if (!function_exists('get_expire_date')) {

    /**
     * Function to get epire date
     *
     *
     * @param Int $subsscriptionId
     * @param array $ipnData
     *
     * @return string
     */
    function get_expire_date($period, $ipnData = []) {
        if(is_array($ipnData) && !empty($ipnData['next_billing_date'])){
            $expireDate = date('Y-m-d', $ipnData['next_billing_date']);
        }
        if( !empty($expireDate) && $expireDate > date('Y-m-d') ){
            return $expireDate;
        }
        $daysToExpire = 0;
        switch ($period) {
            case "month":
                $daysToExpire = 31;
                break;
            case "quarter":
                $daysToExpire = 3*31;
                break;
            case "year":
                $daysToExpire = 365;
                break;
            case "bi-year":
                $daysToExpire = 2*365;
                break;
        }
        if($daysToExpire > 0){
            return date('Y-m-d', strtotime("+".$daysToExpire." day"));
        }
        // For onetime product
        return NULL;
    }
}
if (!function_exists('get_user_type')) {

    /**
     * Function to get user type (ME or MP)
     *
     *
     * @param Int $userId
     *
     * @return string ['MP', 'ME']
     */
    function get_user_type($userId) {
        $configs = getConfigs();
        $pdo = new \app\config\Database();
        $pdo->getConnection();
        $mpProductIds = explode(',', $configs['mp_product_ids']);
        /**
         * Get user subscriptions with MP products
         */
        $getUserSubscriptionsSql = "SELECT p.name, p.id as prodid
                                FROM subscriptions as s
                                LEFT JOIN products as p ON s.product_id = p.id
                                WHERE user_id=:userId AND s.status = '1' AND p.id IN ('".implode("','", $mpProductIds)."')";
        $userSubscriptions = $pdo->query($getUserSubscriptionsSql, [':userId' => $userId], 2);
        unset($pdo);
        if(!empty($userSubscriptions)){
            return 'MP';
        }
        return 'ME';
    }
}
if (!function_exists('get_mailserver_pool_id_based_on_sender_score_mpz')) {

    /**
     * get mailserver pool id based on sender score of the user
     *
     *
     * @param Int $userId
     * @param Int $score
     *
     * @return Int
     */
    function get_mailserver_pool_id_based_on_sender_score_mpz($userId, $score) {
        $configs = getConfigs();
        $pdo = new \app\config\Database();
        $pdo->getConnection();
        $userType = get_user_type($userId);
        $sql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
        if ($userType == 'ME') {
            switch ($score) {
                // Mailserver pool for ME score (80-100) with type = 2
                case $score >= 80 :
                    $type = 2;
                    break;
                // Mailserver pool for ME score (70-80) with type = 3
                case $score < 80 && $score >= 70:
                    $type = 3;
                    break;
            }
        }
        elseif ($userType == 'MP') {
            switch ($score) {
                // Mailserver pool for MP score (90-100) with type = 6
                case $score >= 90 :
                    $type = 6;
                    break;
                // Mailserver pool for MP score (80-90) with type = 7
                case $score < 90 && $score >= 80:
                    $type = 7;
                    break;
                // Mailserver pool for MP score (70-80) with type = 8
                case $score < 80 && $score >= 70:
                    $type = 8;
                    break;
            }
        }
        if(!empty($type)) {
            $pool = $pdo->query($sql, [':type' => $type], 1);
            if(!empty($pool)) {
                return $pool['pool_id'];
            }
        }
        unset($pdo);
        return false;
    }
}
if (!function_exists('get_mpz_pool_mapping')) {

    /**
     * Function to get mpz mail server pool mapping array
     *
     *
     * @return array
     */
    function get_mpz_pool_mapping() {
        $pdo = new \app\config\Database();
        $pdo->getConnection();
        $poolIdMapping = [];
        $poolSql = "SELECT * FROM mpz_mail_server_pools";
        $poolsData = $pdo->query($poolSql, [], 2);
        foreach ($poolsData as  $poolData) {
            $poolIdMapping[$poolData['pool_id']] = [ 'our_db_mpz_pool_id' => $poolData['id'], 'pool_type' => $poolData['type'] ];
        }
        unset($pdo);
        return $poolIdMapping;
    }
}
if (!function_exists('get_type_of_mailserver_in_words')) {

    /**
     * Function will return the type of mailserver in words for MPZ, If db stored type is passed
     *
     * @param Int $type
     *
     * @return string
     */
    function get_type_of_mailserver_in_words($type) {
        $inWords = 'Unknown';
        switch ($type) {
            case 0:
                $inWords = 'Disabled';
                break;
            case 1:
                $inWords = 'ME Sandbox';
                break;
            case 2:
                $inWords = 'ME Good Pool';
                break;
            case 3:
                $inWords = 'ME Bad Pool';
                break;
            case 4:
                $inWords = 'MP good sandbox';
                break;
            case 5:
                $inWords = 'MP bad sandbox';
                break;
            case 6:
                $inWords = 'MP 90+';
                break;
            case 7:
                $inWords = 'MP 80 - 90';
                break;
            case 8:
                $inWords = 'MP 70 - 80';
                break;
        }
        return $inWords;
    }
}
if (!function_exists('get_mpz_auth_token')) {

    /**
     * Function to get mpz user auth token, If token expired we create new token and save that db
     *
     * @param Array $user should have keys ['mpz_auth_token', 'mpz_auth_token_expire_at', 'mpz_pw', 'mpz_username', 'id']
     * @param app\integrations\MPZMail $mPZMail
     *
     * @return string
     */
    function get_mpz_auth_token($user, $mPZMail) {
        $pdo = new \app\config\Database();
        $pdo->getConnection();

        $now = date('Y-m-d H:i:s');
        $configs = getConfigs();

        // Use mpz_auth_token from database if exists and not expired
        // if(!empty($user['mpz_auth_token']) && $user['mpz_auth_token_expire_at'] > $now){
        //    return $user['mpz_auth_token'];  
        // }
        
        //Get SSO token for user
        $password = crypt_data($user['mpz_pw'], 'decrypt');
        try {
            $ssoTokenRequest = $mPZMail->getSsoTokenWithErrorResponse($user['mpz_username'], $password, $configs['mpz_app_url']);

            // If the response doesnot contain token, Update the mpz_credentials_valid flag to false
            if (!isset($ssoTokenRequest['apiresponse']['token']) && isset($ssoTokenRequest['apiresponse']['error'])) {
                $sql = "UPDATE users SET mpz_credentials_valid = false WHERE id = :userid";
                $params = array(
                    ':userid' => $user['id']
                );
                $pdo->query($sql, $params);
                unset($pdo);
                throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($ssoTokenRequest) . "\n");
            }
        }
        catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
        
        $ssoToken = $ssoTokenRequest['apiresponse']['token'];
        
        $sql = "UPDATE users SET mpz_auth_token = :mpz_auth_token , mpz_auth_token_expire_at =:expire_at WHERE id = :userid ";
        $params = array(
            ':mpz_auth_token' => $ssoToken,
            ':userid' => $user['id'],
            ':expire_at' => date('Y-m-d H:i:s', strtotime('+9 days'))
        );
        $pdo->query($sql, $params);
        unset($pdo);
        return $ssoToken;
    }
}