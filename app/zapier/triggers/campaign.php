<?php
/*
This is used to get the list of campaign, in the past 10 minutes. For zapier integration.
*/
require_once '../../integrations/Sendinblue.php';
$datetime = new DateTime('now', new DateTimeZone('UTC'));
$datetime->modify('-16 minutes');
$date = $datetime->format('Y-m-d\TH:i:s\Z');
$api_key = strip_tags(trim($_GET['api_key'] ?? ''));
$status = strip_tags(trim($_GET['status'] ?? ''));
if(empty($api_key) || empty($status)){
	header("HTTP/1.0 400");
	echo "Status or api_key missing.\n";
	exit;
}
$camps = [];
try{
	$sendinblue = new \app\integrations\Sendinblue($api_key);
	$data = $sendinblue->getCampaign($date, $status);
} 
catch(\Exception $e)
{
	if (strpos($e->getMessage(), 'unauthorized') !== false) {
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
		$modifiedAt = DateTime::createFromFormat('Y-m-d\TH:i:s.uP', $camp['modifiedAt']);	
		// Check if createdAt is not more than 10 minute old
		if($modifiedAt > $datetime){
			// Unset all these big keys
			unset($camp['htmlContent']);
			unset($camp['statistics']);
			unset($camp['recipients']);
			$camps[] = $camp;
		}
	}
}
echo json_encode($camps);
exit;
?>