<?php
/*
This is used to create webhook when user create a Zapier integartion.
*/
require_once '../../integrations/MPZMail.php';
require_once '../../includes/helpers.php';
/**
* Set the db connection
*/
$config = getConfigs();
$api_key = strip_tags(trim($_REQUEST['api_key'] ?? ''));
$group_id = strip_tags(trim($_REQUEST['group_id'] ?? ''));
$post = json_decode(file_get_contents('php://input'),true);
$hookUrl = strip_tags(trim($post['hookUrl'] ?? ''));
if(empty($api_key)){
	header("HTTP/1.0 400");
	echo "api_key missing.\n";
	exit;
}
if(empty($group_id)){
	header("HTTP/1.0 400");
	echo "group_id missing.\n";
	exit;
}
if(empty($hookUrl)){
	header("HTTP/1.0 400");
	echo "hookUrl missing.\n";
	exit;
}
$data = [];
try{
	$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
	$data  = $mPZMailMain->registerWebhook($api_key, $group_id, $hookUrl, 'CampaignUnsubscribe');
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
echo json_encode($data['Webhook']);
exit;
?>