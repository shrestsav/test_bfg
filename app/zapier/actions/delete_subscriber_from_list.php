<?php
/*
This is used to delete a subscriber(contact) from a mailvio list. Used in Zapier integration.
*/
require_once '../../integrations/Sendinblue.php';
$api_key = strip_tags(trim($_REQUEST['api_key'] ?? ''));

$post = json_decode(file_get_contents('php://input'),true);
$list_id = (int) strip_tags(trim($post['list_id'] ?? ''));
if(!is_numeric($list_id)){
	header("HTTP/1.0 400");
	echo "Invalid list_id.\n";
	exit;
}
$email = strip_tags(trim($post['email'] ?? ''));
if(empty($api_key) || empty($email) || empty($list_id))
{
	header("HTTP/1.0 400 Not Found");
	echo "api_key or email missing.\n";
	exit;
}
$data = [
	'emails' => [$email]
];
try{
	$sendinblue = new \app\integrations\Sendinblue($api_key);
	$data = $sendinblue->deleteContactFromList($data, $list_id);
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
$data['email'] = $email;
echo json_encode($data);
exit;
?>
