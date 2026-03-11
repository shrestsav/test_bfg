<?php
namespace app\ipn;

error_reporting(E_ALL);

require_once "PayKickStart.php";
require_once "BaseIPNHandler.php";
require_once '../vendor/autoload.php';

use Pheanstalk\Pheanstalk;

class PaykickstartIPNHandler extends BaseIPNHandler
{
    private $ipnData;
    private $pksSecret;

    /**
     * PaykickstartIPNHandler constructor.
     * @param $ipnData
     */
    public function __construct($ipnData)
    {
        parent::__construct();

        $this->ipnData = $ipnData;
        $this->pksSecret = config("pks_secret");
    }


    /**
     * Method to verify if IPN is from Paykickstart
     *
     * @return bool true if all good and false if not
     */
    public function verify()
    {
        $isIpnValid = PayKickStart::isValidIpn($this->ipnData, $this->pksSecret);

        if ($isIpnValid == false) return false;

        return true;
    }

    /**
     *  Method to validate the input
     *
     * @return  bool true if all good and false if not
     */
    public function validate()
    {
        $keys = array(
            "event",
            "mode",
            "amount",
            "buyer_first_name",
            "buyer_last_name",
            "buyer_email",
            "transaction_id",
            "transaction_time",
            "product_id",
            "product_name",
            "verification_code",
            "hash"
        );

        foreach ($keys as $key) {
            if (!isset($this->ipnData[$key])) {
                debugLog("Debug: IPN not validated missing: {$key} complete: ".print_r($this->ipnData, true),__FILE__, __LINE__);
                return false;
            }
        }

        return true;
    }

    /**
     *  Method to check if transaction already exists. Returns TRUE if it does. And FALSE if it doesn't
     *
     * @return  bool true if transaction exists; false if it doesnt
     */
    public function CheckDoubleTransaction(){
        if ($this->checkIfTransactionExists($this->ipnData)) {
            return true;
        }
        else {
            return false;
        }
    }

}

// call main function to verify , validate and handle the Paykickstart request
checkInputAndRunHandler();

/**
 * Function that checks input and runs handler.
 */
function checkInputAndRunHandler(){
    $getInputData = $_POST;

    if (count($getInputData)){
        $paykickstartHandlerInstance = new PaykickstartIPNHandler($getInputData);

        if($paykickstartHandlerInstance->validate() == false){
            debugLog("Debug: Missing PKS IPN data / or Double IPN: ".json_encode($getInputData), __FILE__, __LINE__);
            response('Missing values in IPN data', 200);
        }

        if($paykickstartHandlerInstance->verify()){
            // check for double transaction
            if($paykickstartHandlerInstance->CheckDoubleTransaction() === true){
                response('Already processed', 200); //we need to give 200 here so that payment platform is aware all is good already
            }

            //to not clog up the queue (3 jobs for 1 purchase) we are gonna ignore this one.. (we can't ignore subscription-payment as we do need the following onces)
            if($getInputData['event'] == "subscription-created" || $getInputData['event'] == "subscription-trial-start" || $getInputData['event'] == "cart.abandoned"){
                response('Ignoring for our sanity', 200); //we need to give 200 here so that payment platform is aware all is good already
            }

            $pheanstalk = Pheanstalk::create(config('beanstalkd_host'), config('beanstalkd_port'));
            $jobdata = array('platform' => 'pks', 'data' => $getInputData);
            if($pheanstalk->useTube('mailvioIPN')->put(json_encode($jobdata)) ){
                //debugLog("Debug: queue job created for processing ".json_encode($getInputData), __FILE__, __LINE__);
                response('IPN job created'); //creates 200 response
            }
            else{
                errorLog('Failed to create a IPN queue job! This IPN needs to be handled manually: '.json_encode($getInputData), 'CRITICAL', __FILE__, __LINE__);
                $message = "Hey support<br />IPN script failed to create a queue job for IPN processing. That means it needs to be processed manually.<br /><br />Here is all IPN data<br />".print_r($getInputData,true);
                email_to_support('Critical: IPN failed to process', $message, false);
                response('Failed to create queue job', 400);
            }
            //$paykickstartHandlerInstance->handle(); //then handle the rest including the slow SIB calls - old way of handling
        }
        else{
            debugLog("Debug: Invalid PKS IPN ".json_encode($getInputData), __FILE__, __LINE__);
            response('Invalid signature', 400);
        }
    }
}
