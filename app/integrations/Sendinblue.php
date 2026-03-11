<?php
namespace app\integrations;
use Cake\Database\Exception;

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Database.php';

/**
* Sendinblue SDK v0.2
* SDK to communicate with Sendinblue API
*
* @author Veeru
* @author Steven van der Peijl
*
**/
class Sendinblue
{
    /**
     * @var string
     */
    protected $api_key;
    /**
     * @var string
     */
    protected $base_url = 'https://api.sendinblue.com/v3/';

    /**
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @param string $api_key Sendinblue api_key. Obligatory
    */
    public function __construct($api_key){
        $this->api_key = $api_key;
    }

    /**
    * Get your contacts
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @param string $date Timestamp string. Obligatory
    * @param int $listId List id. Obligatory
    * @throws \Exception
    * @return array API response
    **/
    public function getContactsByList($listId, $date){
        /* We are using this method to integrate zapier app.
        *  To get the contacts added in last 10 minutes.
        *  So the date we pass will be only 10 minutes old.
        *  Normally there will be at most 10 entrie, and will be executing one api call.
        *  */
        $responseData =[];
        $limit = 50;
        $start = 0;
        while (true) {
            $response = $this->request($this->base_url . "contacts/lists/".$listId."/contacts?modifiedSince=".$date."&limit=".$limit."&offset=".$start, 'GET');
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            $responseData =  array_merge($responseData, $response['apiresponse']['contacts']);
            if($response['apiresponse']['count'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
            break;
        }
        $responseData = array_unique($responseData, SORT_REGULAR);
        return $responseData;
    }

    /**
    * Get ALL contacts for a user
    * @author Steven <steven@kvsocial.com>
    * @access public
    * @throws \Exception
    * @return array API response
    **/
    public function getAllContacts(){
        $responseData =[];
        $limit = 1;
        $start = 0;
        $response = $this->request($this->base_url . "contacts?limit=".$limit."&offset=".$start, 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        $nrOfContacts = $response['apiresponse']['count'];
        if(!is_numeric($nrOfContacts)){
            throw new \Exception(__LINE__.' Number of contacts is not a number. Nr of Contacts: '.print_r($nrOfContacts,true)."\n");
        }
        return $nrOfContacts;
    }


    /**
    * Get your lists
    * We are using this method to integrate zapier app.
    *  To get the lists.
    *  Maximum limit in the api is 50, So we need to get the full lists here
    *
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception
    * @return array API response
    **/
    public function getLists(){
        $responseData =[];
        $limit = 50;
        $start = 0;
        while (true) {
            $response = $this->request($this->base_url . "contacts/lists?limit=".$limit."&offset=".$start, 'GET');
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            $responseData =  array_merge($responseData, $response['apiresponse']['lists']);
            if($response['apiresponse']['count'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
        }
        $responseData = array_unique($responseData, SORT_REGULAR);
        return $responseData;
    }

    /**
    * createChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception Missing input argument | API execution error
    * @param array $data array with keys email, firstName, lastName, companyName and password
    * @return array api response
    **/
    public function createChildAccount($data){
        if (!isset($data['email']) ||
            !isset($data['firstName']) ||
            !isset($data['lastName']) ||
            !isset($data['companyName']) ||
            !isset($data['password'])
        ){
            throw new \Exception("Missing input arguments");
        }

        $response = $this->request( $this->base_url . "reseller/children", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in create child API call. Response: \n'.print_r($response, true));
        }

        //logError("Debug: createChildAccount \n |".print_r($response, true)."| \n", __FILE__, __LINE__);


        return $response['apiresponse'];
    }

    /**
    * getChildAccountData
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception
    * @param string $child_api_key child account api_key
    * @return array response from API
    **/
    public function getChildAccountData($child_api_key){
        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * deleteChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception
    * @param string $child_api_key child account api_key
    * @return array response from api
    **/
    public function deleteChildAccount($child_api_key){
        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}", 'DELETE');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * updateChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception
    *
    * @param string $child_api_key child account api_key
    * @param array $data array should have one of the keys email, firstName, lastName, companyName or password
    * @return array Will return array reply from API
    **/
    public function updateChildAccount($child_api_key, $data){
        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}", 'PUT', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
     * Update child account activation statuses
     *
     * @param $child_api_key
     * @param $data
     *
     * @throws \Exception
     * @author Davit Okhikyan <davit@kvsocial.com>
     *
     * @return mixed
     */
    public function updateChildAccountActivationStatus($child_api_key, $data){
        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}/accountStatus" , 'PUT', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response));
        }

        return $response['apiresponse'];
    }

    /**
    * addCreditsToChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param string $child_api_key child account api_key
    * @param array $data array should have one of the keys email or sms, these should be integer
    * @return string Will have json string returned from api
    **/
    public function addCreditsToChildAccount($child_api_key, $data){
        if(!isset($data['sms']) && !isset($data['email'])){
            throw new \Exception('Either sms or email key should be there in data');
        }

        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}/credits/add", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        return $response['apiresponse'];
    }

    /**
    * Method used to add contact
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param array $data array should have  key email
    * @return string Will have json string returned from api
    **/
    public function addContact($data){
        if(!isset($data['email'])){
            throw new \Exception('Email key should be there in data');
        }
        // Check if email already exist
        $response = $this->request($this->base_url . "contacts/".$data['email'], 'GET', []);
        if($response['status'] == 'ok'){
            // Update email with listId
            $responseUpdate = $this->request($this->base_url . "contacts/".$data['email'], 'PUT', $data);
            if($responseUpdate['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($responseUpdate)."\n");
            }
            return $response['apiresponse'];
        }
        $response = $this->request($this->base_url . "contacts", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        return $response['apiresponse'];
    }
    /**
    * Method used to delete contact
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param array $data array should have  key email
    * @return string Will have json string returned from api
    **/
    public function deleteContact($data){
        if(!isset($data['email'])){
            throw new \Exception('Email key should be there in data');
        }
        $response = $this->request($this->base_url . "contacts/".$data['email'], 'DELETE', []);
        if($response['status'] == 'ok'){
            return $response['apiresponse'];
        }
        //Already deleted
        elseif ($response['status'] == 'error' && $response['apiresponse']['code'] == 'document_not_found') {
            return $response['apiresponse'];
        }
        throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
    }

    /**
    * Method used to delete contacts from a list
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param array $data array should have  key emails
    * @return string Will have json string returned from api
    **/
    public function deleteContactFromList($data, $list_id){
        if(!isset($data['emails'])){
            throw new \Exception('Data missing');
        }
        $response = $this->request($this->base_url . "contacts/lists/".$list_id."/contacts/remove", 'POST', $data);
        if($response['status'] == 'ok'){
            return $response['apiresponse'];
        }
        //Already deleted
        elseif ($response['status'] == 'error' && $response['apiresponse']['message'] == 'Contact already removed from list and/or does not exist') {
            return $response['apiresponse'];
        }
        throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
    }

    /**
    * removeCreditsToChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param string $child_api_key child account api_key
    * @param array $data array should have one of the keys email or sms, these should be integer
    *
    * @return string Will have json string returned from api
    **/
    public function removeCreditsToChildAccount($child_api_key, $data){
        if(!isset($data['sms']) && !isset($data['email'])){
            throw new \Exception('Either sms or email key should be there in data');
        }

        if(isset($data['sms']) && $data['sms'] < 1) unset($data['sms']);
        if(isset($data['email']) && $data['email'] < 1) unset($data['email']);

        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}/credits/remove", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /*
    * This method is to SET a child account with a number of $credits
    * NOTE; due to limitations of SIB API this requires 2 API call and thus is slow!
    *
    * @access public
    * @author Steven <steven@kvsocial.com>
    * @param string $child_api_key API auth key from child account
    * @param int $emailcedits OPTIONAL number of email credits that should be set
    * @param int $smscredits OPTIONAL number of sms credits to should be set
    * @throw Exception with API error bubbled up from other methods.
    * @return boolean true if all good, false if not.
    */
    public function setCreditsforChildAccount($child_api_key, $emailcredits = false, $smscredits = false, $currcredits = array() ){
        if($emailcredits == false && $smscredits == false) return false; //why even bother?

        $getcreditdata = true;
        if(isset($currcredits['credits'])){
            if(is_numeric($currcredits['credits']['emailCredits']) && is_numeric($currcredits['credits']['smsCredits']) ){
                $getcreditdata = false;
                $currentEmailCredits = $currcredits['credits']['emailCredits'];
                $currentSMSCredits = $accountdata['credits']['smsCredits'];
            }
        }

        if($getcreditdata){
            $accountdata = $this->getChildAccountData($child_api_key);
            sleep(1);

            if(!$accountdata['credits']){
                throw new \Exception('Failed to retrieve account data for account '.__LINE__);
            }

            $currentEmailCredits = $accountdata['credits']['emailCredits'];
            $currentSMSCredits = $accountdata['credits']['smsCredits'];
        }

        if($emailcredits == $currentEmailCredits && $smscredits == $currentSMSCredits){
            //all is good already
            return true;
        }
        if($emailcredits == $currentEmailCredits){
            $emailcredits = false;
        }
        if($smscredits == $currentSMSCredits){
            $smscredits = false;
        }

        if($emailcredits != false && $smscredits != false){
            //we can save 1 API call by doing some math.

            if($emailcredits > $currentEmailCredits && $smscredits > $currentSMSCredits){
                //add credits
                $addEmailCredits = $emailcredits - $currentEmailCredits;
                $addEmailCredits = round($addEmailCredits);
                $addSMSCredits = $smscredits - $currentSMSCredits;
                $this->addCreditsToChildAccount($child_api_key, ['email' => $addEmailCredits, 'sms' => $addSMSCredits]);
            }
            elseif($emailcredits < $currentEmailCredits && $smscredits < $currentSMSCredits){
                //remove credits
                $removeEmailCredits = $currentEmailCredits - $emailcredits;
                $removeEmailCredits = round($removeEmailCredits);
                $removeSMSCredits = $currentSMSCredits - $smscredits;
                $this->removeCreditsToChildAccount($child_api_key, ['email' => $removeEmailCredits, 'sms' => $removeSMSCredits]);
            }
            else{
                //mixed adding / removing .. ugh pain in the ass
                //better off to just set both to zero and then add to set
                $this->removeCreditsToChildAccount($child_api_key, ['email' => $currentEmailCredits, 'sms' => $currentSMSCredits]); //set to zero
                sleep(1);
                //then setting them:
                $this->addCreditsToChildAccount($child_api_key, ['email' => $emailcredits, 'sms' => $smscredits]);
            }
            return true;
        }
        elseif($emailcredits != false){
            if($emailcredits > $currentEmailCredits){
                //add credits
                $addEmailCredits = $emailcredits - $currentEmailCredits;
                $this->addCreditsToChildAccount($child_api_key, ['email' => $addEmailCredits]);
            }
            else{
                //remove credits
                $removeEmailCredits = $currentEmailCredits - $emailcredits;
                $this->removeCreditsToChildAccount($child_api_key, ['email' => $removeEmailCredits]);
            }
            return true;
        }
        elseif($smscredits != false){
            if($smscredits > $currentSMSCredits){
                //add credits
                $addSMSCredits = $smscredits - $currentSMSCredits;
                $this->addCreditsToChildAccount($child_api_key, ['sms' => $addSMSCredits]);
            }
            elseif($smscredits < $currentSMSCredits){
                //remove credits
                $removeSMSCredits = $currentSMSCredits - $smscredits;
                $this->removeCreditsToChildAccount($child_api_key, ['sms' => $removeSMSCredits]);
            }
            return true;
        }
        else{
            //you have to at least set one...
            return false;
        }
    }

    /**
    * associateIpToChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception
    * @param string $child_api_key child account api_key
    * @param array $data array should have key ip
    * @return string Will have json string returned from api
    **/
    public function associateIpToChildAccount($child_api_key, $data){
        if(empty($data['ip'])){
            throw new \Exception('Please provide a ip.');
        }

        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}/ips/associate", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * dissociateIpToChildAccount
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param string $child_api_key child account api_key
    * @param array $data array should have key ip
    * @return string Will have json string returned from api
    **/
    public function dissociateIpToChildAccount($child_api_key, $data){
        if(empty($data['ip'])){
            throw new \Exception('Please provide a ip in data.');
        }

        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}/ips/dissociate", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
     * createDomain
     * @author Davit okhikyan <davit@kvsocial.com>
     *
     * @throws \Exception
     * @param string $child_api_key child account api_key
     * @param array $data array should have key domain
     *
     * @return string Will have data returned from api
     **/
    public function createDomain($child_api_key, $data){
        if(empty($data['domain'])){
            throw new \Exception('Please provide a domain in data.');
        }

        $response = $this->request($this->base_url . "reseller/children/{$child_api_key}/domains", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * getAllSMTPActivity
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @throws \Exception
    * @param array $data array can have keys limit, offset, startDate ( of format YYYY-MM-DD), endDate ( of format YYYY-MM-DD), days (integer), email ( filter emails), event, tags, messageId and templateId
    * @return array API response
    **/
    public function getAllSMTPActivity($data){
        if(empty($data['limit'])){
            throw new \Exception('Please provide a limit data.');
        }

        $response = $this->request($this->base_url . "smtp/statistics/events", 'GET', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
     * Get SMTP aggregate activity per range of days
     *
     * @param int $nrOfDays
     * @throws \Exception
     * @return array API response
     */
    public function getSmtpActivityForPeriod($nrOfDays = 1){
        $response = $this->request($this->base_url . "smtp/statistics/aggregatedReport?days={$nrOfDays}", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        if(isset($response['apiresponse'])){
            $response['apiresponse']['kyvio-debug'] = $this->base_url . "smtp/statistics/aggregatedReport?days={$nrOfDays}";
        }

        return $response['apiresponse'];
    }

    /**
    * This method retrieves campaign stats based on start and end data created based on # of days since today (default)
    * or based on a set date via the optional $startdate variable. Note that API response will generate error if either begin or end date
    * is in the future.
    * getCampaignStats(1); // means get Campaign stats from yesterday
    *
    *@param $nrofdays INT a positive number that indicates how many days counted back in time from now or optionally $startdate
    *@param $startdate STRING OPTIONAL a normal php datetime that indicates from which date we count backwards to obtain stats. If not set today is used
    *
    *@return array API response see: https://developers.sendinblue.com/reference#getemailcampaigns-1
    */
    public function getCampaignStats($nrofdays, $startdate = false){
        $nrofdays = $nrofdays - 1; //to make it more usable.

        if($startdate != false) $dt = new DateTime($startdate);
        else $dt = new \DateTime('yesterday');
        $dt->setTimeZone(new \DateTimeZone('UTC'));
        $end = $dt->format('Y-m-d\T23:59:59\Z');

        $dt->sub(new \DateInterval('P'.$nrofdays.'D'));
        $begin = $dt->format('Y-m-d\T00:00:00\Z');

        $response = $this->request($this->base_url . "emailCampaigns?status=sent&startDate=".urlencode($begin)."&endDate=".urlencode($end)."&limit=1000&offset=0", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        //logError("Request: ".$this->base_url . "/emailCampaigns?status=sent&startDate=".urlencode($begin)."&endDate=".urlencode($end)."&limit=1000&offset=0", __FILE__, __LINE__);
        //logError("Response: \n".print_r($response,true)."\n", __FILE__, __LINE__);
        if(isset($response['apiresponse'])){
            $response['apiresponse']['kyvio-debug'] = $this->base_url . "emailCampaigns?status=sent&startDate=".urlencode($begin)."&endDate=".urlencode($end)."&limit=1000&offset=0";
        }


        return $response['apiresponse'];
    }

    /**
     * Get Sms aggregate activity per range of days
     *
     * @param int $nrOfDays
     * @return array API response
     * @throws \Exception
     */
    public function getSmsActivityForPeriod($nrOfDays = 1){
        $response = $this->request($this->base_url . "transactionalSMS/statistics/aggregatedReport?days={$nrOfDays}", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. Response '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * Get your account informations, plans and credits details
    * @author Veeru <veeru@instasuite.com>
    * @access public
    * @throws \Exception
    * @return array API response
    **/
    public function getAccountInfo(){
        $response = $this->request($this->base_url . "account", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * Get all senders associated to a child account
    *
    * @author Steven
    * @access public
    * @throws \Exception in case of API error
    * @return array API response
    **/
    public function getAccountSenders(){
        $response = $this->request($this->base_url . "senders", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. Response '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * Update a sender details. Must be used with the Child account API key
    *
    * @author Steven
    * @access public
    * @throws \Exception in case of API error
    * @param $senderid int sender ID from the SIB api
    * @param $data array Data array must have keys: ['name' => '' ,'email' => '','ips' => ['ip' => '','domain' => '','weight' => '100'] ]
    * @return array API response
    **/
    public function updateSender($senderid, $data){
        $keys = ['name','email','ips'];
        $subkeys = ['ip','domain','weight'];

        foreach($keys as $k){
            if(!isset($data[$k])){
                throw new \Exception(__LINE__.' Missing data key: '.$k);
            }
        }

        foreach($subkeys as $k){
            if(!isset($data['ips'][$k])){
                throw new \Exception(__LINE__.' Missing data sub-key: '.$k);
            }
        }

        $response = $this->request($this->base_url . "senders/$senderid", 'PUT', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    public function deleteSender($senderid){
        $response = $this->request($this->base_url . "senders/$senderid", 'DELETE');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. Response '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
     * createSender
     * @author Davit okhikyan <davit@kvsocial.com>
     * @throws \Exception
     * @param array $data array With sender data ['email' => ,'name' => ,'ip' =>, 'ipdomain' => ]
     * @return array API response
     **/
    public function createSender($data){
        if (!isset($data['email']) ||
            !isset($data['name']) ||
            !isset($data['ip']) ||
            !isset($data['ipdomain'])
        ){
            throw new \Exception("Missing input arguments");
        }

        // prepare post body data
        $data['ips'][] = [
            'ip' => $data['ip'],
            'domain' => $data['ipdomain'],
            'weight' => 100
        ];

        unset($data['ip']);
        unset($data['ipdomain']);

        $response = $this->request( $this->base_url . "senders", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
     * getAccountDedicatedIps
     * @author Davit okhikyan <davit@kvsocial.com>
     * @throws \Exception
     * @return array Will have data returned from api
     **/
    public function getAccountDedicatedIps(){
        $response = $this->request( $this->base_url . "senders/ips", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    *    Method to send transactional email for Mailvio itself
    *    lets send our own emails with our own software!!!
    *
    * @param string $to email of receiver. Must be one single email
    * @param string $subject the subject of the email
    * @param string $htmlContent the raw HTML content of the email
    * @param string $txtContent OPTIONAL the raw text content of the email
    * @param string $name OPTIONAL the name of the receiver
    * @throws Exception api call error with error message and line nr
    *
    * @return array response array from API
    */
    public function sendTransactionalEmail($to, $subject, $htmlContent, $txtContent = false, $name = false, $bcc = false){
        $recips = array();
        $to = ['email' => $to];
        $recips[] = $to;

        $data = array(
            "sender" => ['email' => 'support@mailvio.com', 'name' => 'Neil Napier - Mailvio'],
            "to" => $recips,
            "htmlContent" => $htmlContent,
            "subject" => $subject,
            'replyTo' => ['email' => 'support@kyvio.com'],
            "headers" => ['sender.ip' =>'77.32.168.141']
        );

        if($txtContent != false && $txtContent != ""){
            $data['textContent'] = $txtContent;
        }

        if($bcc != false && filter_var($bcc, FILTER_VALIDATE_EMAIL)){
            $data['bcc'] = array();
            $data['bcc'][] = ["email" => $bcc];
        }

        $response = $this->request( $this->base_url . "smtp/email", 'POST', $data);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }
    /**
    * This method retrieves campaign
    *
    *@param $startdate STRING  a normal php datetime that indicates from which date we count backwards to obtain stats. If not set today is used
    *
    *@return array API response see: https://developers.sendinblue.com/reference#getemailcampaigns-1
    */
    public function getCampaign($startdate, $status){
        $datetime = new \DateTime('now', new \DateTimeZone('UTC'));
        $end = $datetime->format('Y-m-d\TH:i:s\Z');
        $url = $this->base_url . "emailCampaigns?status=".urlencode($status);
        if(!in_array($status, ['draft', 'suspended', 'archive', 'queued', 'inProcess'])){
            $url .= "&startDate=".urlencode($startdate)."&endDate=".urlencode($end);
        }
        $response = $this->request($url."&limit=1000&offset=0", 'GET');
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        return $response['apiresponse'];
    }


    /**
     * Method to get the SSO token to access Sendinblue
     *
     * It returns a session [token] which will remain valid for a short period of time.
     * A child account will be able to access a white-labeled section by using the following url pattern
     * => https:/email.mydomain.com/login/sso?token=[token]
     *
     * @author Davit Okhikyan <davit@kvsocial.com>
     *
     * @param $childAuthKey
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function getSsoToken($childAuthKey){

        $response = $this->request( $this->base_url . "reseller/children/{$childAuthKey}/auth", 'GET');

        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }

        return $response['apiresponse'];
    }

    /**
    * This method will report blocked Mailvio accounts by SIB to support to either further manually delete this account or to solve the problem with the user
    *
    * @author Steven <steven@kvsocial.com>
    * @access private
    *
    * @param array $dataArr response array as returned by request(..) method
    * @return array Will have json string returned from api
    **/
    private function BlockedAccountNotification($dataArr){
        $apikey = $this->api_key;
        $SIBcode = $dataArr['apiresponse']['code'];
        $SIBmessage = $dataArr['apiresponse']['message'];
        $httpsCode = $dataArr['httpcode'];

        $pdo = new Database();
        $pdo->getConnection();

        $sql = "SELECT id, first_name, last_name, email,  FROM users WHERE auth_key = :authkey";
        $userData = $pdo->query($sql, [":authkey"=> $apikey], 1);

        $subject = "Mailvian SIB blocked account";
        $message = "Hello support
                    <br />The following Mailvio account is blocked in SIB.
                    <br />Code: $SIBcode
                    <br />Message from SIB: $SIBmessage
                    <br />
                    <br />User data:
                    <br />id: ".$userData['id']."
                    <br />Name: ".$userData['first_name']." ".$userData['last_name']."
                    <br />Email: ".$userData['email']."
                    <br />
                    <br />Please take action and contact the user & SIB if needed to resolve the situation asap.
                    This notification is created each time our system rceives this error from SIB API - to stop the notification either solve the issue or remove the user's API key via Mailvio admin.
                    Removing this manually ALSO means you need to put it back when issue is resolved as the account will be excluded from everything.
                    <br />";

        email_to_support($subject, $message, false);

        return true;
    }

    /**
    * request
    * @author Veeru <veeru@instasuite.com>
    * @access public
    *
    * @param string $url api url
    * @param string $method one of the value ['GET', 'DELETE', 'PUT', 'POST']
    * @param array $params array have parameter
    * @return array Will have json string returned from api
    **/
    public function request($url, $method, $params = []){
        $curl = curl_init();
        $data_string = json_encode($params);

        if(strtolower($method) == "get"){
            $header = array(
                'api-key:'.$this->api_key,
                'Content-Type: application/json',
            );
            curl_setopt_array($curl, array(
              CURLOPT_URL => $url,
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => "",
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 90,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => $method,
              CURLOPT_HTTPHEADER => $header
            ));
        }
        else{
            //POST | PUT
            $header = array(
                'api-key:'.$this->api_key,
                'Content-Type: application/json',
                'Content-Length: ' . strlen($data_string)
            );
            curl_setopt_array($curl, array(
              CURLOPT_URL => $url,
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => "",
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 1000,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => $method,
              CURLOPT_HTTPHEADER => $header,
              CURLOPT_POSTFIELDS => $data_string
            ));
        }
        $response = curl_exec($curl);
        $http_status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $err = curl_error($curl);
        curl_close($curl);

        //logError("Debug SIB api call: $url | method: $method \n Header: \n ".print_r($header, true)."\n Data string: $data_string \n\nResponse: ($http_status) \n ".print_r($response, true), __FILE__, __LINE__);

        $return = array();
        if ($err) {
            return [
                'status' => 'error',
                'apiresponse' => array('message' =>$err),
                "httpcode" => $http_status,
                "debug" => "URL: $url | Method: $method | data string: $data_string",
                "header" => $header
            ];
        }
        else {
            $ret = array(
                "status" => 'ok',
                "apiresponse" => json_decode($response, true),
                "httpcode" => $http_status,
                "debug" => "URL: $url | Method: $method | data string: $data_string",
                "header" => $header
            );

            if(isset($response['code'])){
                switch($response['code']){
                    case "permission_denied":
                        $ret['status'] = "error";
                        $this->BlockedAccountNotification($ret);
                        break;
                }
            }
            if($http_status > 399){
                $ret['status'] = "error";
            }

            return $ret;
        }
    }
}
