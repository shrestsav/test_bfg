<?php

/*
This is used to for authentication in zapier.
We will check if "api_key" is valid in mpz
*/

    require_once '../integrations/MPZMail.php';
    require_once '../includes/helpers.php';
    $config = getConfigs();
    $api_key = strip_tags(trim($_GET['api_key'] ?? ''));
    if(empty($api_key)){
        header("HTTP/1.0 400");
        echo "api_key missing.\n";
        exit;
    }
    try{
        $mPZMailMain = new \app\integrations\MPZMail($config['mpz_api_url']);
        $data  = $mPZMailMain->getAccountByApiKey($api_key);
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
    unset($data['AccountMaster']['options']);
    echo json_encode($data['AccountMaster']);
    exit;
?>