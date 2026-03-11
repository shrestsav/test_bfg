<?php
/*
This is used to delete a subscriber(contact) from mailvio. Used in Zapier integration.
*/
require_once '../../integrations/Sendinblue.php';
$api_key = strip_tags(trim($_REQUEST['api_key'] ?? ''));

$post = json_decode(file_get_contents('php://input'),true);
$email = strip_tags(trim($post['email'] ?? ''));
if(empty($api_key) || empty($email))
{
	header("HTTP/1.0 400");
	echo "api_key or email missing.\n";
	exit;
}
$data = [
	'email' => $email
	];
try{
	$sendinblue = new \app\integrations\Sendinblue($api_key);
	$data = $sendinblue->deleteContact($data);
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
