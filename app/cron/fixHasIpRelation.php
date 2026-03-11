<?php
namespace app\cron;

    set_time_limit(0);
    ini_set('max_execution_time', '0');

    use app\config\Database;
    use app\integrations\Sendinblue;

    require_once '../includes/Database.php';
    require_once '../includes/helpers.php';
    require_once '../integrations/Sendinblue.php';

    /* cron
        - loops over the users
        - makes request to SIB to get account info
        - take associated ip for the accounts
        - create has_ip relation

        To run the cron manually use - cd app/cron && php fixHasIpRelation.php command
    */

    $pdo = new Database();
    $pdo->getConnection();

    /**
     * get app configs
     */
    $config = getConfigs();

    /**
     * get Mailvio pool ips
     */
    $poolIpsWithDomains = get_pool_ips();
    $poolIpIds = $poolIpsWithDomains['pool_ips_ids'];

    /**
     * Create Sendinblue class instance for parent account
     */
    $sendinblue = new Sendinblue($config["sendinblue"]);

    /**
     * Get all users from db with has_ip relations
     */
    $sql = "SELECT u.*, hip.pool_ip_id FROM users AS u LEFT JOIN has_ip as hip ON u.id = hip.user_id";
    $users = $pdo->query($sql, [], 2);

    /**
     * Prepare $sql variable with initial sql code to insert data to has_ip table
     */
    $sql = "INSERT INTO has_ip (user_id,pool_ip_id) VALUES ";
    $sqlInsertCount = 0;

    foreach($users as $user){
        /**
         * if user does not have auth key or already has has_ip relation then skip the user
         */
        if ($user['auth_key'] == null || $user['pool_ip_id'] != null) continue;

        echo "Handling for user with email : {$user['email']}... \n\r";
        echo "-------------------------------- \n\r";

        sleep(1);

        $sendinblueChildAccountIps = [];

        try{
            echo "Fetching the SIB account data for user with email : {$user['email']}... \n\r";
            echo "-------------------------------- \n\r";

            $sendinblueChildAccount = $sendinblue->getChildAccountData($user['auth_key']);
            $sendinblueChildAccountIps = $sendinblueChildAccount['ips'];
        } catch (\Exception $ex){
            echo "Error while fetching SIB child account data : {$ex->getMessage()} \n\r";
            echo "-------------------------------- \n\r";
        }

        /**
         * if account does not have any ip associates skip the user.
         */
        if (count($sendinblueChildAccountIps) == 0){
            echo "SIB child account does not have any ip assigned.Account email : {$user['email']} \n\r";
            echo "-------------------------------- \n\r";
            continue;
        }

        $sendinblueChildAccountIp = $sendinblueChildAccountIps[0];

        echo "Associated ip : {$sendinblueChildAccountIp} for user with email : {$user['email']}... \n\r";
        echo "-------------------------------- \n\r";

        /**
         * Get the pool ip id in our db
         */
        $poolIpId = $poolIpIds[$sendinblueChildAccountIp] ?? null;

        if ($poolIpId == null){
            echo "SIB child account ip does not belong to Mailvio pool ip list (it's a private ip).Account email : {$user['email']}, ip: {$sendinblueChildAccountIp} \n\r";
            echo "-------------------------------- \n\r";
            continue;
        }

        echo "Associated ip : {$sendinblueChildAccountIp} id in our db : {$poolIpId} for user with email : {$user['email']}... \n\r";
        echo "-------------------------------- \n\r";
        /**
         * Modify the $sql variable with the (user_id,pool_ip_db) values
         */
        $sql .= "('{$user['id']}', '{$poolIpId}'),";
        $sqlInsertCount ++;
    }

    /**
     * if there is at least 1 entry to create in has_ip table
     */
    if ($sqlInsertCount > 0){
        /**
         * remove the last , from sting
         */
        $sql = rtrim($sql, ",");

        try{
            $pdo->query($sql, []);

            echo "Successfully created : {$sqlInsertCount} has_ip relations!\n\r";
            echo "-------------------------------- \n\r";
        } catch (\Exception $e){
            echo "Error while inserting has_ip relations: {$e->getMessage()} \n\r";
            echo "-------------------------------- \n\r";
        }
    } else {
        echo "No data to insert to has_ip table\n\r";
        echo "-------------------------------- \n\r";
    }

