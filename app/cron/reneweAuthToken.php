<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 32;
use app\config\Database;
use app\integrations\MPZMail;

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../integrations/MPZMail.php';

/* 
Cron to renewe expired auth token, 130 user per hour (20 users we use for user auth using app)
*/

$pdo = new Database();
$pdo->getConnection();
$config = getConfigs();
$mPZMail = new MPZMail($config['mpz_api_url']);
$order = ['ASC', 'DESC'];
$sql = "SELECT email, id, mpz_username, mpz_pw, mpz_api_key, mpz_account_id, mpz_auth_token, mpz_auth_token_expire_at FROM users 
        WHERE mpz_username != '' AND mpz_username IS NOT NULL AND (mpz_auth_token_expire_at IS NULL OR mpz_auth_token_expire_at < '".date('Y-m-d H:i:s')."') ORDER BY id ".$order[array_rand($order)]." LIMIT 130";
$users = $pdo->query($sql, [], 2);

if(!empty($users)) {
    $c = 0; $max_batch_size = 100;
    foreach ($users as $user) {
        $c++;
        if($c > $max_batch_size){
            logError("Renew auth reached max batch size per hour. Stopping", __FILE__, __LINE__);
            exit;
        }
        
        $password = crypt_data($user['mpz_pw'], 'decrypt');
        try{
            $ssoTokenRequest = $mPZMail->getSsoToken($user['mpz_username'], $password, $config['mpz_app_url']);
        }
        catch (\Exception $exception) {
            $mess = "ERROR: In getting user auth token from mpz ".$user['mpz_username'].", Error : ".$exception->getMessage()."\n";
            logError($mess, __FILE__, __LINE__);
            continue;
        }

        $ssoToken = $ssoTokenRequest['token'];
        if(!empty($ssoToken)) {
            $sql = "UPDATE users SET mpz_auth_token = :mpz_auth_token, mpz_auth_token_expire_at =:expire_at WHERE id = :userid ";
            $params = array(
                ':mpz_auth_token' => $ssoToken,
                ':userid' => $user['id'],
                ':expire_at' => date('Y-m-d H:i:s', strtotime('+9 days'))
            );
            $pdo->query($sql, $params);
        }
        sleep(2);
    }
}
