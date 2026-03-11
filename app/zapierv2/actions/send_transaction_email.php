<?php
/*
This is used to send transaction email. Used in Zapier integration.
*/
require_once '../../integrations/MPZMail.php';
require_once '../../includes/helpers.php';
$config = getConfigs();
$api_key = strip_tags(trim($_REQUEST['api_key'] ?? ''));
$post = json_decode(file_get_contents('php://input'),true);
$fromName = strip_tags(trim($post['fromName'] ?? ''));
$fromAddress = strip_tags(trim($post['fromAddress'] ?? ''));
$subject = trim($post['subject'] ?? '');
$toName = strip_tags(trim($post['toName'] ?? ''));
$html = trim($post['html'] ?? '');
$toAddress = strip_tags(trim($post['toAddress'] ?? ''));
$replyAddress = strip_tags(trim($post['replyAddress'] ?? ''));
if(empty($api_key))
{
	header("HTTP/1.0 400");
	echo "api_key missing.\n";
	exit;
}
if(empty($fromAddress))
{
	header("HTTP/1.0 400");
	echo "fromAddress missing.\n";
	exit;
}
if(empty($subject))
{
	header("HTTP/1.0 400");
	echo "subject missing.\n";
	exit;
}
if(empty($toAddress))
{
	header("HTTP/1.0 400");
	echo "toAddress missing.\n";
	exit;
}
if(empty($html))
{
	header("HTTP/1.0 400");
	echo "html missing.\n";
	exit;
}
$data = [
	'fromName' => $fromName,
	'fromAddress' => $fromAddress,
	'subject' => $subject,
	'toName' => $toName,
	'toAddress' => $toAddress,
	'html' => $html,
	'replyAddress' => $replyAddress
];
try{
	$mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
	$data  = $mPZMailMain->sendTransactionalEmail($api_key, $data);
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