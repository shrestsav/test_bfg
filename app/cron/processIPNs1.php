<?php
namespace app\cron;

error_reporting(E_ALL & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', '0');
$memoryLimit = 128;

require_once '../includes/Database.php';
require_once '../includes/helpers.php';
require_once '../integrations/Sendgrid.php';
require_once '../integrations/MPZMail.php';
require_once '../ipn/BaseIPNHandler.php';
require_once '../vendor/autoload.php';

use app\config\Database;
use app\ipn\BaseIPNHandler;
use Pheanstalk\Pheanstalk;

/**
*    This is a cron that processes a queue with all IPN posts and does all the MPZ API calls
*    When the cron runs it processes 1 purchase only (which can easily take up to few minutes) - to increase ability to process multiple sales we run multiple crons at different times
*
*    To run the cron manually use - cd app/cron && php processIPNs.php
*    Setup in crontab so that the job is to be executed every 2 minutes
*    *2 * * * * cd app/cron && php processIPNs1.php >/dev/null 2>&1
**/

// start setting Beanstalk
$tubename = "mailvioIPN";
try{
    $pheanstalk = Pheanstalk::create(config('beanstalkd_host'), config('beanstalkd_port'));
    $pheanstalk->watchOnly($tubename)->ignore('default');
}
catch(\Exception $exception){
    debugLog("Failed to initiate queue worker; could not connect to beanstalkd. Error: ".$exception->getMessage(), __FILE__, __LINE__);
    exit;
}

$waitingcount = 0;
$runner = true;
while ($runner) {
    gc_collect_cycles();

    //we do this to check the connection (in case this doesn't work we might need to use listTubes or something like that)
    $memusage = round(memory_get_usage(true) / 1024 / 1024,2);
    //$peakusage = round(memory_get_peak_usage() / 1024 / 1024, 2);
    //errorLog('Current memory usage: '.$memusage.' and PID: '.getmypid(), 'HIGH', __FILE__, __LINE__);
    //errorLog('Peak memory usage: '.$peakusage, 'HIGH', __FILE__, __LINE__);

    if($memusage >= $memoryLimit){
        errorLog('we ran out of memory, exiting', 'HIGH', __FILE__, __LINE__);
        unset($pheanstalk);
        if($pdo) unset($pdo);
        $runner = false;
        die();
    }

    try{
        $pheanstalk->watchOnly($tubename)->ignore('default');
    }
    catch(\Exception $exception){
        //debugLog("Pheanstalk threw an error on watchOnly. Error: ".$exception->getMessage(), __FILE__, __LINE__);
        unset($pheanstalk);
        if($pdo) unset($pdo);
        sleep(5);

        try{
            $pheanstalk = Pheanstalk::create(config('beanstalkd_host'), config('beanstalkd_port'));
            $pheanstalk->watchOnly($tubename)->ignore('default');
        }
        catch(\Exception $exception){
            errorLog("Pheanstalk threw an error on reserve(). Error: ".$exception->getMessage(), 'CRITICAL', __FILE__, __LINE__);
            $runner = false;
            die();
        }
    }

    try{
        $job = $pheanstalk->reserveWithTimeout(5);
    }
    catch (\Exception $exception) {
        errorLog("Pheanstalk threw an error on reserve(). Error: ".$exception->getMessage(), 'CRITICAL', __FILE__, __LINE__);
        unset($pheanstalk);
        if($pdo) unset($pdo);
        $runner = false;
        die();
    }

    if(!$job){
        //nothing to do
        $waitingcount++;
        //errorLog('No job waiting count: '.$waitingcount, 'HIGH', __FILE__, __LINE__);
        if($waitingcount > 5){ //12 waits here would be 60 seconds if no jobs are executed
            //errorLog('exitting!', 'HIGH', __FILE__, __LINE__);
            unset($pheanstalk);
            if($pdo) unset($pdo);
            $runner = false;
            exit; //can wait for next cron run
        }
        sleep(5);
        continue; //move on to next iteration
    }
    //errorLog('After job', 'HIGH', __FILE__, __LINE__);

    // get job data and json decode it
    $jobData = json_decode($job->getData(), true);

    // validate job data
    if (!is_array($jobData) || empty($jobData) ){
        $pheanstalk->bury($job);
        errorLog('The IPN job contains bad data! Data: '.json_encode($jobData), 'HIGH', __FILE__, __LINE__);
        unset($pheanstalk);
        if($pdo) unset($pdo);
        $runner = false;
        exit; //we processed 1 job so exitting
    }
    $pheanstalk->delete($job);

    //because of possible delay due queue we need to check again if transaction doesn't already exists via another queued job
    $hash = sha1(json_encode($jobData['data']));

    $pdo = new Database();
    $pdo->getConnection();

    $sql = "SELECT id FROM transactions WHERE trans_hash = :hash";
    $params = array(":hash" => $hash);
    $checkIfTransactionExists = $pdo->query($sql, $params, 1);

    if(is_array($checkIfTransactionExists) && is_numeric($checkIfTransactionExists['id']) ){
        //means already processed so send response this one is already done.
        unset($pheanstalk);
        if($pdo) unset($pdo);
        $runner = false;
        exit;
    }

    switch(strtolower($jobData['platform'])){
        case 'pks':
            // base IPN handler class
            $baseIpnHandler = new BaseIPNHandler($pdo);
            $response = handlePKS($jobData['data'], config('pks_secret'), $pdo, $baseIpnHandler);
            if($response == "next") continue 2;
            break;
        default:
            errorLog('Unknown payment platform data set! IPN NOT processed: '.json_encode($jobData), 'HIGH', __FILE__, __LINE__);
    }

    unset($pheanstalk);
    if($pdo) unset($pdo);
    $runner = false;
    exit; //remember we're only executing 1 job here - its a cron
}
function handlePKS($ipnData, $pksSecret, $pdo, $baseIpnHandler){
    // init configs
    $config = getConfigs();

    $transType = $ipnData["event"];
    $transAmount = $ipnData["amount"];
    $customerEmail = strtolower($ipnData["buyer_email"]);
    $customerFirstName = $ipnData["buyer_first_name"];
    $customerLastName = $ipnData["buyer_last_name"];
    $transId = $ipnData["transaction_id"];
    $productId = $ipnData["product_id"];

    // get customer based on IPN data buyer email
    $sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.auth_key, uc.max_contacts,
            u.mpz_username, u.mpz_account_id 
            FROM users AS u
            LEFT JOIN user_credits AS uc ON u.id = uc.user_id
            WHERE u.email = :custemail";
    $user = $pdo->query($sql, [":custemail" => $customerEmail], 1);


    // get product by PKS id
    $product = $pdo->selectDataFromDb('products', [], ['pks_id' => $productId]);
    // if we don't have such PKS product
    if ($product == false){
        errorLog("PKS IPN product (ID : {$productId}) was not found in our db", "CRITICAL", __FILE__, __LINE__);
        return "next";
    }
    // if customer does not have Mailvio account but purchased product requires customer to have another product as set in config ENV
    if (in_array($product["id"], config("productrequireaccount")) && $user == false){
        $subject = "Purchase - product which require Mailvio account";
        $message = "Hello,<br />Customer (Email : {$customerEmail}, First name : {$customerFirstName}, Last name : {$customerLastName})
                    purchased product (ID : {$product["id"]}, Name : {$product["name"]}) without having Mailvio account which is required for that product.
                    So please contact customer with instructions on how to refund";
        email_to_support($subject, $message, $config);
        return "next";
    }

    $createTransaction = false;
    switch ($transType) {
        case 'sales':
            errorLog("Sales event received for {$customerEmail} purchased: {$product["name"]} ", "DEBUG", __FILE__, __LINE__);

            $subscriptionStatus = 1;
            switch ($product["period"]) {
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

            // get user's subscription
            if($user && is_numeric($user["id"]) ){
                $sql = "SELECT s.product_id, s.status, p.name FROM subscriptions AS s
                        LEFT JOIN products AS p ON s.product_id = p.id
                        WHERE s.user_id = :userId AND s.period <> 'onetime' AND s.status IN ('1','2')";
                $userSubscriptions = $pdo->query($sql, [":userId" => $user["id"]], 2);

                // collect subscription product ids
                $userSubscriptionProducts = [];
                if(count($userSubscriptions)){
                    foreach ($userSubscriptions as $subscription){
                        $userSubscriptionProducts[] = $subscription["product_id"];
                    }
                }
            }

            // array with product's which have another product which they depend and which should be purchased before purchasing this product (addons)
            $productDependencies = config("productdependencies");
            if (isset($productDependencies[$product["id"]])){
                // if user does not have at least 1 of the dependent products in active subscriptions
                if (count(array_diff($productDependencies[$product["id"]], $userSubscriptionProducts)) == count($productDependencies[$product["id"]])){
                    errorLog("User (ID : $customerEmail) purchased the product (ID : {$productId}) but did not purchase one of products: {$productDependencies[$product["id"]]}", "CRITICAL", __FILE__, __LINE__);

                    $subject = "Purchase - missing product's dependent product subscriptions";
                    $message = "Hello,<br />User (ID : {$user["id"]}, Email : $customerEmail, First name : $customerFirstName, Last name : $customerLastName)
                                purchased product (ID : {$productId}) which requires purchase one of the {$productDependencies[$product["id"]]} products.
                                So please contact customer with instructions on how to continue";
                    email_to_support($subject, $message, $config);
                    return "next";
                }
            }
            // if customer does not have Mailvio account
            if ($user == false) {
                //create new Mailvio user
                $pdo->insertDataToDb("users", [
                    "email" => $customerEmail,
                    "first_name" => $customerFirstName,
                    "last_name" => $customerLastName
                ]);

                $user_id = $pdo->lastInsertId();

                // add subscription (can also be onetime product in which case status will be 0)
                $dataToInsert = [
                    'user_id' => $user_id,
                    'product_id' => $product['id'],
                    'status' => $subscriptionStatus,
                    'period' => $period,
                    'subscription_id' => $ipnData['invoice_id'], // For PKS subscription_id is same as invoice_id
                ];
                $expire_date = get_expire_date($period, $ipnData);
                if(!empty($expire_date)) {
                    $dataToInsert['expire_date'] = $expire_date;
                }
                $pdo->insertDataToDb('subscriptions', $dataToInsert);
                $subscriptionId = $pdo->lastInsertId();
                $createTransaction = true;

                // Create account for user in MPZ
                $isAccountCreatedInMPZ = createAccountInMPZ($user_id, $product, $customerEmail, $customerFirstName, $customerLastName, $pdo, $baseIpnHandler);

                if ($isAccountCreatedInMPZ['created'] == 1) {
                    // send welcome email to customer based on purchased product
                    try {
                        $baseIpnHandler->newCustomerWelcomeEmail($customerEmail, $customerFirstName, $isAccountCreatedInMPZ['password']);
                    }
                    catch (\Exception $exception) {
                        errorLog("Failed to send welcome email for User id: {$user['id']}", "CRITICAL", __FILE__, __LINE__);
                    }
                }
                if(isset($isAccountCreatedInMPZ['errors'])) {
                    //Support needs to manually fix and handle this order as MPZ failed somewhere
                    $subject = "New account creation error!";
                    $message = "Hello support<br />Account creation in MPZ first step (so the actual creation of an account) failed. These issues need to be fixed manually ASAP and when it is done you must send email to customer manually that account setup is completed!<br />Email: $customerEmail<br />First name: $customerFirstName<br />All errors: ".print_r($isAccountCreatedInMPZ['errors'],true);

                    email_to_support($subject, $message, false);
                }
            }
            else {
                // Set to_be_deleted_set_date to NULL and is_mpz_blocked = 0
                $sql = "UPDATE users SET to_be_deleted_set_date = NULL, is_mpz_blocked = '0' WHERE id = '".$user["id"]."'";
                $pdo->query($sql,[]);
                //user already exist so we need to add the product to existing user!
                $expDate = get_expire_date($period, $ipnData);
                $addSubscription = true;
                $paymentSubId = $ipnData['invoice_id'] ?? '';
                $sql = "SELECT * FROM subscriptions WHERE  user_id = '".$user["id"]."' AND subscription_id ='".$paymentSubId."' AND status = '1'";
                $existingSub = $pdo->query($sql, [], 1);
                if(!empty($existingSub)) {
                    $subscriptionId = $existingSub['id'];
                    if(!empty($expDate) && is_numeric($subscriptionId) ){
                        $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId, status = :subscriptionStatus  WHERE id = :id";
                        $pdo->query($sql,[":expire_date"=>$expDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId, ":subscriptionStatus" => $subscriptionStatus]);
                        // Existing subscription updated so no need to addsubscription again
                        $addSubscription = false;
                        $createTransaction = true;
                    }
                }
              if($addSubscription) {
                $pdo->conn->setAttribute(\PDO::ATTR_EMULATE_PREPARES, false);
                $dataToInsert = [
                    'user_id' => $user['id'],
                    'product_id' => $product['id'],
                    'status' => $subscriptionStatus,
                    'period' => $period
                ];
                if(!empty($expDate)) {
                    $dataToInsert['expire_date'] = $expDate;
                }
                if(!empty($paymentSubId)) {
                    $dataToInsert['subscription_id'] = $paymentSubId;
                }
                $pdo->insertDataToDb('subscriptions', $dataToInsert);
                $subscriptionId = $pdo->lastInsertId();
                $createTransaction = true;

                $now = date("Y-m-d H:i:s");
                $regData = [
                        'first_name' => $customerFirstName,
                        'email' => $customerEmail
                ];
                $isAccountCreatedInMPZ = updateMPZPlan($user, $product, $customerEmail, $customerFirstName, $customerLastName, $pdo);
                if(isset($isAccountCreatedInMPZ['errors'])) {
                    //Support needs to manually fix and handle this order as MPZ failed somewhere
                    $subject = "New account creation error!";
                    $message = "Hello support<br />Account creation in MPZ first step (so the actual updation of an account) failed. These issues need to be fixed manually ASAP and when it is done you must send email to customer manually that account setup is completed!<br />Email: $customerEmail<br />First name: $customerFirstName<br />All errors: ".print_r($isAccountCreatedInMPZ['errors'],true);

                    email_to_support($subject, $message, false);
                }
                // send purchase email to customer
                $baseIpnHandler->existingCustomerPurchaseEmail($regData, $product['name']);
              }
            }
            break;
        case 'subscription-payment':
        case 'subscription-updated':
            if ($user == false) {
                //problem it should already be there..
                errorLog("PKS sent {$transType} IPN but user does not exist {$customerEmail} TXN id: {$transId}. (Often happens because stupid PKS sends this event before 'sales' event)", "HIGH", __FILE__, __LINE__);
                return "next";
            }

            //get subscription
            $paymentSubId = $ipnData['invoice_id'];
            $subscription = $pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"], 'subscription_id' => $paymentSubId ]);
            $expireDate = get_expire_date($subscription['period'], $ipnData);
            $subscriptionStatus = 1;
            if(!empty($subscription) && is_numeric($subscription["id"])){
                $subscriptionId = $subscription["id"];
                $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId, status = :subscriptionStatus  WHERE id = :id";
                $pdo->query($sql,[":expire_date"=>$expireDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId, ":subscriptionStatus" => $subscriptionStatus]);
                $createTransaction = true;
            }
            else{
                // Check if user have subscription with product_id, Then update that entry
                $subscription = $pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"] ]);
                if(!empty($subscription) && is_numeric($subscription["id"])){
                    $subscriptionId = $subscription["id"];
                    $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId, status = :subscriptionStatus  WHERE id = :id";
                    $pdo->query($sql,[":expire_date"=>$expireDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId, ":subscriptionStatus" => $subscriptionStatus]);
                    $createTransaction = true;
                }
                else { // We can't find valid subscription entry
                    logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription Payment IPN : ".json_encode($ipnData), __FILE__, __LINE__);
                }
            }
            // Set to_be_deleted_set_date to NULL and is_mpz_blocked = 0
            $sql = "UPDATE users SET to_be_deleted_set_date = NULL, is_mpz_blocked = '0' WHERE id = '".$user["id"]."'";
            $pdo->query($sql,[]);
            //we don't need to do anything further here
            //credits are set 1st of the month via cron for the product period
            break;
        case 'refund':
            if ($user == false) {
                //problem it should already be there..
                errorLog("PKS sent {$transType} IPN but user does not exist {$customerEmail} TXN id: {$transId}", "HIGH", __FILE__, __LINE__);
                return "next";
            }
            $paymentSubId = $ipnData['invoice_id'];
            //get subscription;
            $subscription = $pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"], 'subscription_id' => $paymentSubId ]);
            if(empty($subscription)){
                logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription for refund IPN :".json_encode($ipnData), __FILE__, __LINE__);
                return "next";
            }
            $subscriptionId = $subscription['id'];
            $createTransaction = true;

            $now = date("Y-m-d H:i:s");

            // update subscription status
            $pdo->updateDataInDb("subscriptions", ["status" => 3, "updated_at" => $now], ["id" => $subscriptionId]);

            $sql = "SELECT u.auth_key, s.product_id, s.status, u.mpz_account_id, u.mpz_username FROM users AS u LEFT JOIN subscriptions AS s ON u.id = s.user_id WHERE u.id = :userid ";
            $usersubs = $pdo->query($sql, [":userid" => $user['id'] ], 2);

            $setCreditstoZero = true;
            if(is_array($usersubs) && count($usersubs) > 0){
                foreach($usersubs as $k => $row){
                    if($row['status'] == 1){
                        $setCreditstoZero = false;
                        break;
                    }
                }
            }

            if($setCreditstoZero){
                try
                {
                    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
                    // deactivate child account
                    $response = $mPZMail->unApproveAccount($usersubs[0]['mpz_account_id'], $config['mpz_main_user_api_key'], "User Refunded");
                }
                catch(\Exception $exception)
                {
                    logError("Error while deactivating account statuses in MPZ, acconut:" . $customerEmail, __FILE__, __LINE__, $exception);
                    $report[] = "Error while activating account statuses in MPZ, acconut:" . $acconut['email'];
                    $message = "Hi support <br />System failed to deactivate MPZ . Please do this asap manually in MPZ. Buyer email: " . $customerEmail . ", mpz: " . $usersubs['mpz_username'];
                    email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
                }
            }

            // send refund confirmation email to customer
            $regData = array(
                'email'      => $customerEmail,
                'first_name' => $customerFirstName,
                'amount'     => $transAmount,
                'currency'   => "USD"
            );
            // send refund confirmation email
            $baseIpnHandler->sendRefundConfirmationMail($product["name"], $regData);
            break;
        case 'subscription-cancelled':
            if ($user == false) {
                //problem it should already be there..
                errorLog("PKS sent {$transType} IPN but user does not exist {$customerEmail} TXN id: {$transId}", "HIGH", __FILE__, __LINE__);
                return "next";
            }
            $paymentSubId = $ipnData['invoice_id'];
            //get subscription;
            $subscription = $pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"], 'subscription_id' => $paymentSubId]);
            if(empty($subscription)){
                logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription for cancelled IPN :".json_encode($ipnData), __FILE__, __LINE__);
                return "next";
            }
            $subscriptionId = $subscription['id'];
            $createTransaction = true;

            // update subscription status
            $now = date("Y-m-d H:i:s");
            $pdo->updateDataInDb("subscriptions", ["status" => 4, "updated_at" => $now], ["id" => $subscriptionId]);

            //check if user still has any active sub
            $userActiveSubscriptions = $pdo->selectDataFromDb("subscriptions", [], ["status" => 1, "user_id" => $user["id"]], true);
            if (count($userActiveSubscriptions) < 1) {
                // send cancel subscription confirmation email to customer
                try {
                    $regData = array(
                        'email' => $customerEmail,
                        'first_name' => $customerFirstName
                    );
                    // send cancel subscription email
                    $baseIpnHandler->sendCancelSubscriptionConfirmationMail($regData);
                }
                catch (\Exception $exception) {
                    errorLog("Failed to send cancel last subscription email to user id: {$user['id']}", "CRITICAL", __FILE__, __LINE__);
                }
            }
            break;
    }

    // if needed create a transaction
    if ($createTransaction) {
        // create a transaction entry in db IF a mailvio sale was done
        $encoded = json_encode($ipnData);
        $hash = sha1(json_encode($encoded));

        $pdo->insertDataToDb("transactions", [
            "subscription_id" => $subscriptionId,
            "txn_id"          => $transId,
            "type"            => $transType,
            "amount"          => $transAmount,
            "currency"        => "USD",
            "gateway"         => "paykickstart",
            "ipn_data"        => $encoded,
            "buyer_email"     => $customerEmail,
            "buyer_fname"     => $customerFirstName,
            "buyer_lname"     => $customerLastName,
            "trans_hash"      => $hash
        ]);
    }
}

/**
 * Create user account in MPZ and assign ip
 *
 * @param $userId
 * @param $product
 * @param $customerEmail
 * @param $customerFirstName
 * @param $customerLastName
 * @param $pdo
 * @param $baseIpnHandler
 * @return array
 */
function createAccountInMPZ($userId, $product, $customerEmail, $customerFirstName, $customerLastName, $pdo, $baseIpnHandler){
    $errors = array();
    $return = array('created' => 0); //indicates if account was created or not
    $config = getConfigs();
    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
    $password = $baseIpnHandler->generateStrongPassword();
    $hashPassword = password_hash($password, PASSWORD_DEFAULT);
    // This should be unique, User can update this from profile page
    $accountName = explode("@", $customerEmail)[0]."_".uniqid();
    $accountName = preg_replace('/[^a-z;]+/i', '', $accountName); //make sure its only a-zA-Z because MPZ api also refuses '.' and maybe other chars.
    try
    {
        // Create account in MPZMail
        $data = ['emailAddress' => $customerEmail, 'firstName' => $customerFirstName, 'lastName' => $customerLastName, 'password' => $password, 'accountName' => $accountName, 'url' => $config['mpz_app_url'] ];
        $mPZMailAccount = $mPZMail->createAccount($data);
    }
    catch(\Exception $exception)
    {
        logError("CRITICAL|".__FILE__."|".__LINE__."|Error while creating user in MPZMail. Values from MPZMail account: $customerEmail, $customerFirstName, $customerLastName, $password", __FILE__, __LINE__, $exception);
        $errors[] = "Error while creating user in MPZMail. Values from MPZMail account: $customerEmail, $customerFirstName, $customerLastName, $password . Error: ".$exception->getMessage();
        $return['errors'] = $errors;
        return $return;
    }
    $return['created'] = 1; //account was created
    $return['password'] = $password;
    
    //accountMasterId, apiKey, emailAddress and password is critical so save that directly
    $pw = crypt_data($password); //save encrypted pw on our side too for later use
    $sql = "UPDATE users SET mpz_username = :mpz_username, password = :password, mpz_pw = :mpz_pw, mpz_api_key = :mpz_api_key, mpz_account_id = :mpz_account_id WHERE id = :userid";
    $pdo->query($sql, [":mpz_username" => $customerEmail, ":mpz_account_id" => $mPZMailAccount['accountMasterId'], ":userid" => $userId, ":mpz_api_key" => $mPZMailAccount['apiKey'], ":mpz_pw" => $pw, 'password' => $hashPassword]);
    $userType = get_user_type($userId);

    // Sql to get the correct pool for user
    $sql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
    if ( $userType == 'ME')
    {
        // ME sandbox
        $type = 1;
    }
    elseif ( $userType == 'MP')
    {
        // MP sandbox good
        $type = 4;
    }

    $pool = $pdo->query($sql, [':type' => $type], 1);
    if (empty($pool))
    {
        logError("CRITICAL|Error while getting mail server pool for account  in MPZ, type : " . $type, __FILE__, __LINE__);
        $errors[] = "Error while getting mail server pool for account  in MPZ, type : " . $type;
        $return['errors'] = $errors;
        $message = "Hi support <br />System failed to find mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $customerEmail . ", mpz :" . $customerEmail . ", type of mailserver tried : " . get_type_of_mailserver_in_words($type);
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        return $return;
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
        logError("CRITICAL|Error while assigning mail server pool for account  in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'] . ", pool : " . $newpool, __FILE__, __LINE__, $exception);
        $errors[] = "Error while assigning mail server pool for account  in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'] . ", pool : " . $newpool.", Error ".$exception->getMessage();
        $return['errors'] = $errors;
        $message = "Hi support <br />System failed to assign mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $customerEmail . ", mpz :" . $customerEmail . ", pool id : " . $newpool.", type of mailserver tried : " . get_type_of_mailserver_in_words($type). ", error : ".$exception->getMessage();
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        return $return;
    }

    $mpzPlanId = $product['mpz_plan_id'];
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
        logError("CRITICAL|Error while updating  account plan in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'], __FILE__, __LINE__, $exception);
        $errors[] = "Error while updating  account plan in MPZ, mpzuser :" . $mPZMailAccount['accountMasterId'].", Error : ". $exception->getMessage();
        $return['errors'] = $errors;
        $message = "Hi support <br />System failed to assign mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $customerEmail . ", mpz :" . $customerEmail . ", pool id : " . $newpool.", type of mailserver tried : " . get_type_of_mailserver_in_words($type). ", error : ".$exception->getMessage();
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        return $return;
    }
    return $return;
}

/**
 * update MPZ Plan
 *
 * @param $user
 * @param $product
 * @param $customerEmail
 * @param $customerFirstName
 * @param $customerLastName
 * @param $pdo
 * @return array
 */
function updateMPZPlan($user, $product, $customerEmail, $customerFirstName, $customerLastName, $pdo) {
    $errors = array();
    $return = []; //indicates if account was created or not
    $config = getConfigs();
    $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
    $mpzPlanId = $product['mpz_plan_id'];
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
        logError("CRITICAL|Error while updating  account plan in MPZ, mpzuser :" . $user['mpz_account_id'], __FILE__, __LINE__, $exception);
        $errors[] = "Error while updating  account plan in MPZ, mpzuser :" . $user['mpz_account_id'].", Error : ". $exception->getMessage();
        $return['errors'] = $errors;
        $message = "Hi support <br />System failed to assign mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $customerEmail . ", mpz :" . $customerEmail . ", pool id : " . $newpool.", type of mailserver tried : " . get_type_of_mailserver_in_words($type). ", error : ".$exception->getMessage();
        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
        return $return;
    }
    return $return;
}
