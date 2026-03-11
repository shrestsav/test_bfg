<?php
namespace app\ipn;
use app\integrations\Sendinblue;

error_reporting(E_ALL);
require_once 'BaseIPNHandler.php';

/**
 * Class ThrivecartIPNHandler
 * @package app\ipn
 */
class ThrivecartIPNHandler extends BaseIPNHandler
{
    private $ipnData;
    private $tc_secret;

    /**
     * ThrivecartIPNHandler constructor.
     * @param $ipnData
     */
    public function __construct($ipnData)
    {
        parent::__construct();

        $this->ipnData = $ipnData;
        $this->tc_secret = config('thrivecart_secret');
    }

    /**
     * Method to verify if IPN is from Thrivecart
     *
     * @return bool|string
     */
    public function verify(){
        //logError("Debug: verify", __FILE__, __LINE__);
        // check if transaction had already been processed
        if($this->checkIfTransactionExists($this->ipnData) ){
            response('Double IPN', 200);
        }
        //logError("Debug: verify 2", __FILE__, __LINE__);

        // check if IPN is valid
        if ($this->tc_secret != $this->ipnData['thrivecart_secret']){
            errorLog("Error: not verified ".$this->tc_secret." vs ".$this->ipnData['thrivecart_secret'], 'MEDIUM', __FILE__, __LINE__);
            response('Fake TC IPN detected', 400);
        }

        return true;
    }

    /**
     *  Method to validate the input
     */
    public function validate(){

        if (!isset($this->ipnData['thrivecart_account']) ||
            !isset($this->ipnData['base_product']) ||
            !isset($this->ipnData['thrivecart_secret']) ||
            !isset($this->ipnData['order_id']) ||
            !isset($this->ipnData['event'])
        ){
            errorLog("Debug: IPN missing input: ".json_encode($this->ipnData), 'CRITICAL', __FILE__, __LINE__);
            response('Missing/Wrong input', 400);
        }
    }

    /**
     * Handle IPN
     */
    public function handle(){
        //logError("Debug: handle", __FILE__, __LINE__);

        // prepare array to create transaction
        $transactionData = [];

        // initial transaction common data
        $transactionData['txn_id'] = $this->ipnData['order_id'];
        $transactionData['amount'] = $this->ipnData['order']['total'] / 100;
        $transactionData['currency'] = $this->ipnData['currency'];
        $transactionData['gateway'] = 'thrivecart';
        $transactionData['type'] = $this->ipnData['event'];
        $transactionData['email'] = strtolower($this->ipnData['customer']['email']);
        $transactionData['first_name'] = isset($this->ipnData['customer']['first_name']) ? $this->ipnData['customer']['first_name'] : "";
        $transactionData['last_name'] =  isset($this->ipnData['customer']['last_name']) ? $this->ipnData['customer']['last_name'] : "";
        $transactionData['address'] = isset($this->ipnData['customer']['address']) ? $this->ipnData['customer']['address'] : "";
        $encoded = json_encode($this->ipnData);
        $hash = sha1($encoded);
        $transactionData['ipn_data'] = $encoded;
        $transactionData['trans_hash'] = $hash;

        errorLog("TC transaction: ".json_encode($transactionData), 'DEBUG', __FILE__, __LINE__);

        // get user entry in db
        $sql = "SELECT id FROM users WHERE email LIKE :email";
        $user = $this->pdo->query($sql, [":email" => $transactionData['email']], 1);

        errorLog("User: ".json_encode($user), 'DEBUG', __FILE__, __LINE__);
        $mailviotrans = false;

        //logError("Debug: event ".$this->ipnData['event'], __FILE__, __LINE__);
        switch ($this->ipnData['event']){
            //this is always sent with a new first sale
            case 'order.success';
                $allproducts = $this->pdo->selectDataFromDb('products' , ['*'], [], true);

                $allpurchases = $this->ipnData['purchases'];
                foreach($allpurchases as $k => $purchaseprod){
                    $process = false;$product = false;

                    //check if product for the webhook exists here (TC sends webhook for every sale so also non mailvio related)
                    //important is that product name in TC is exactly same as in our DB!!
                    foreach($allproducts as $row){
                        if(strtolower(trim($row['name'])) == strtolower(trim($purchaseprod))){
                            $process = true;
                            $product = $row;
                            continue;
                        }
                    }

                    if(!$process){
                        //skip purchase if product is not found.
                        continue;
                    }

                    //logError("Debug: its a mailvio product: $purchaseprod ", __FILE__, __LINE__);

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
                        default:
                            $period = "onetime";
                            $subscriptionStatus = 0;
                    }
                    $mailviotrans = true;

                    if($period == "onetime" && !is_numeric($user['id'])){
                        $subject = "Mailvio ERROR: onetime purchase, no user";
                        $message = "Somebody bought a onetime product but does not yet exist in our system and that is not possible.<br />Data:<br />";
                        foreach($transactionData as $k => $val){
                            $message .= "$k = $val";
                        }
                        $message .= "<br /><br />Purchase(s):<br />";
                        foreach($allpurchases as $k => $v){
                            $message .= "$k = $v";
                        }

                        email_to_support($subject, $message, $this->config);
                        continue;
                    }

                    if(!$user || !is_numeric($user['id'])){
                        //create the user
                        $sql = "INSERT INTO users (email, first_name, last_name) VALUES(:email, :fname, :lname)";
                        $params = array(
                            ":email" => $transactionData['email'],
                            ":fname" => $transactionData['first_name'],
                            ":lname" => $transactionData['last_name']
                        );
                        //logError("Debug: users params: \n ".print_r($params,true)." \n", __FILE__, __LINE__);

                        $this->pdo->query($sql,$params);
                        $userid = $this->pdo->lastInsertId();
                        $user = ['id' => $userid]; //to prevent double register in case of multiple purchase

                        //logError("Debug: in between ", __FILE__, __LINE__);

                        // add subscription (can also be onetime product in which case status will be 0)
                        $paymentSubId = $this->ipnData['invoice_id'];
                        if(strpos($paymentSubId,"-") !== false){
                            $paymentSubIdData = explode("-",$paymentSubId);
                            $paymentSubId = $paymentSubIdData[0]; //first part
                        }
                        $dataToInsert = [
                            'user_id' => $userid,
                            'product_id' => $product['id'],
                            'status' => $subscriptionStatus,
                            'period' => $period,
                            'subscription_id' => $paymentSubId
                        ];
                        $expire_date = get_expire_date($period, $this->ipnData);
                        if(!empty($expire_date)) {
                            $dataToInsert['expire_date'] = $expire_date;
                        }
                        $this->pdo->insertDataToDb('subscriptions', $dataToInsert);
                        $subscriptionID = $this->pdo->lastInsertId();

                        // Create account for user in SIB
                        $isAccountCreatedInSIB = $this->createAccountInSIB($userid, $product, $transactionData['email'], $transactionData['first_name'], $transactionData['last_name']);
                        logError("Debug: SIB account created: ".print_r($isAccountCreatedInSIB, true), __FILE__, __LINE__);

                        // if the account was not created in SIB use the old way to register user
                        if ($isAccountCreatedInSIB){
                            // send welcome email to customer
                            try {
                                if (in_array($product['id'], config("mailviounlimproduct"))){
                                    // if Mailvio Unlimited was purchased
                                    if ($product["email_credits"] == 9999999 && $product["max_contacts"] == 9999999){
                                        $this->newUnlimitedCustomerWelcomeEmail($transactionData['email'], $transactionData['first_name'], $isAccountCreatedInSIB);
                                    }
                                    // if Mailvio Unlimited 25K Yearly or Mailvio Unlimited 25K Monthly was purchased
                                    elseif ($product["email_credits"] == 9999999 && $product["max_contacts"] != 9999999){
                                        $this->newUnlimitedContactsCustomerWelcomeEmail($transactionData['email'], $transactionData['first_name'], $isAccountCreatedInSIB);
                                    }
                                }
                                else{
                                    $this->newCustomerWelcomeEmail($transactionData['email'], $transactionData['first_name'], $isAccountCreatedInSIB);
                                }
                            }
                            catch(\Exception $exception){
                                logError("CRITICAL|".__FILE__."|".__LINE__."|Failed to send welcome email for User id: ".$user['id'], __FILE__, __LINE__, $exception);
                            }
                        }
                        else {
                            //send link to register the user and create his SIB account etc
                            try{
                                $registrationLink = $this->generateEncryptedRegistrationLink($transactionData);
                                $r = $this->newCustomerPurchaseEmail($transactionData, $purchaseprod, $registrationLink);
                                logError("DEBUG|".__FILE__."|".__LINE__."| Reg link email sent ".print_r($r, true), __FILE__, __LINE__);
                            }
                            catch(\Exception $exception){
                                logError("CRITICAL|".__FILE__."|".__LINE__."| Failed to send registration email with encrypted link for User id: ".$user['id'], __FILE__, __LINE__, $exception);
                            }
                        }
                    }
                    else{
                        //user already exist so we need to add the product to existing user!
                        $expDate = get_expire_date($period, $this->ipnData);
                        $addSubscription = true;
                        $paymentSubId = $this->ipnData['invoice_id'];
                        if(strpos($paymentSubId,"-") !== false){
                            $paymentSubIdData = explode("-",$paymentSubId);
                            $paymentSubId = $paymentSubIdData[0]; //first part
                        }

                        $sql = "SELECT * FROM subscriptions WHERE  user_id = '".$user["id"]."' AND subscription_id ='".$paymentSubId."' AND status = '1'";
                        $existingSub = $this->pdo->query($sql, [], 1);
                        if(!empty($existingSub)) {
                            $subscriptionId = $existingSub['id'];
                            if(!empty($expDate) && is_numeric($subscriptionId) ){
                                $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId  WHERE id = :id";
                                $this->pdo->query($sql,[":expire_date"=>$expDate, ":id" => $subscriptionId, ":paymentSubId" => $paymentSubId]);
                                // Existing subscription updated so no need to addsubscription again
                                $addSubscription = false;
                                $createTransaction = true;
                            }
                        }
                      if($addSubscription) {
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
                        $subscriptionID = $this->pdo->lastInsertId();
                        logError("DEBUG|".__FILE__."|".__LINE__."|  existing user insert subscription SQL: $sql \nand params: ".print_r($params, true), __FILE__, __LINE__);


                        // update user credits
                        $totalOtSmsCredits = 0; //onetime credits
                        $totalSmsCredits = 0;
                        if($product['period'] == 3 && $product['sms_credits'] > 0){
                            $totalOtSmsCredits = $product['sms_credits'];
                        }

                        if($product['period'] != 3 && $product['sms_credits'] > 0){
                            $totalSmsCredits = $product['sms_credits'];
                        }

                        $totalEmailCredits = 0;
                        $totalOTEmailCredits = 0; //onetime credits
                        if($product['period'] == 3 && $product['email_credits'] > 0){
                            $totalOTEmailCredits = $product['email_credits'];
                        }

                        if($product['period'] != 3 && $product['email_credits'] > 0){
                            $totalEmailCredits = $product['email_credits'];
                        }

                        $sql = "UPDATE user_credits
                        SET email_credits = email_credits + :ecredits,
                            email_ot_credits = email_ot_credits + :otemailcreds,
                            sms_credits = sms_credits + :scredits,
                            sms_ot_credits = sms_ot_credits + :sotsmscreds,
                            max_contacts = :mcontacts,
                            updated_at = NOW()
                        WHERE user_id = :userId";
                        $this->pdo->query($sql, [
                                ":userId" => $user["id"],
                                ":ecredits" => $totalEmailCredits,
                                ":otemailcreds" => $totalOTEmailCredits,
                                ":scredits" => $totalSmsCredits,
                                ":sotsmscreds" => $totalOtSmsCredits,
                                ":mcontacts" => $product["max_contacts"]
                            ]
                        );

                        //if sms credits were set we need to add them to account instantly
                        if($product['sms_credits'] > 0){
                            try{
                                // Create an account in SIB
                                $sendinblue = new Sendinblue(config('sendinblue'));
                                $sendinblue->addCreditsToChildAccount($user['auth_key'], ['sms' => $product['sms_credits']]);
                            }
                            catch (\Exception $exception){
                                logError("CRITICAL|".__FILE__."|".__LINE__."|Error while adding ".$product['sms_credits']." SMS credits to user in Sendinblue via IPN handler. Values from SIB account: {$transactionData['email']}, ".$user['auth_key'], __FILE__, __LINE__, $exception);
                                $errors[] = 'Error system failed to add '.$product['sms_credits'].' SMS credits for an existing user. Error: '.$exception->getMessage();
                            }
                        }
                        $this->existingCustomerPurchaseEmail($transactionData, $purchaseprod);
                      }
                    }
                }
                break;
            case 'order.refund';
                //update data in our db
                if($user){
                    //a refund does not always mean directly that the subscription is ended
                    //$sql = "UPDATE subscriptions SET status='3' WHERE user_id = '".$user['id']."' AND transaction_id = :txn";
                    //$this->pdo->query($sql,[":txn" => $transactionData['txn_id']]);

                    if(strpos($paymentSubId,"-") !== false){
                        $paymentSubIdData = explode("-",$paymentSubId);
                        $paymentSubId = $paymentSubIdData[0]; //first part
                    }

                    //get the product
                    $sql = "SELECT p.* FROM products AS p LEFT JOIN subscriptions AS s ON s.product_id = p.id
                            LEFT JOIN transactions AS t ON t.subscription_id = s.id
                            WHERE t.txn_id = :txnid AND type = 'order.success' LIMIT 1";
                    $product = $this->pdo->query($sql, [":txnid"=>$transactionData['txn_id'] ], 1);

                    if(is_array($product) && !empty($product) ){
                        //2nd method due to data inconsistency - get the product
                        $sql = "SELECT p.* FROM products AS p
                                LEFT JOIN subscriptions AS s ON s.product_id = p.id
                                WHERE s.subscription_id = :subId
                                LIMIT 1";
                        $product = $this->pdo->query($sql, [":subId"=>$paymentSubId], 1);
                    }

                    if(is_array($product) && !empty($product) ){
                        //only if product is found..
                        $sql = "UPDATE user_credits SET email_credits = email_credits - :ecredits, sms_credits = sms_credits - :scredits, updated_at = NOW()  WHERE user_id = :userid";
                        $this->pdo->query($sql,[":userid" =>$user['id'], ":ecredits"=>$product['email_credits'], ":scredits"=>$product['sms_credits'] ]);

                        //get subscription id;
                        $sql = "SELECT id FROM subscriptions WHERE user_id = :userid AND product_id = :prodid LIMIT 1";
                        $res = $this->pdo->query($sql,[":userid"=>$user['id'], ":prodid" => $product['id'] ],1);
                        $subscriptionID = $res['id'];
                        $mailviotrans = true;

                        $sql = "UPDATE subscriptions SET status = '3', updated_at = NOW() WHERE id = '$subscriptionID' ";
                        $this->pdo->query($sql,[]);

                        // remove credits in Sendinblue for this product
                        try{
                            $this->removeAccountCredits($transactionData,$product['email_credits'],$product['sms_credits']);
                        }
                        catch(Exception $exception){
                            logError("CRITICAL|".__FILE__."|".__LINE__."| Failed to remove credits due to REFUND for User id: ".$user['id'], __FILE__, __LINE__, $exception);
                            $subject = "Refund - failed to remove credits";
                            $message = "Hello,<br />System attempted to remove credits for account $custemaildue product refund (".$product['name'].") but stupid API failed again. So please manually remove Email credits: ".$product['email_credits']." and/or SMS credits: ".$product['sms_credits']."<br /><br />Removal can be done via SIB interface.<br />Cheers<br />Your friendly SIB api basher";
                            email_to_support($subject, $message, $this->config);
                        }

                        // send refund confirmation email to customer
                        $this->sendRefundConfirmationMail($purchaseprod, $transactionData);
                    }
                    else{
                        logError("CRITICAL|".__FILE__."|".__LINE__."| Refund but product not found: ".$transactionData['txn_id']." for user id: ".$user['id'], __FILE__, __LINE__);
                    }
                }
                break;

                //is sent for each recurring payment that comes in including the first
            case 'order.subscription_payment';
                if(!$user){
                    //problem it should already be there..
                    errorLog("TC sent order.subscription_payment but user does not exist  ".$transactionData['email']." TXN id:".$transactionData['txn_id'], 'HIGH', __FILE__, __LINE__);
                }
                else{
                    //get subscription id;
                    $transactionData['subscription'] = $this->ipnData['subscription'];
                    $transactionData['amount'] = $this->ipnData['subscription']['amount'] / 100; //we have to overwrite this as normal amount is the amount for when trial started, kinda stupid of TC
                    $paymentSubId = $this->ipnData['invoice_id'];
                    if(strpos($paymentSubId,"-") !== false){
                        $paymentSubIdData = explode("-",$paymentSubId);
                        $paymentSubId = $paymentSubIdData[0]; //first part
                    }
                    errorLog("Subscription payment handling Userid: ".$user['id']." Prodname: ".$transactionData['subscription']['name'], 'DEBUG', __FILE__, __LINE__);

                    $sql = "SELECT s.id,s.period FROM subscriptions AS s
                            LEFT JOIN products AS p ON s.product_id = p.id
                            WHERE s.user_id = :userid AND p.name LIKE :prodname AND s.subscription_id = :paymentSubId LIMIT 1";
                    $res = $this->pdo->query($sql,[":userid"=>$user['id'], ":prodname" => $transactionData['subscription']['name'], ":paymentSubId" => $paymentSubId ],1);

                    if(empty($res)){
                        // Check if user have subscription with product_id, Then update that entry
                        $sql = "SELECT s.id,s.period FROM subscriptions AS s
                                LEFT JOIN products AS p ON s.product_id = p.id
                                WHERE s.user_id = :userid AND p.name LIKE :prodname LIMIT 1";
                        $res = $this->pdo->query($sql,[":userid"=>$user['id'], ":prodname" => $transactionData['subscription']['name']],1);
                        // We can't find valid subscription entry
                        if(empty($res)){
                            logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription for subscription_payment IPN :".json_encode($this->ipnData), __FILE__, __LINE__);
                            break;
                        }
                    }
                    errorLog("SQL: $sql with prodname: ".$transactionData['subscription']['name']." result: ".json_encode($res), 'DEBUG', __FILE__, __LINE__);
                    $subscriptionID = $res['id'];

                    if(!is_numeric($subscriptionID) || !isset($res['period']) ){
                        errorLog("Failed to retrieve subscription for this user!", 'CRITICAL', __FILE__, __LINE__);
                    }

                    $expireDate = get_expire_date($res['period'], $this->ipnData);
                    if(!empty($expireDate)){
                        $paymentSubId = $this->ipnData['invoice_id'];
                        $sql = "UPDATE subscriptions SET expire_date = :expire_date , subscription_id = :paymentSubId WHERE id = :id";
                        $this->pdo->query($sql,[":expire_date"=>$expireDate, ":id" => $subscriptionID, ":paymentSubId" => $paymentSubId]);
                    }
                    else{
                        errorLog("Did not update expire date for the user! Expire date: |$expireDate| ", 'CRITICAL', __FILE__, __LINE__);
                    }
                    $mailviotrans = true;

                    //we don't need to do anything further here
                    //credits are set 1st of the month via cron for the product period
                    //we could send payment confirmation email but atm we are not

                    /*
                    //IF it is first payment we should not do anything here
                    $sql = "SELECT t.id FROM transactions AS t LEFT JOIN subscriptions AS s ON t.subscription_id = s.id WHERE s.user_id = :userid AND t.type = 'order.subscription_payment' ";
                    $firsttimecheck = $this->pdo->query($sql,["userid"=>$user['id']],1);
                    if($firsttimecheck){
                        //credits are set first of the month per period so NOT here

                        // send recurring payment email to customer
                        $this->sendRecurringPaymentMail($transactionData , $product['limit']);
                    }
                    */
                }
                break;

            case 'order.subscription_cancelled';
                if($user){
                    $paymentSubId = $this->ipnData['invoice_id'];
                    if(strpos($paymentSubId,"-") !== false){
                        $paymentSubIdData = explode("-",$paymentSubId);
                        $paymentSubId = $paymentSubIdData[0]; //first part
                    }

                    //get the product
                    $sql = "SELECT p.* FROM products AS p LEFT JOIN subscriptions AS s ON s.product_id = p.id
                            LEFT JOIN transactions AS t ON t.subscription_id = s.id
                            WHERE t.txn_id = :txnid AND type = 'order.success' LIMIT 1";
                    $product = $this->pdo->query($sql, [":txnid"=>$transactionData['txn_id'] ], 1);

                    if(is_array($product) && !empty($product) ){
                        //2nd method due to data inconsistency - get the product
                        $sql = "SELECT p.* FROM products AS p
                                LEFT JOIN subscriptions AS s ON s.product_id = p.id
                                WHERE s.subscription_id = :subId
                                LIMIT 1";
                        $product = $this->pdo->query($sql, [":subId"=>$paymentSubId], 1);
                    }

                    if(is_array($product) && !empty($product) ){
                        $mailviotrans = true;
                        $sql = "UPDATE subscriptions SET status = '0', updated_at = NOW() WHERE user_id = :userid AND product_id = :prodid ";
                        $this->pdo->query($sql,[":userid"=>$user['id'], ":prodid" => $product['id'] ]);

                        //get subscription id for transaction insert
                        $sql = "SELECT id FROM subscriptions WHERE user_id = :userid AND product_id = :prodid AND subscription_id = :paymentSubId LIMIT 1";
                        $res = $this->pdo->query($sql,[":userid"=>$user['id'], ":prodid" => $product['id'], ":paymentSubId" => $paymentSubId ],1);
                        if(empty($res)){
                            logError("CRITICAL|".__FILE__."|".__LINE__."|Could not find subscription for subscription_cancelled IPN :".json_encode($this->ipnData), __FILE__, __LINE__);
                            break;
                        }
                        $subscriptionID = $res['id'];

                        //check if user still has any active sub
                        $sql = "SELECT id FROM subscriptions WHERE status ='1' AND user_id = :userid";
                        $chk = $this->pdo->query($sql,[":userid"=>$user['id']],2);

                        if(count($chk) < 1){
                            // send cancel subscription confirmation email to customer
                            try{
                                $this->sendCancelSubscriptionConfirmationMail($transactionData);
                            }
                            catch(Exception $exception){
                                errorLog("Failed to find subscription for the subscription cancell IPN! ".json_encode($transactionData)." Error: ".$exception->getMessage(), 'CRITICAL', __FILE__, __LINE__);
                            }
                        }
                    }
                    else{
                        errorLog("Failed to find subscription for the subscription cancell IPN! ".json_encode($transactionData), 'HIGH', __FILE__, __LINE__);
                    }
                }
                else{
                    //user not found
                    errorLog("Could not find user for cancel subscription handling! ".json_encode($transactionData), 'HIGH', __FILE__, __LINE__);
                }
                break;
        }

        if($mailviotrans){
            errorLog("Mailvio transaction creation: ".json_encode($transactionData), 'DEBUG', __FILE__, __LINE__);

            // create a transaction entry in db IF a mailvio sale was done
            $sql = "INSERT INTO transactions (subscription_id, txn_id, type, amount, currency, gateway, ipn_data, buyer_email, buyer_fname, buyer_lname, trans_hash)
                    VALUES(:subid, :txnid, :type, :amount, :curr, :gateway, :ipn, :bmail, :fname, :lname, :hash)";
            $params = array(
                ":subid" => $subscriptionID,
                ":txnid" => $transactionData['txn_id'],
                ":type" => $transactionData['type'],
                ":amount" => $transactionData['amount'] ,
                ":curr" => $transactionData['currency'],
                ":gateway" => $transactionData['gateway'],
                ":ipn" => $transactionData['ipn_data'],
                ":bmail" => $transactionData['email'],
                ":fname" => $transactionData['first_name'],
                ":lname" => $transactionData['last_name'],
                ":hash" => $transactionData['trans_hash']
            );
            //logError("DEBUG|".__FILE__."|".__LINE__."|Debug: transaction data: \n".print_r($params,true)." \n ", __FILE__, __LINE__);

            $this->pdo->query($sql,$params);
            errorLog("Mailvio transaction done", 'DEBUG', __FILE__, __LINE__);
            //logError("DEBUG|".__FILE__."|".__LINE__."|Debug: transaction created", __FILE__, __LINE__);
        }

        //logError("DEBUG|".__FILE__."|".__LINE__."|Debug: IPN processed", __FILE__, __LINE__);
        response('IPN was processed successfully' , 200);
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
    //logError("DEBUG|".__FILE__."|".__LINE__."| IPN start ".print_r($getInputData,true)."\n", __FILE__, __LINE__);
    if ($getInputData){
        if (count($getInputData)){
            $thrivecartHandlerInstance = new ThrivecartIPNHandler($getInputData);
            $thrivecartHandlerInstance->validate();
            $thrivecartHandlerInstance->verify();
            $thrivecartHandlerInstance->handle();
        }
    }
}
