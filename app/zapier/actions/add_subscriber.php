<?php
/*
This is used to add a subscriber(contact) to a mailvio list. Used in Zapier integration.
*/
require_once '../../integrations/Sendinblue.php';
$api_key = strip_tags(trim($_REQUEST['api_key'] ?? ''));

$post = json_decode(file_get_contents('php://input'),true);
$list_id = (int) strip_tags(trim($post['list_id'] ?? ''));
if(!is_numeric($list_id)){
	header("HTTP/1.0 404 Not Found");
	echo "Invalid list_id.\n";
	exit;
}
$email = strip_tags(trim($post['email'] ?? ''));
$attributes = $post['attributes'] ?? [];
if(empty($api_key) || empty($list_id) || empty($email))
{
	header("HTTP/1.0 400");
	echo "list_id or api_key or email missing.\n";
	exit;
}
$data = [
	'email' => $email,
	'listIds' => [$list_id]
	];
if(is_string($attributes)){
	$attributes = json_decode($attributes, true);
}
if(!empty($attributes)){
	$data['attributes'] = $attributes;
}
try{
	$sendinblue = new \app\integrations\Sendinblue($api_key);
	$data = $sendinblue->addContact($data);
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
if(!is_array($data) || empty($data['id'])){
	header("HTTP/1.0 400");
	echo "Mailvio api issue";
	logError("Mailvio api issue, ".json_encode($data)."| \n", __FILE__, __LINE__);
	exit;
}
$data['email'] = $email;
echo json_encode($data);
exit;
?>
