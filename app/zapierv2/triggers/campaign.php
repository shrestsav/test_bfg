<?php
/*
This is used to get the list of campaign, in the past 10 minutes. For zapier integration.
*/
require_once '../../integrations/MPZMail.php';
require_once '../../includes/helpers.php';
/**
* Set the db connection
*/
$config = getConfigs();
$datetime = new DateTime('now', new DateTimeZone('UTC'));
$datetime->modify('-16 minutes');
$date = $datetime->format('Y-m-d\TH:i:s\Z');
$api_key = strip_tags(trim($_GET['api_key'] ?? ''));
$status = strip_tags(trim($_GET['status'] ?? ''));
if(empty($api_key)){
	header("HTTP/1.0 400");
	echo "api_key missing.\n";
	exit;
}
$camps = [];
try{
	$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
	$data  = $mPZMailMain->getCampaignByApiKey($api_key, $date, $status);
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
if(!empty($data['campaigns'])) {
	foreach ($data['campaigns'] as $key => $camp) {
		// Unset all these big keys
		unset($camp['Groups']);
		unset($camp['Segments']);
		unset($camp['options']);
		$camps[] = $camp;
	}
}
echo json_encode($camps);
exit;
?>