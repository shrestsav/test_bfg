<?php
/*
This is used to get the list of subscribers created in the past 10 minutes. For zapier integration.
*/
require_once '../../integrations/Sendinblue.php';
$datetime = new DateTime('now', new DateTimeZone('UTC'));
// Change time to 15 minute before
$datetime->modify('-16 minutes');
$date = $datetime->format('Y-m-d\TH:i:s.u');
$api_key = strip_tags(trim($_GET['api_key'] ?? ''));
$list_id = strip_tags(trim($_GET['list_id'] ?? ''));
if(empty($api_key) || empty($list_id))
{
	header("HTTP/1.0 400");
	echo "list_id or api_key missing.\n";
	exit;
}
$subs = [];
try{
	$sendinblue = new \app\integrations\Sendinblue($api_key);
	$data = $sendinblue->getContactsByList($list_id, $date);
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

foreach ($data as $key => $sub) {
	$modifiedAt = DateTime::createFromFormat('Y-m-d\TH:i:s.uP', $sub['modifiedAt']);
	// Get entries created 10 minutes before
	if($modifiedAt > $datetime){
	    $subs[] = $sub;
	}
}
echo json_encode($subs);
exit;
?>
