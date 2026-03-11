<?php
    set_time_limit(0);
    ini_set('max_execution_time', '0');

    require_once '../../includes/Database.php';
    require_once "../../vendor/autoload.php";
    require_once '../../includes/helpers.php';
    require_once "../../integrations/Sendinblue.php";
    require_once "../middlewares/dashboardAuthenticated.php";
    require_once "../../vendor/pear/net_dns2/Net/DNS2/Resolver.php";

    /**
     * Get configs
     */
    $config = getConfigs();

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    $post = $_POST;

    /**
     * if domain value is missing from post data
     */
    if (!isset($post['domain']) || empty($post['domain'])) {
        $response['errors'][] = "Please select sender domain from dropdown.";
        echo json_encode($response);
        exit;
    }
    $post["domain"] = htmlspecialchars($post["domain"],ENT_QUOTES,'UTF-8',true);

    // check if domain is already verified
    $isVerifiedDomain = $pdo->selectDataFromDb("verified_domains", ["id"], ["user_id" => $user["id"], "domain" => $post["domain"]]);

    if (isset($isVerifiedDomain["id"])){
        $response['errors'][] = "Domain ({$post["domain"]}) is already verified.";
        echo json_encode($response);
        exit;
    }

    $response = [];
    $re = '/^v=spf1.+include:spf\.sendinblue\.com.+mx ~all/m';

    // google dns lookup
    $googleDnsLookupResult = false;
    try {
        $googleDnsResolver = new Net_DNS2_Resolver(["nameservers" => ["8.8.8.8"]]);
        $googleDnsResponse = $googleDnsResolver->query($post["domain"], "TXT");
        $existingDnsSettingsCount = 0;

        //debugLog("Google answer raw: ".print_r($googleDnsResponse->answer,true), __FILE__, __LINE__);

        foreach ($googleDnsResponse->answer as $answer){
            //debugLog("Domain: ".$answer->name." vs ".$post["domain"], __FILE__, __LINE__);
            if ($answer->name == $post["domain"]){

                if(preg_match($re, $answer->text[0])){
                    $existingDnsSettingsCount++;
                }
                elseif ($answer->text[0] == "Sendinblue-code:d73792224a9ae774859cb4e9e487064d"){
                    $existingDnsSettingsCount++;
                }
                else{
                    //debugLog("No TXT DNS entries match for ".$answer->text[0], __FILE__, __LINE__);
                }
            }
        }

        $googleDnsResponse = $googleDnsResolver->query("mail._domainkey.{$post["domain"]}", "TXT");

        foreach ($googleDnsResponse->answer as $answer){
            //debugLog("mail._domainkey.{$post["domain"]} == ".$answer->name, __FILE__, __LINE__);
            if ($answer->name == "mail._domainkey.{$post["domain"]}"){
                if (str_replace(" ", "", $answer->text[0]) == "k=rsa;p=MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDeMVIzrCa3T14JsNY0IRv5/2V1/v2itlviLQBwXsa7shBD6TrBkswsFUToPyMRWC9tbR/5ey0nRBH0ZVxp+lsmTxid2Y2z+FApQ6ra2VsXfbJP3HE6wAO0YTVEJt1TmeczhEd2Jiz/fcabIISgXEdSpTYJhb0ct0VJRxcg4c8c7wIDAQAB"){
                    $existingDnsSettingsCount++;
                }
                else{
                    //debugLog("No DOMAINKEY match for ".$answer->text[0], __FILE__, __LINE__);
                }
            }
        }

        $googleDnsResponse = $googleDnsResolver->query("_dmarc.{$post["domain"]}", "TXT");

        foreach ($googleDnsResponse->answer as $answer){
            //debugLog("_dmarc.{$post["domain"]} == ".$answer->name, __FILE__, __LINE__);
            if ($answer->name == "_dmarc.{$post["domain"]}"){
                if (str_replace(" ", "", $answer->text[0]) == "v=DMARC1;p=none;sp=none;rua=mailto:dmarc@mailinblue.com!10m;ruf=mailto:dmarc@mailinblue.com!10m;rf=afrf;pct=100;ri=86400"){
                    $existingDnsSettingsCount++;
                }
                else{
                    //debugLog("No dmarc match for ".$answer->text[0], __FILE__, __LINE__);
                }
            }
        }

        if ($existingDnsSettingsCount == 4){
            $googleDnsLookupResult = true;
        }
    }
    catch (\Exception $exception){
        logError("Error while Google DNS lookup via Senders interface.Domain: {$post['domain']}", __FILE__, __LINE__, $exception);
    }

    // cloudflare dns lookup
    $cloudflareDnsLookupResult = false;
    try {
        $cloudflareDnsResolver = new Net_DNS2_Resolver(["nameservers" => ["1.1.1.1"]]);
        $cloudflareDnsResponse = $cloudflareDnsResolver->query($post["domain"], "TXT");
        $existingDnsSettingsCount = 0;

        //$teststr = 'v=spf1 include:some.other.com include:spf.sendinblue.com include:some.other.com mx ~all';
        foreach ($cloudflareDnsResponse->answer as $answer){
            if ($answer->name == $post["domain"]){
                if(preg_match($re, $answer->text[0])){
                    $existingDnsSettingsCount++;
                }
                elseif ($answer->text[0] == "Sendinblue-code:d73792224a9ae774859cb4e9e487064d"){
                    $existingDnsSettingsCount++;
                }
            }
        }

        $cloudflareDnsResponse = $cloudflareDnsResolver->query("mail._domainkey.{$post['domain']}", "TXT");

        foreach ($cloudflareDnsResponse->answer as $answer){
            if ($answer->name == "mail._domainkey.{$post['domain']}"){
                if (str_replace(" ", "", $answer->text[0]) == "k=rsa;p=MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDeMVIzrCa3T14JsNY0IRv5/2V1/v2itlviLQBwXsa7shBD6TrBkswsFUToPyMRWC9tbR/5ey0nRBH0ZVxp+lsmTxid2Y2z+FApQ6ra2VsXfbJP3HE6wAO0YTVEJt1TmeczhEd2Jiz/fcabIISgXEdSpTYJhb0ct0VJRxcg4c8c7wIDAQAB"){
                    $existingDnsSettingsCount++;
                }
            }
        }

        $cloudflareDnsResponse = $cloudflareDnsResolver->query("_dmarc.{$post['domain']}", "TXT");
        foreach ($cloudflareDnsResponse->answer as $answer){
            if ($answer->name == "_dmarc.{$post['domain']}"){
                if (str_replace(" ", "", $answer->text[0]) == "v=DMARC1;p=none;sp=none;rua=mailto:dmarc@mailinblue.com!10m;ruf=mailto:dmarc@mailinblue.com!10m;rf=afrf;pct=100;ri=86400"){
                    $existingDnsSettingsCount++;
                }
            }
        }

        if ($existingDnsSettingsCount == 4){
            $cloudflareDnsLookupResult = true;
        }

    }
    catch (\Exception $exception){
        logError("Error while Cloudflare DNS lookup via Senders interface.Domain: {$post['domain']}", __FILE__, __LINE__, $exception);
    }

    // if both failed
    if ($googleDnsLookupResult == false && $cloudflareDnsLookupResult == false){
        $response['errors'][] = "We were not able to detect the following DNS entry {$post['domain']} Please check your DNS settings or you might need to wait a little longer until the new DNS settings have fully propagated";
        echo json_encode($response);
        exit;
    }
    // if only google DNS lookup was successful
    elseif ($googleDnsLookupResult == true && $cloudflareDnsLookupResult == false){
        $response['errors'][] = "DNS settings are correct and validated via Google DNS but not yet via Cloudflare DNS. That means you should wait a little longer and try again in +/- 1 hour.";
        echo json_encode($response);
        exit;
    }
    // if only cloudflare DNS lookup was successful
    elseif ($cloudflareDnsLookupResult == true && $googleDnsLookupResult == false){
        $response['errors'][] = "DNS settings are correct and validated via Cloudflare DNS but not yet via Google DNS. That means you should wait a little longer and try again in +/- 1 hour.";
        echo json_encode($response);
        exit;
    }
    else{ // if both DNS lookups were successful
        $sendinblue = new \app\integrations\Sendinblue($user['auth_key']);

        try {
            $senders = $sendinblue->getAccountSenders();
        }
        catch (Exception $exception){
            logError("Error while getting account senders for user in Sendinblue via Senders interface.Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
            $response['errors'][] = "Our apologies while getting your account senders an error happened in the system. Please try again or contact support for help";
            echo json_encode($response);
            exit;
        }

        foreach ($senders["senders"] as $sender){
            $senderDomain = explode("@" , $sender["email"])[0];
            if ($senderDomain != $post["domain"]) continue;

            sleep(1);

            try {
                $sendinblue->createSender([
                    "email"    => $sender["email"],
                    "name"     => $sender["name"],
                    "ip"       => $sender["ips"][0]["ip"],
                    'ipdomain' => $sender["ips"][0]["domain"]
                ]);

                sleep(1);

                $sendinblue->deleteSender($sender["id"]);
            }
            catch (Exception $exception){
                logError("Error while creating account sender for user in Sendinblue via Senders interface.Sender email : {$sender['email']}, User auth key : {$user['auth_key']}", __FILE__, __LINE__, $exception);
                $response['errors'][] = "Our apologies while recreating your sender {$senderDomain} to activate the DKIM an error happened in the system. Please try again or contact support for help";
            }
        }

        if (empty($response["errors"])){

            // create a record for the verified domain in db
            $pdo->insertDataToDb("verified_domains", ["user_id" => $user["id"], "domain"  => $post["domain"]]);

            $response["success"] = "Your domain has now been verified, please make sure and test your new DKIM verified domain by sending a test campaign email to an email address you obtain from <a target='_blank' href='https://mail-tester.com'>mail-tester.com</a>.
                                    If there are any issues open a <a target='_blank' href='https://support.kyvio.com/portal/newticket'>Support Ticket</a>  and make sure you include the shareable mail-tester report URL for us to check it.";
        }

        echo json_encode($response);
        exit;
    }
