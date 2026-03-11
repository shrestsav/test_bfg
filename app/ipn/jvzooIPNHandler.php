<?php
namespace app\ipn;

error_reporting(E_ALL);
require_once 'BaseIPNHandler.php';
require_once '../integrations/MPZMail.php';
require_once '../vendor/autoload.php';

use app\ipn\BaseIPNHandler;

/**
 * Class ThrivecartIPNHandler
 * @package app\ipn
 */
class jvzooIPNHandler extends BaseIPNHandler{
    private $ipnData;
    private $jvz_secret;

    /**
     * ThrivecartIPNHandler constructor.
     * @param $ipnData
     */
    public function __construct($ipnData){
        parent::__construct();
        $this->ipnData = $ipnData;
        $this->jvz_secret = config('jvzoo_secret');
    }

    /**
     * Method to verify if IPN is from Thrivecart
     *
     * @return bool true if all good and false if not
     */
    public function verify(){
	    $pop = "";
	    $ipnFields = array();
	    foreach ($this->ipnData AS $key => $value) {
	        if ($key == "cverify") {
	            continue;
	        }
	        $ipnFields[] = $key;
	    }
	    sort($ipnFields);
	    foreach ($ipnFields as $field) {
	        // if Magic Quotes are enabled $_POST[$field] will need to be
	        // un-escaped before being appended to $pop
	        $pop = $pop . $this->ipnData[$field] . "|";
	    }
	    $pop = $pop . $this->jvz_secret;
	    $calcedVerify = sha1(mb_convert_encoding($pop, "UTF-8"));
	    $calcedVerify = strtoupper(substr($calcedVerify,0,8));

	    if($calcedVerify == $this->ipnData["cverify"]) return true;
	    else return false;
    }

    /**
     *  Method to validate the input
     */
    public function validate(){
        $keys = array('ccustemail','cproditem','cprodtype','ctransaction','cverify');
        foreach($keys as $key){
            if(!isset($this->ipnData[$key])){
                logError("Debug: IPN not validated missing: $key ", __FILE__, __LINE__);
                return false;
            }
        }

        //also check for double hash
        if($this->checkIfTransactionExists($this->ipnData)){
            logError("Debug: double IPN", __FILE__, __LINE__);
            return false;
        }

        return true;
    }

    /**
     * Handle IPN
     */
    public function handle(){
        //logError("Debug: handle", __FILE__, __LINE__);
        $config = getConfigs();
        logError("DEBUG IPN DATA: ". json_encode($this->ipnData), __FILE__, __LINE__);
        $custemail = strtolower($this->ipnData["ccustemail"]);
        if(stripos($this->ipnData["ccustname"]," ") === false){
            $firstname = $this->ipnData["ccustname"];
            $lastname = "Unknown";
        }
        else{
            $namedata = explode(" ", $this->ipnData["ccustname"], 2);
            $firstname = isset($namedata[0]) ? $namedata[0] : " ";
            $lastname = isset($namedata[1]) ? $namedata[1] : " ";
        }
        if(trim($firstname) == "") $firstname = "Unknown";
        if(trim($lastname) == "") $lastname = "Unknown";

        $this->ipnData["first_name"] = $firstname;
        $this->ipnData["last_name"] = $lastname;

        $user = $this->pdo->selectDataFromDb('users' , ['id'] , ['email' => $custemail]);

        //logError("Debug: handle 2", __FILE__, __LINE__);
        $mailviotrans = false;

        switch(strtoupper($this->ipnData['ctransaction'])){
            case "SALE":
                $sql = "SELECT * FROM products WHERE jvzoo_id != '' AND jvzoo_id IS NOT NULL";
                $jvzProducts = $this->pdo->query($sql,[],2);

                $jvzooprods = array();
                foreach($jvzProducts as $k => $prod){
                    $jvzooprods[$prod['jvzoo_id']] = $prod;
                }

                if(!isset($jvzooprods[$this->ipnData["cproditem"]])){
                    //if the jvzoo product is not a product sold here move on
                    echo "done";
                    exit;
                }
                $product = $jvzooprods[$this->ipnData["cproditem"]];

                logError("Debug: its a mailvio product: ".$this->ipnData["cproditem"], __FILE__, __LINE__);

                $subscriptionStatus = 1;
                switch($product['period']){
                    case "1":
                        $period = "year";
                        break;
                    case "2":
                        $period = "month";
                        break;
                    case "3":
                        $period = "onetime";
                        $subscriptionStatus = 0;
                        break;
                    case "4":
                        $period = "quarter";
                        break;
                    default:
                        $period = "onetime";
                        $subscriptionStatus = 0;
                }

                if(!$user){
                    //create the user
                    $sql = "INSERT INTO users (email, first_name, last_name) VALUES(:email, :fname, :lname)";
                    $params = array(
                        ":email" => $custemail,
                        ":fname" => $firstname,
                        ":lname" => $lastname
                    );
                    logError("Debug: users params: \n ".print_r($params,true)." \n", __FILE__, __LINE__);

                    $this->pdo->query($sql,$params);
                    $userid = $this->pdo->lastInsertId();
                    $user = ['id' => $userid]; //to prevent double register in case of multiple purchase

                    //logError("Debug: in between ", __FILE__, __LINE__);
                    // Get paymentSub Id as upto first "-", eg: MS5YFAQPRK9Q1BSVR-B002 as MS5YFAQPRK9Q1BSVR
                    $paymentSubId = explode('-', $this->ipnData['ctransreceipt'])[0];
                    // add subscription (can also be onetime product in which case status will be 0)
                    $dataToInsert = [
                        'user_id' => $userid,
                        'product_id' => $product['id'],
                        'status' => $subscriptionStatus,
                        'period' => $period
                    ];
                    $expire_date = get_expire_date($period, $this->ipnData);
                    if(!empty($expire_date)) {
                        $dataToInsert['expire_date'] = $expire_date;
                    }
                    if(!empty($paymentSubId)) {
                        $dataToInsert['subscription_id'] = $paymentSubId;
                    }
                    $this->pdo->insertDataToDb('subscriptions', $dataToInsert);

                    $subscriptionID = $this->pdo->lastInsertId();
                    $mailviotrans = true;

                    // Create account for user in MPZ
                    $isAccountCreatedInMPZ = $this->createAccountInMPZ($userid, $product, $custemail, $firstname, $lastname);

                    if ($isAccountCreatedInMPZ['created'] == 1) {
                        // send welcome email to customer based on purchased product
                        try {
                            $this->newCustomerWelcomeEmail($custemail, $firstname, $isAccountCreatedInMPZ['password']); //function in parent class
                        }
                        catch (\Exception $exception) {
                            errorLog("Failed to send welcome email for User id: {$user['id']}", "CRITICAL", __FILE__, __LINE__);
                        }
                    }
                    if(isset($isAccountCreatedInMPZ['errors'])) {
                        //Support needs to manually fix and handle this order as MPZ failed somewhere
                        $subject = "New account creation error!";
                        $message = "Hello support<br />Account creation in MPZ first step (so the actual creation of an account) failed. These issues need to be fixed manually ASAP and when it is done you must send email to customer manually that account setup is completed!<br />Email: $customerEmail<br />First name: $customerFirstName<br />All errors: ".print_r($isAccountCreatedInMPZ['errors'],true);

                        email_to_support($subject, $message, false); //function in helpers.php
                    }
                }
                else{
                    // Set to_be_deleted_set_date to NULL and is_mpz_blocked = 0
                    $sql = "UPDATE users SET to_be_deleted_set_date = NULL, is_mpz_blocked = '0' WHERE id = '".$user["id"]."'";
                    $this->pdo->query($sql,[]);

                    //user already exist so we need to add the product to existing user!
                    $expDate = get_expire_date($period, $this->ipnData); //via helpers.php
                    $addSubscription = true;

                    // Get paymentSub Id as upto first "-", eg: MS5YFAQPRK9Q1BSVR-B002 as MS5YFAQPRK9Q1BSVR
                    $paymentSubId = explode('-', $this->ipnData['ctransreceipt'])[0];

                    $sql = "SELECT * FROM subscriptions WHERE  user_id = '".$user["id"]."' AND subscription_id = :paymentsubid AND status = '1'";
                    $existingSub = $this->pdo->query($sql, [":paymentsubid" => $paymentSubId], 1);

                    if(!empty($existingSub)) {
                        $subscriptionId = $existingSub['id'];
                        if(!empty($expDate) && is_numeric($subscriptionId) ){
                            $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId, status = :subscriptionStatus  WHERE id = :id";
                            $this->pdo->query($sql,[":expire_date"=>$expDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId, ":subscriptionStatus" => $subscriptionStatus]);
                            // Existing subscription updated so no need to addsubscription again
                            $addSubscription = false;
                            $createTransaction = true;
                        }
                    }

                    if($addSubscription) {
                        $this->pdo->conn->setAttribute(\PDO::ATTR_EMULATE_PREPARES, false);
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
                        $this->pdo->insertDataToDb('subscriptions', $dataToInsert);
                        $subscriptionId = $this->pdo->lastInsertId();
                        $createTransaction = true;

                        $now = date("Y-m-d H:i:s");
                        $regData = [
                                'first_name' => $firstname,
                                'email' => $custemail
                        ];
                        $isAccountCreatedInMPZ = $this->updateMPZPlan($user, $product, $custemail, $firstname, $lastname);
                        if(isset($isAccountCreatedInMPZ['errors'])) {
                            //Support needs to manually fix and handle this order as MPZ failed somewhere
                            $subject = "New account creation error!";
                            $message = "Hello support<br />Account creation in MPZ first step (so the actual updation of an account) failed. These issues need to be fixed manually ASAP and when it is done you must send email to customer manually that account setup is completed!<br />Email: $customerEmail<br />First name: $customerFirstName<br />All errors: ".print_r($isAccountCreatedInMPZ['errors'],true);

                            email_to_support($subject, $message, false);
                        }
                        // send purchase email to customer
                        $this->existingCustomerPurchaseEmail($regData, $product['name']);
                    }

                }
                break;
            case "BILL":
                if(!$user){
                    //problem it should already be there..
                    logError("JVZ sent order.subscription_payment but user does not exist  ".$custemail." TXN id:".$this->ipnData['ctransreceipt'], __FILE__, __LINE__);
                }
                else{
                    if ($user == false) {
                        //problem it should already be there..
                        errorLog("JVZ sent ".$this->ipnData['ctransaction']." IPN but user does not exist {$custemail} TXN id: ".$this->ipnData['ctransreceipt'].". ", "HIGH", __FILE__, __LINE__);
                        return "next";
                    }

                    $sql = "SELECT * FROM products WHERE jvzoo_id != '' AND jvzoo_id IS NOT NULL";
                    $jvzProducts = $this->pdo->query($sql,[],2);    

                    $jvzooprods = array();
                    foreach($jvzProducts as $k => $prod){
                        $jvzooprods[$prod['jvzoo_id']] = $prod;
                    }

                    if(!isset($jvzooprods[$this->ipnData["cproditem"]])){
                        //if the jvzoo product is not a product sold here move on
                        echo "done";
                        exit;
                    }
                    $product = $jvzooprods[$this->ipnData["cproditem"]];

                    //get subscription
                    //logError("Debug: in between ", __FILE__, __LINE__);
                    // Get paymentSub Id as upto first "-", eg: MS5YFAQPRK9Q1BSVR-B002 as MS5YFAQPRK9Q1BSVR
                    $paymentSubId = explode('-', $this->ipnData['ctransreceipt'])[0];

                    $subscription = $this->pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"], 'subscription_id' => $paymentSubId ]);
                    $expireDate = get_expire_date($subscription['period'], $this->ipnData);
                    $subscriptionStatus = 1;
                    if(!empty($subscription) && is_numeric($subscription["id"])){
                        $subscriptionId = $subscription["id"];
                        $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId, status = :subscriptionStatus  WHERE id = :id";
                        $this->pdo->query($sql,[":expire_date"=>$expireDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId, ":subscriptionStatus" => $subscriptionStatus]);
                        $createTransaction = true;
                    }
                    else{
                        // Check if user have subscription with product_id, Then update that entry
                        $subscription = $this->pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"] ]);
                        if(!empty($subscription) && is_numeric($subscription["id"])){
                            $subscriptionId = $subscription["id"];
                            $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId, status = :subscriptionStatus  WHERE id = :id";
                            $this->pdo->query($sql,[":expire_date"=>$expireDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId, ":subscriptionStatus" => $subscriptionStatus]);
                            $createTransaction = true;
                        }
                        else { // We can't find valid subscription entry
                            logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription Payment IPN : ".json_encode($this->ipnData), __FILE__, __LINE__);
                        }
                    }
                    // Set to_be_deleted_set_date to NULL and is_mpz_blocked = 0
                    $sql = "UPDATE users SET to_be_deleted_set_date = NULL, is_mpz_blocked = '0' WHERE id = '".$user["id"]."'";
                    $this->pdo->query($sql,[]);
                }
                break;
            case "CGBK": //chargeback
            case "INSF": //chargeback
            case "RFND": //refund
                if ($user == false) {
                    //problem it should already be there..
                    errorLog("JVZ sent ".$this->ipnData['ctransaction']." IPN but user does not exist {$custemail} TXN id: ".$this->ipnData['ctransreceipt'].". ", "HIGH", __FILE__, __LINE__);
                    return "next";
                }

                $sql = "SELECT * FROM products WHERE jvzoo_id != '' AND jvzoo_id IS NOT NULL";
                $jvzProducts = $this->pdo->query($sql,[],2);    

                $jvzooprods = array();
                foreach($jvzProducts as $k => $prod){
                    $jvzooprods[$prod['jvzoo_id']] = $prod;
                }

                if(!isset($jvzooprods[$this->ipnData["cproditem"]])){
                    //if the jvzoo product is not a product sold here move on
                    echo "done";
                    exit;
                }
                $product = $jvzooprods[$this->ipnData["cproditem"]];

                //get subscription
                //logError("Debug: in between ", __FILE__, __LINE__);
                // Get paymentSub Id as upto first "-", eg: MS5YFAQPRK9Q1BSVR-B002 as MS5YFAQPRK9Q1BSVR
                $paymentSubId = explode('-', $this->ipnData['ctransreceipt'])[0];
            
                //get subscription;
                $subscription = $this->pdo->selectDataFromDb("subscriptions", [], ["user_id" => $user["id"], "product_id" => $product["id"], 'subscription_id' => $paymentSubId ]);
                if(empty($subscription)){
                    logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription for refund IPN :".json_encode($this->ipnData), __FILE__, __LINE__);
                    return "next";
                }
                $subscriptionId = $subscription['id'];
                $createTransaction = true;
                $now = date("Y-m-d H:i:s");

                // update subscription status
                $this->pdo->updateDataInDb("subscriptions", ["status" => 3, "updated_at" => $now], ["id" => $subscriptionId]);
    
                $sql = "SELECT u.auth_key, s.product_id, s.status, u.mpz_account_id, u.mpz_username FROM users AS u LEFT JOIN subscriptions AS s ON u.id = s.user_id WHERE u.id = :userid ";
                $usersubs = $this->pdo->query($sql, [":userid" => $user['id'] ], 2);
    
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
                    try{
                        $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);
                        // deactivate child account
                        $response = $mPZMail->unApproveAccount($usersubs[0]['mpz_account_id'], $config['mpz_main_user_api_key'], "User Refunded");
                    }
                    catch(\Exception $exception){
                        logError("Error while deactivating account statuses in MPZ, account:" . $custemail, __FILE__, __LINE__, $exception);
                        $report[] = "Error while activating account statuses in MPZ, account:" . $custemail;
                        $message = "Hi support <br />System failed to deactivate MPZ . Please do this asap manually in MPZ. Buyer email: " . $custemail . ", mpz: " . $usersubs['mpz_username'];
                        email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
                    }
                }
    
                // send refund confirmation email to customer
                $regData = array(
                    'email'      => $custemail,
                    'first_name' => $firstname,
                    'amount'     => $this->ipnData['ctransamount']/100,
                    'currency'   => "USD"
                );
                // send refund confirmation email
                $this->sendRefundConfirmationMail($product["name"], $regData);
                break;
            case "CANCEL-REBILL":
                if($user){
                    // Get paymentSub Id as upto first "-", eg: MS5YFAQPRK9Q1BSVR-B002 as MS5YFAQPRK9Q1BSVR
                    $paymentSubId = explode('-', $this->ipnData['ctransreceipt'])[0];
                    //get the product
                    $sql = "SELECT p.* FROM products AS p LEFT JOIN subscriptions AS s ON s.product_id = p.id
                            LEFT JOIN transactions AS t ON t.subscription_id = s.id
                            WHERE t.txn_id = :txnid AND type = 'SALE' AND s.subscription_id = :paymentSubId LIMIT 1";
                    $product = $this->pdo->query($sql, [":txnid"=>$this->ipnData['ctransreceipt'], ":paymentSubId" => $paymentSubId], 1);

                    if(is_array($product) && !empty($product) ){
                        $sql = "UPDATE subscriptions SET status = '0', updated_at = NOW() WHERE user_id = :userid AND product_id = :prodid ";
                        $this->pdo->query($sql,[":userid"=>$user['id'], ":prodid" => $product['id'] ]);

                        //get subscription id for transaction insert
                        $sql = "SELECT id FROM subscriptions WHERE user_id = :userid AND product_id = :prodid AND subscription_id = :paymentSubId LIMIT 1";
                        $res = $this->pdo->query($sql,[":userid"=>$user['id'], ":prodid" => $product['id'], ":paymentSubId" => $paymentSubId ],1);
                        if(empty($res)){
                            logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription for CANCEL-REBILL IPN :".json_encode($this->ipnData), __FILE__, __LINE__);
                            break;
                        }
                        $subscriptionID = $res['id'];
                        $mailviotrans = true;

                        //check if user still has any active sub
                        $sql = "SELECT id FROM subscriptions WHERE status ='1' AND user_id = :userid";
                        $chk = $this->pdo->query($sql,[":userid"=>$user['id']],2);

                        if(count($chk) < 1){
                            // send cancel subscription confirmation email to customer
                            try{
                                $regdata = array(
                                    'email'      => $custemail,
                                    'first_name' => $firstname
                                );
                                $this->sendCancelSubscriptionConfirmationMail($regdata);
                            }
                            catch(\Exception $exception){
                                logError("Failed to send cancel last subscription email to user id: ".$user['id'], __FILE__, __LINE__, $exception);
                            }
                        }
                    }
                    else{
                        logError("HIGH|".__FILE__."|".__LINE__."| Subscription cancelled but couldnt find product: ".print_r($this->ipnData,true)." for user id: ".$user['id'], __FILE__, __LINE__);
                    }
                }
                else{
                    logError("HIGH|".__FILE__."|".__LINE__."| Subscription cancelled but couldnt find user: ".print_r($this->ipnData,true), __FILE__, __LINE__);
                }

                break;
            case "UNCANCEL-REBILL":
                logError("JVZoo IPN un implemented uncancel-rebill ", __FILE__, __LINE__);
                break;
            default:
                echo "nada error...";
            	logError("JVZoo IPN unknown trans type ", __FILE__, __LINE__);
            	logError(var_export($this->ipnData,true), __FILE__, __LINE__);
        }

        if($mailviotrans){
            // create a transaction entry in db IF a mailvio sale was done
            $sql = "INSERT INTO transactions (subscription_id, txn_id, type, amount, currency, gateway, ipn_data, buyer_email, buyer_fname, buyer_lname, trans_hash)
                    VALUES(:subid, :txnid, :type, :amount, :curr, :gateway, :ipn, :bmail, :fname, :lname, :hash)";

            $encoded = json_encode($this->ipnData);
            $hash = sha1(json_encode($encoded));

            $params = array(
                ':subid' => $subscriptionID,
                ':txnid' => $this->ipnData["ctransreceipt"],	//jvzoo order id !
                ':type' => $this->ipnData["ctransaction"], //transaction type
                ':amount' => $this->ipnData["ctransamount"], //transaction amount
                ':curr' => 'USD',
                ':gateway' => 'jvzoo',
                ':ipn' => $encoded,
                ':bmail' => $custemail,
                ':fname' => $firstname,
                ':lname' => $lastname,
                ':hash' => $hash
            );
            //logError("Debug: jvz transaction data: \n".print_r($params,true)." \n ", __FILE__, __LINE__);
            $this->pdo->query($sql,$params);
        }
        echo "<br />done";
    }

    /**
     * Create user account in MPZ and assign ip
     *
     * @param $userId
     * @param $product
     * @param $customerEmail
     * @param $customerFirstName
     * @param $customerLastName
     * @return array
     */
    function createAccountInMPZ($userId, $product, $customerEmail, $customerFirstName, $customerLastName){
        $errors = array();
        $return = array('created' => 0); //indicates if account was created or not
        $config = getConfigs();
        $mPZMail = new \app\integrations\MPZMail($config['mpz_api_url']);

        $password = $this->generateStrongPassword();
        $hashPassword = password_hash($password, PASSWORD_DEFAULT);

        // This should be unique, User can update this from profile page
        $accountName = explode("@", $customerEmail)[0]."_".uniqid();
        try{
            // Create account in MPZMail
            $data = ['emailAddress' => $customerEmail, 'firstName' => $customerFirstName, 'lastName' => $customerLastName, 'password' => $password, 'accountName' => $accountName, 'url' => $config['mpz_app_url'] ];
            $mPZMailAccount = $mPZMail->createAccount($data);
        }
        catch(\Exception $exception) {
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
        $this->pdo->query($sql, [":mpz_username" => $customerEmail, ":mpz_account_id" => $mPZMailAccount['accountMasterId'], ":userid" => $userId, ":mpz_api_key" => $mPZMailAccount['apiKey'], ":mpz_pw" => $pw, 'password' => $hashPassword]);
        $userType = get_user_type($userId);

        // Sql to get the correct pool for user
        $sql = "SELECT * FROM mpz_mail_server_pools WHERE type = :type";
        if ( $userType == 'ME'){
            // ME sandbox
            $type = 1;
        }
        elseif ( $userType == 'MP'){
            // MP sandbox good
            $type = 4;
        }

        $pool = $this->pdo->query($sql, [':type' => $type], 1);
        if (empty($pool)){
            logError("CRITICAL|Error while getting mail server pool for account  in MPZ, type : " . $type, __FILE__, __LINE__);
            $errors[] = "Error while getting mail server pool for account  in MPZ, type : " . $type;
            $return['errors'] = $errors;
            $message = "Hi support <br />System failed to find mail server pool for the user. Please do this asap manually in MPZ. Buyer email: " . $customerEmail . ", mpz :" . $customerEmail . ", type of mailserver tried : " . get_type_of_mailserver_in_words($type);
            email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
            return $return;
        }

        $newpool = $pool['pool_id'];
        try{
            $mPZMail->associateMailServerPoolToAccount($mPZMailAccount['accountMasterId'], $newpool, $config['mpz_main_user_api_key']);
            $poolId = get_mpz_pool_mapping()[$newpool]['our_db_mpz_pool_id'];

            $poolInsertSql = "INSERT INTO has_mpz_mail_server_pool (user_id, mpz_pool_id) VALUES (:userid, :poolId)";
            $this->pdo->query($poolInsertSql, [":userid" => $userId, ":poolId" => $poolId]);
        }
        catch(\Exception $exception){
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
        catch(\Exception $exception){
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
     * @return array
     */
    function updateMPZPlan($user, $product, $customerEmail) {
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
        catch(\Exception $exception){
            logError("CRITICAL|Error while updating  account plan in MPZ, mpzuser :" . $user['mpz_account_id'], __FILE__, __LINE__, $exception);
            $errors[] = "Error while updating  account plan in MPZ, mpzuser :" . $user['mpz_account_id'].", Error : ". $exception->getMessage();
            $return['errors'] = $errors;
            $message = "Hi support <br />System failed to update MPZ plan. Please do this asap manually in MPZ. Buyer email: " . $customerEmail . " (MPZ id: " . $user['mpz_account_id']."), mpz :" . $customerEmail . ". Error : ".$exception->getMessage();
            email_to_support('URGENT: Mailvio manual action needed!!', $message, $config);
            return $return;
        }
        return $return;
    }



}


// call main function to verify , validate and handle the Thrivecart request
//logError("\n Debug: before init 3 ", __FILE__, __LINE__);
checkInputAndRunHandler();

/**
 * Function that checks input and runs handler.
 */
function checkInputAndRunHandler(){
    $getInputData = $_POST;
    //logError("\n Debug: IPN start ".print_r($getInputData,true)."\n", __FILE__, __LINE__);
    if ($getInputData){
        if (count($getInputData)){
            $jvzHandlerInstance = new jvzooIPNHandler($getInputData);
            if(!$jvzHandlerInstance->validate()){
                logError("\n Debug: Missing jvz IPN data / or Double IPN: ".print_r($getInputData,true)."\n", __FILE__, __LINE__);
                echo "<br />Missing jvzoo ipn data / or double IPN";
                exit;
            }

            if($jvzHandlerInstance->verify()){
                $jvzHandlerInstance->handle();
            }
            else{
                logError("\n Debug: Invalid jvz IPN ".print_r($getInputData,true)."\n", __FILE__, __LINE__);
                echo "<br />invalid jvzoo ipn";
                exit;
            }
        }
    }
    else{
        echo "<br />Nothing here.";
        logError("\n Debug: test ".print_r($getInputData,true)."\n", __FILE__, __LINE__);
    }
}
