<?php
namespace app\integrations;
use Cake\Database\Exception;

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Database.php';

/**
 * MPZMail SDK v0.1
 * SDK to communicate with MPZMail API
 *
 * @author Veeru
 *
 *
 */
class MPZMail
{

    /**
     * @var string
     */
    protected $base_url;

    /**
     * @var string
     */
    protected $agency_base_url = 'https://api.mpzmail.com/agency';

    /**
     * @author Veeru <veeru@instasuite.com>
     * @access public
     * @param string $base_url MPZMail api base url. Obligatory
     */
    public function __construct($base_url)
    {
        $this->base_url = $base_url;
    }
    /**
     * Method to get the SSO token to access MPZMail
     *
     * It returns a session [token] which will remain valid for a short period of time.
     * A child account will be able to access a white-labeled section by using the following url pattern
     * => https:/email.mydomain.com/?usertoken=[token]
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $emailAddress String
     * @param $password String
     * @param $mpzAppUrl String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function getSsoToken($emailAddress, $password, $mpzAppUrl)
    {
        if (empty($emailAddress) || empty($password) || empty($mpzAppUrl))
        {
            throw new \Exception("Missing input arguments");
        }
        $data = ['emailAddress' => $emailAddress, 'password' => $password, 'url' => $mpzAppUrl];
        $response = $this->request($this->base_url . "/auth", 'POST', $data);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }
    /**
     * Method to get the SSO token to access MPZMail
     *
     * It returns a session [token] which will remain valid for a short period of time.
     * A child account will be able to access a white-labeled section by using the following url pattern
     * => https:/email.mydomain.com/?usertoken=[token]
     *
     * @param $emailAddress String
     * @param $password String
     * @param $mpzAppUrl String
     *
     * @return array 
     */
    public function getSsoTokenWithErrorResponse($emailAddress, $password, $mpzAppUrl)
    {
        if (empty($emailAddress) || empty($password) || empty($mpzAppUrl))
        {
            throw new \Exception("Missing input arguments");
        }

        $data = ['emailAddress' => $emailAddress, 'password' => $password, 'url' => $mpzAppUrl];
        $response = $this->request($this->base_url . "/auth", 'POST', $data);
        
        return $response;
    }

    /**
     * Create an account in MPZ
     * @author Veeru <veeru@instasuite.com>
     * @access public
     * @throws \Exception Missing input argument | API execution error
     * @param array $data array with keys email, firstName, lastName, url and password
     * @return array api response
     *
     */
    public function createAccount($data)
    {
        if (!isset($data['emailAddress']) || !isset($data['firstName']) || !isset($data['lastName']) || !isset($data['url']) || !isset($data['password']))
        {
            throw new \Exception("Missing input arguments");
        }
        $response = $this->request($this->base_url . "/register", 'POST', $data);
        if ($response['status'] == "error")
        {
            throw new \Exception(json_encode($response));
        }
        return $response['apiresponse'];
    }
    /**
     * Function to update user account
     * @author Veeru <veeru@instasuite.com>
     * @access public
     * @throws \Exception Missing input argument | API execution error
     * @param array $data array with keys email, firstName, lastName, url and password
     * @return array api response
     *
     */
    public function updateAccountFromAdmin($apiKey, $data){
        $response = $this->request($this->base_url . "/accountUser", 'PUT', $data, ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(json_encode($response));
        }
        return $response['apiresponse'];
    }
    /**
     * Reset password for MPZ
     * @author Veeru <veeru@instasuite.com>
     * @access public
     * @throws \Exception Missing input argument | API execution error
     * @param array $data array with keys email, firstName, lastName, url and password
     * @return array api response
     *
     */
    public function resetPassword($apiKey, $newpassword, $userMpzPassword)
    {
        $response = $this->request($this->base_url . "/accountUser", 'PUT', ['currentPassword' => $userMpzPassword, 'password' => $newpassword], ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(json_encode($response));
        }
        return $response['apiresponse'];
    }

    /**
     * Method to approve a Mpz account
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $accountId Int
     * @param $mainUserApiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function approveAccount($accountId, $mainUserApiKey)
    {
        if (!is_numeric($accountId))
        {
            throw new \Exception(__LINE__ . ' Account id should be a number' . "\n");
        }
        if (empty($mainUserApiKey))
        {
            throw new \Exception("mainUserApiKey missing");
        }
        $url = $this->agency_base_url . '/accounts/' . $accountId . "/approve?returnUser=true&returnMaster=true";
        $response = $this->request($url, 'PUT', [], ['x-access-token: ' . $mainUserApiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call to approve user. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
     * Method to get a Mpz account detail
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $accountId Int
     * @param $mainUserApiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function getAccount($accountId, $mainUserApiKey)
    {
        if (!is_numeric($accountId))
        {
            throw new \Exception(__LINE__ . ' Account id should be a number' . "\n");
        }
        if (empty($mainUserApiKey))
        {
            throw new \Exception("mainUserApiKey missing");
        }
        $url = $this->agency_base_url . '/accounts/' . $accountId;
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $mainUserApiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in getting account data. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
     * Method to get a Mpz account detail by api_key
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $apiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function getAccountByApiKey($apiKey)
    {
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        $url = $this->base_url . '/accountMaster';
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in getting account data. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
     * Method to get domains registered
     *
     * @author Utsav <utsav@kvsocial.com>
     *
     * @param $apiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function getDomainsByApiKey($apiKey) {
        if (empty($apiKey) || !is_string($apiKey)) {
            throw new \Exception("Missing apiKey");
        }

        $url = $this->base_url . '/accountMaster/domain';
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $apiKey]);
        
        if ($response['status'] == "error") {
            throw new \Exception(__LINE__ . ' Issue in getting account data. HTTP Code: ' . json_encode($response) . "\n");
        }
        
        return $response['apiresponse'];
    }

    /**
     * Method to update a Mpz account detail
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $accountId Int
     * @param $mainUserApiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function updateAccount($accountId, $mpzAccountData, $mainUserApiKey)
    {
        if (!is_numeric($accountId))
        {
            throw new \Exception(__LINE__ . ' Account id should be a number' . "\n");
        }
        if (empty($mainUserApiKey))
        {
            throw new \Exception("mainUserApiKey missing");
        }
        $url = $this->agency_base_url . '/accounts/' . $accountId;
        $response = $this->request($url, 'PUT', $mpzAccountData, ['x-access-token: ' . $mainUserApiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in updating account api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }
    /**
     * Method to unapprove a Mpz account
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $accountId Int
     * @param $mainUserApiKey String
     * @param $reason String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function unApproveAccount($accountId, $mainUserApiKey, $reason = "Bad sender score")
    {
        if (!is_numeric($accountId))
        {
            throw new \Exception(__LINE__ . ' Account id should be a number' . "\n");
        }
        if (empty($mainUserApiKey))
        {
            throw new \Exception("mainUserApiKey missing");
        }
        $url = $this->agency_base_url . '/accounts/' . $accountId . "/deny?returnUser=true&returnMaster=true";
        $response = $this->request($url, 'PUT', ["reason" => $reason], ['x-access-token: ' . $mainUserApiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call to unapprove user. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
    * method to send transactional email
    *
    * @param $apiKey String
    * @param $data Array 
    *
    * @return array API response see: https://mpzmail.com/apidocs/81
    */
    public function sendTransactionalEmail($apiKey, $data) {
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        if(!is_array($data)){
            throw new \Exception("Invalid params");
        }
        if(empty($data['fromAddress'])){
            throw new \Exception("fromAddress missing");
        } 
        if(empty($data['subject'])){
            throw new \Exception("subject missing");
        }
        if(empty($data['toAddress'])){
            throw new \Exception("toAddress missing");
        }
        if(empty($data['html'])){
            throw new \Exception("html missing");
        }
        if(empty($data['replyAddress'])) {
            throw new \Exception("replyAddress missing");
        }
        if (!filter_var($data['toAddress'], FILTER_VALIDATE_EMAIL)){
            throw new \Exception("Invalid toAddress"); 
        }
        if(!filter_var($data['replyAddress'], FILTER_VALIDATE_EMAIL)) {
            throw new \Exception("Invalid replyAddress");
        }
        $url = $this->base_url . '/transaction';
        $response = $this->request($url, 'POST', $data, ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
     * Method to delete a Mpz account
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $accountId Int
     * @param $mainUserApiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function deleteAccount($accountId, $mainUserApiKey)
    {
        if (!is_numeric($accountId))
        {
            throw new \Exception(__LINE__ . ' Account id should be a number' . "\n");
        }
        if (empty($mainUserApiKey))
        {
            throw new \Exception("mainUserApiKey missing");
        }
        $url = $this->agency_base_url . '/accounts/' . $accountId . "?returnUser=true&returnMaster=true";
        $response = $this->request($url, 'DELETE', [], ['x-access-token: ' . $mainUserApiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call to delete user. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
    * This method retrieves campaign stats based on finished date  based on # of days since today (default)
    * getCampaignStats(1); // means get Campaign stats from yesterday
    *
    * @param $userAuthToken String
    * @param $nrofdays INT a positive number that indicates how many days counted back in time from now 
    *
    *@return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getCampaignStats($userAuthToken, $nrofdays = false){
        if (empty($userAuthToken))
        {
            throw new \Exception("userAuthToken Missing");
        }
        $dt = new \DateTime('today');
        $dt->sub(new \DateInterval('P'.$nrofdays.'D'));
        $finishedDate = $dt->format('Y-m-d\T00:00:00\Z');
        // Only take campaing older than 6 hours
        $maxFinishDate = new \DateTime();
        $maxFinishDate->sub(new \DateInterval("PT6H"));
        $maxFinishDate= $maxFinishDate->format('Y-m-d\TH:i:s\Z');
        $limit = 1000;
        $start = 0;
        $responseData = ['campaigns' => []];
        // Get all data, usig pagination
        while (true) {
            $url = $this->base_url . '/campaign';
            $data = [
                'startRecord' => $start,
                'sortColumn' => 'finishedDate',
                'sortOrder' => 'desc',
                'status' => 'Finished',
                'recordLimit' => $limit
            ];
            $url = $url."?".http_build_query($data);
            $response = $this->request($url, 'GET', [], ['x-access-token: ' . $userAuthToken]);
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            // Get all finished CampaignStats
            if(empty($nrofdays)) {
                $responseData['campaigns'] =  array_merge($responseData['campaigns'], $response['apiresponse']['Campaigns']);
            }
            else {
                foreach ($response['apiresponse']['Campaigns'] as $campaign) {
                    // Return only CampaignStats which are finised in the date period
                    if($campaign['finishedDate'] >= $finishedDate) { 
                        if($campaign['finishedDate'] < $maxFinishDate){
                            $responseData['campaigns'][] =  $campaign;
                        }
                    }
                    else {
                        // If aready passed date period is over, no need to call api again, Break the loop
                        break;
                    }
                }
            }
            if($response['apiresponse']['countTotal'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
        }
        $responseData['kyvio-debug'] = $url;
        return $responseData;
    }

    /**
    * This method retrieves Groups
    *
    * @param $apiKey String
    *
    * @return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getGroupsByApiKey($apiKey){
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        $limit = 1000;
        $start = 0;

        $responseData = [];
        // Get all data, usig pagination
        while (true) {
            $url = $this->base_url . '/group';
            $data = [
                'startRecord' => $start,
                'recordLimit' => $limit,
                'count' => true
            ];
            $url = $url."?".http_build_query($data);
            $response = $this->request($url, 'GET', [], ['x-access-token: ' . $apiKey]);
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            $responseData =  array_merge($responseData, $response['apiresponse']['Groups']);
            if($response['apiresponse']['countTotal'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
        }
        return $responseData;
    }
    
    /**
    * This method add a subscriber to a group
    *
    * @param $apiKey String
    * @param $group_id Integer
    * @param $data Array ['emailArdess' => 'test@tes.com']
    *
    * @return array API response see: https://mpzmail.com/apidocs/24
    */
    public function addSubscriberToGroupByApiKey($apiKey, $group_id, $data){
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        if(!is_numeric($group_id) || !is_array($data)) {
            throw new \Exception("Invalid group_id or invalid data");
        }
        $url = $this->base_url . '/group/'.$group_id.'/subscriber';
        $response = $this->request($url, 'POST', $data, ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
    * This method add a webhook
    *
    * @param $apiKey String
    * @param $group_id Integer
    * @param $hookUrl String
    * @param $eventType String
    *
    * @return array API response see: https://mpzmail.com/apidocs/68
    */
    public function registerWebhook($apiKey, $group_id, $hookUrl, $eventType){
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        if(!is_numeric($group_id)) {
            throw new \Exception("Invalid group_id ");
        }
        $data = [
            'group_id' => $group_id,
            'hookType' => $eventType,
            'webHookUri' => $hookUrl
        ];
        $url = $this->base_url . '/webhook';
        $response = $this->request($url, 'POST', $data, ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }
    /**
    * This method delete webhook 
    *
    * @param $apiKey String
    * @param $id Integer
    *
    * @return array API response see: https://mpzmail.com/apidocs/70
    */
    public function deleteWebhook($apiKey, $id) {
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        if(!is_numeric($id) ) {
            throw new \Exception("Invalid id");
        }
        $url = $this->base_url . '/webhook/'.$id;
        $response = $this->request($url, 'DELETE', [], ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }
    /**
    * Function to get customfields
    *
    * @param $apiKey String
    *
    * @return array API response see: https://mpzmail.com/apidocs/38
    */
    public function getCustomFields($apiKey){
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        $url = $this->base_url . '/customField';
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }
    /**
    * This method delete subscriber from a group
    *
    * @param $apiKey String
    * @param $group_id Integer
    * @param $data Array ['emailArdesses' => 'test@tes.com']
    *
    * @return array API response see: https://mpzmail.com/apidocs/26
    */
    public function deleteSubscriberFromGroupByApiKey($apiKey, $group_id, $data) {
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        if(!is_numeric($group_id) || !is_array($data)) {
            throw new \Exception("Invalid group_id or invalid data");
        }
        $url = $this->base_url . '/group/'.$group_id.'/subscriber';
        $response = $this->request($url, 'DELETE', $data, ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }
    
    /**
    * This method delete subscriber from mpz
    *
    * @param $apiKey String
    * @param $data Array ['emailArdesses' => 'test@tes.com']
    *
    * @return array API response see: https://mpzmail.com/apidocs/94
    */
    public function deleteSubscriberByApiKey($apiKey, $data) {
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        if(!is_array($data)) {
            throw new \Exception("Invalid group_id or invalid data");
        }
        $url = $this->base_url . '/subscriber/bulk';
        $response = $this->request($url, 'DELETE', $data, ['x-access-token: ' . $apiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
    }

    /**
    * Create New Campaign
    *
    * @param string $apiKey apiKey of the user
    * @param array $campaignData campaign Data
    *
    *@return array API response see: https://new.mailvio.com/apidocs/48
    */
    public function createCampaign($apiKey, $campaignData){
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
       
        $url = $this->base_url . '/campaign';

        $response = $this->request($url, 'POST', $campaignData, ['x-access-token: ' . $apiKey]);

        if($response['status'] == "error"){
            throw new \Exception(__LINE__."  Error while executing API $url, Response: " . json_encode($response)."\n");
            exit;
        }
            
        return $response;
    }

    /**
    * Start Campaign
    *
    * @param string $apiKey apiKey of the user
    * @param array $campaignData campaign Data
    *
    *@return array API response see: https://new.mailvio.com/apidocs/51
    */
    public function startCampaign($apiKey, $campaignID) {
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
       
        $url = $this->base_url . "/campaign/$campaignID/start";

        $response = $this->request($url, 'PUT', [], ['x-access-token: ' . $apiKey]);

        if($response['status'] == "error"){
            throw new \Exception(__LINE__."  Error while executing API $url, Response: " . json_encode($response)."\n");
            exit;
        }
            
        return $response;
    }

    /**
    * This method retrieves campaign by apikey
    *
    * @param $apiKey String
    * @param $date String
    * @param $status String
    *
    *@return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getCampaignByApiKey($apiKey, $date, $status = NULL){
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        $limit = 1000;
        $start = 0;

        $responseData = ['campaigns' => []];
        // Get all data, usig pagination
        while (true) {
            $url = $this->base_url . '/campaign';
            $data = [
                'startRecord' => $start,
                'sortColumn' => 'updatedAt',
                'sortOrder' => 'desc',
                'recordLimit' => $limit
            ];
            if(in_array($status, ["Finished", "Draft", "Sending", "Errored", "Paused", "inProcess"])){
                $data['status'] = $status;
            }
            $url = $url."?".http_build_query($data);
            $response = $this->request($url, 'GET', [], ['x-access-token: ' . $apiKey]);
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            foreach ($response['apiresponse']['Campaigns'] as $campaign) {
                // Return only CampaignStats which are lastUpdated in the date period
                if($campaign['lastUpdated'] >= $date) { 
                    $responseData['campaigns'][] =  $campaign;
                }
                else {
                    // If aready passed date period is over, no need to call api again, Break the loop
                    break;
                }
            }
            if($response['apiresponse']['countTotal'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
        }
        return $responseData;
    }
    /**
    * This method retrieves campaign
    *
    * @param $emailAddress String
    * @param $password String
    * @param $mpzAppUrl String
    * @param $date String
    * @param $status String
    *
    *@return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getCampaign($emailAddress, $password, $mpzAppUrl, $date, $status = NULL){
        if (empty($emailAddress) || empty($password) || empty($mpzAppUrl))
        {
            throw new \Exception("Missing input arguments");
        }
        //Get SSO token for user
        $ssoTokenRequest = $this->getSsoToken($emailAddress, $password, $mpzAppUrl);
        $ssoToken = $ssoTokenRequest['token'];
        $limit = 1000;
        $start = 0;

        $responseData = ['campaigns' => []];
        // Get all data, usig pagination
        while (true) {
            $url = $this->base_url . '/campaign';
            $data = [
                'startRecord' => $start,
                'sortColumn' => 'updatedAt',
                'sortOrder' => 'desc',
                'recordLimit' => $limit
            ];
            if(in_array($status, ["Finished", "Draft", "Sending", "Errored", "Paused", "inProcess"])){
                $data['status'] = $status;
            }
            $url = $url."?".http_build_query($data);
            $response = $this->request($url, 'GET', [], ['x-access-token: ' . $ssoToken]);
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            foreach ($response['apiresponse']['Campaigns'] as $campaign) {
                // Return only CampaignStats which are lastUpdated in the date period
                if($campaign['lastUpdated'] >= $date) { 
                    $responseData['campaigns'][] =  $campaign;
                }
                else {
                    // If aready passed date period is over, no need to call api again, Break the loop
                    break;
                }
            }
            if($response['apiresponse']['countTotal'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
        }
        return $responseData;
    }
    /**
    * This method retrieves subscriber by group_id and apikey
    *
    * @param $apiKey String
    * @param $date String
    * @param $group_id Int
    *
    *@return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getSubscriberByGroupAndApiKey($apiKey, $date, $group_id){
        // $group_id = null;
        if (empty($apiKey) || !is_string($apiKey))
        {
            throw new \Exception("Missing apiKey");
        }
        $limit = 1000;
        $start = 0;

        $responseData = ['subscribers' => []];
        // Get all data, usig pagination
        while (true) {
            $url = $this->base_url . '/group/'.$group_id.'/subscriber';
            if(empty($group_id)) {
                $url = $this->base_url . '/subscriber';
            }
            $data = [
                'startRecord' => $start,
                'sortColumn' => 'updatedAt',
                'sortOrder' => 'desc',
                'recordLimit' => $limit
            ];
            $url = $url."?".http_build_query($data);
            $response = $this->request($url, 'GET', [], ['x-access-token: ' . $apiKey]);
            if($response['status'] == "error"){
                throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
                break;
            }
            foreach ($response['apiresponse']['Subscribers'] as $sub) {
                // Return only subscriber which are lastUpdated in the date period
                if( !empty($group_id) && $sub['addedToGroup'] >= $date) { 
                    $responseData['subscribers'][] =  $sub;
                }
                elseif( !empty($sub['updatedAt']) && $sub['updatedAt'] >= $date) {
                    $responseData['subscribers'][] =  $sub;
                }
                else {
                    // If aready passed date period is over, no need to call api again, Break the loop
                    break;
                }
            }
            if($response['apiresponse']['count'] <= $limit+$start){
                break;
            }
            $start = $start+$limit;
        }
        return $responseData;
    }
    
    /**
    * This method retrieves campaign details based on campid
    *
    * @param $campaignId Integer
    * @param $userAuthToken String
    *
    *@return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getCampaignDetails($campaignId, $userAuthToken){
        if (!is_numeric($campaignId))
        {
            throw new \Exception(__LINE__ . ' campaignId should be a number' . "\n");
        }
        if (empty($userAuthToken) )
        {
            throw new \Exception("userAuthToken Missing");
        }
        $url = $this->base_url . '/campaign/'.$campaignId;
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $userAuthToken]);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        return $response['apiresponse'];
    }

    /**
    * This method retrieves campaign stats details based on campaign ID
    *
    * @param $campaignId Integer
    * @param $userAuthToken String
    *
    * @return array API response see: https://mpzmail.com/apidocs/42
    */
    public function getCampaignStatsByID($campaignId, $userAuthToken){
        if (!is_numeric($campaignId)) {
            throw new \Exception(__LINE__ . ' campaignId should be a number' . "\n");
        }

        if (empty($userAuthToken)) {
            throw new \Exception(__LINE__ . " userAuthToken Missing");
        }

        $url = $this->base_url . '/campaign/' . $campaignId . '/stats';
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $userAuthToken]);

        if ($response['status'] == "error") {
            throw new \Exception(__LINE__ . ' Issue in api call. HTTP Code: ' . json_encode($response) . "\n");
        }
        
        return $response['apiresponse'];
    }

    /**
    * This method retrieves campaign junk details based on campid
    *
    * @param $campaignId Integer
    * @param $userAuthToken String
    *
    *@return array API response see: https://mpzmail.com/apidocs/108
    */
    public function getCampaignJunkDetails($campaignId, $userAuthToken){
        if (!is_numeric($campaignId))
        {
            throw new \Exception(__LINE__ . ' campaignId should be a number' . "\n");
        }
        if (empty($userAuthToken))
        {
            throw new \Exception("userAuthToken Missing");
        }
        $url = $this->base_url . '/campaign/'.$campaignId.'/stats/junk';
        $response = $this->request($url, 'GET', [], ['x-access-token: ' . $userAuthToken]);
        if($response['status'] == "error"){
            throw new \Exception(__LINE__.' Issue in api call. HTTP Code: '.json_encode($response)."\n");
        }
        return $response['apiresponse'];
    }

    /**
     * Method to accosiate a mail server ip pool to asn account
     *
     * @author Veeru <veeru@kvsocial.com>
     *
     * @param $accountId Int
     * @param $ipPoolId Int
     * @param $mainUserApiKey String
     *
     * @throws \Exception
     *
     * @return mixed
     */
    public function associateMailServerPoolToAccount($accountId, $ipPoolId, $mainUserApiKey)
    {
        if (!is_numeric($accountId) || !is_numeric($ipPoolId))
        {
            throw new \Exception(__LINE__ . ' Invalid data' . "\n");
        }
        if (empty($mainUserApiKey))
        {
            throw new \Exception("mainUserApiKey Missing");
        }
        $url = $this->agency_base_url . '/accounts/' . $accountId . "/mailserverpool?returnUser=true&returnMaster=true";
        $response = $this->request($url, 'PUT', ['MailServerPoolId' => $ipPoolId], ['x-access-token: ' . $mainUserApiKey]);
        if ($response['status'] == "error")
        {
            throw new \Exception(__LINE__ . ' Issue in api call to accosiate ip pool to user. HTTP Code: ' . json_encode($response) . "\n");
        }
        return $response['apiresponse'];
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
     *
     */
    public function request($url, $method, $params = [], $customHeader = [])
    {
        $curl = curl_init();
        $data_string = json_encode($params);
        $header = ['Content-Type: application/json'];
        if (!empty($customHeader))
        {
            $header = array_merge($header, $customHeader);
        }
        if (strtolower($method) == "get")
        {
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
        else
        {
            //POST | PUT
            $header = array_merge($header, ['Content-Length: ' . strlen($data_string) ]);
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
        $return = array();
        $paramsDebug = $params;
        unset($paramsDebug['password']);
        $dataStringBebug = json_encode($paramsDebug);
        if ($err)
        {
            return ['status' => 'error', 'apiresponse' => array(
                'message' => $err
            ) , "httpcode" => $http_status, "debug" => "URL: $url | Method: $method | data string: $dataStringBebug", "header" => $header];
        }
        else
        {
            $ret = array(
                "status" => 'ok',
                "apiresponse" => json_decode($response, true) ,
                "httpcode" => $http_status,
                "debug" => "URL: $url | Method: $method | data string: $dataStringBebug",
                "header" => $header
            );
            if (isset($response['code']))
            {
                switch ($response['code'])
                {
                    case "permission_denied":
                        $ret['status'] = "error";
                        $this->BlockedAccountNotification($ret);
                    break;
                }
            }
            if ($http_status > 399)
            {
                $ret['status'] = "error";
            }

            return $ret;
        }
    }
}

