<?php
/*
This is used to add a subscriber(contact) to a mpz group. Used in Zapier integration.
*/
require_once '../../integrations/MPZMail.php';
require_once '../../includes/helpers.php';
$config = getConfigs();
$api_key = strip_tags(trim($_REQUEST['api_key'] ?? ''));
$post = json_decode(file_get_contents('php://input'),true);
$group_id = (int) strip_tags(trim($post['group_id'] ?? ''));
$email = strip_tags(trim($post['email'] ?? ''));
$attributes = $post['attributes'] ?? [];
if(empty($api_key) || empty($group_id) || empty($email))
{
	header("HTTP/1.0 400");
	echo "group_id or api_key or email missing.\n";
	exit;
}
$data = [
	'emailAddress' => $email,
];
if(is_string($attributes)){
	$attributes = json_decode($attributes, true);
}
if(!empty($attributes)){
	$data['customFields'] = $attributes;
}
try{
	$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
	$data  = $mPZMailMain->addSubscriberToGroupByApiKey($api_key, $group_id, $data);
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
echo json_encode($data);
exit();
?>