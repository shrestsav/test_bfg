<?php
/*
This is used to get the complete lists created in the mailvio. 
This is maily used to show the List dropdown in the "New subscriber" Trigger in the zapier
Zapier will cache this and Will have refresh button too.
*/
require_once '../../integrations/Sendinblue.php';
$api_key = strip_tags(trim($_GET['api_key'] ?? ''));
if(empty($api_key)) {
	header("HTTP/1.0 400");
	echo "api_key missing.\n";
	exit;
}
try{
	$sendinblue = new \app\integrations\Sendinblue($api_key);
	$data = $sendinblue->getLists();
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
echo json_encode($data ?? []);
exit;
?>