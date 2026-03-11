<?php
/*
This is used to get the group of subscribers created in the past 10 minutes. For zapier integration.
*/
require_once '../../integrations/MPZMail.php';
require_once '../../includes/helpers.php';
$config = getConfigs();
$datetime = new DateTime('now', new DateTimeZone('UTC'));
$datetime->modify('-16 minutes');
$date = $datetime->format('Y-m-d\TH:i:s\Z');
$api_key = strip_tags(trim($_GET['api_key'] ?? ''));
$group_id = strip_tags(trim($_GET['group_id'] ?? ''));
$isLoadingSample = strip_tags(trim($_GET['isLoadingSample'] ?? ''));
if(empty($api_key)){
	header("HTTP/1.0 400");
	echo "api_key missing.\n";
	exit;
}
$subs = [];
$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
if($isLoadingSample == "true"){
	// If testing return sample value
	$sampleSub = [
	  "active" => true,
	  "addedToGroup" => "2021-05-19T14 =>16 =>12.000Z",
	  "blackListed" => 0,
	  "bounced" => 0,
	  "emailAddress" => "test@test.com",
	  "lastClicked" => "",
	  "lastOpened" => "",
	  "lastSendDate" => "",
	  "lastBounced" => "",
	  "lastUpdated" => "2021-05-19T14 =>16 =>12.000Z",
	  "score" => 0,
	  "subscriberId" => 46253834,
	  "unsubscribed" => false,
	  "FIRSTNAME" => "FirstName",
	  "LASTNAME" => "LastName",
	  "VALUEOFSUBSCRIBER" => "",
	  "MESSAGE" => "Test message",
	  "ADDRESS" => "Address",
	  "PHONENUMBER" => "04072510841",
	  "id" => 46253834
	];
	try{
		$data  = $mPZMailMain->getCustomFields($api_key);
	} 
	catch(\Exception $e)
	{
		if (strpos($e->getMessage(), 'Invalid Token') !== false) {
	        	header("HTTP/1.0 403");
	        	echo "Unauthorized"."\n";
	        	exit;
	    	}
		header("HTTP/1.0 400");
		echo "Mailvio api issue";
		logError("Mailvio api issue, ".$e->getMessage()."| \n", __FILE__, __LINE__);
		exit;
	}
	if(!empty($data['CustomFields'])) {
		foreach ($data['CustomFields'] as $customField) {
			if(empty($sampleSub[$customField['fieldName']])){
				$sampleSub[$customField['fieldName']] = uniqid();
			}
		}
	}
	echo json_encode([$sampleSub]);
	exit;
}
try{
	$data  = $mPZMailMain->getSubscriberByGroupAndApiKey($api_key, $date, $group_id);
} 
catch(\Exception $e)
{
	if (strpos($e->getMessage(), 'Invalid Token') !== false) {
        	header("HTTP/1.0 403");
        	echo "Unauthorized"."\n";
        	exit;
    	}
	header("HTTP/1.0 400");
	echo "Mailvio api issue";
	logError("Mailvio api issue, ".$e->getMessage()."| \n", __FILE__, __LINE__);
	exit;
}
if(!empty($data['subscribers'])) {
	foreach ($data['subscribers'] as $key => $sub) {
		$customFields = $sub['customFields'] ?? [];
		unset($sub['customFields']);
		foreach ($customFields as $customField) {
			if(!empty($customField['fieldName'])) {
				$sub[$customField['fieldName']] = $customField['value'] ?? '';
			}
		}
		// Unset all these big keys
		$sub['id'] = $sub['subscriberId'];
		$subs[] = $sub;
	}
}
echo json_encode($subs);
exit;
?>
