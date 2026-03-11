<?php
/*
This is used to get the complete groups created in the mpz. 
This is maily used to show the List dropdown in the "New subscriber" Trigger in the zapier
Zapier will cache this and Will have refresh button too.
*/
require_once '../../integrations/MPZMail.php';
require_once '../../includes/helpers.php';
/**
* Set the db connection
*/
$config = getConfigs();
$api_key = strip_tags(trim($_GET['api_key'] ?? ''));
if(empty($api_key)){
	header("HTTP/1.0 400");
	echo "api_key missing.\n";
	exit;
}
$data = [];
try{
	$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
	$data  = $mPZMailMain->getGroupsByApiKey($api_key);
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
foreach ($data as $key => &$group) {
	// Unset all these big keys
	unset($group['groupUsers']);
	unset($group['Applications']);
}
echo json_encode($data);
exit;
?>