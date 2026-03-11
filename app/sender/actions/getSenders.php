<?php
    require_once '../../includes/Database.php';
    require_once "../../integrations/Sendinblue.php";
    require_once "../middlewares/dashboardAuthenticated.php";

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    $sendinblue = new \app\integrations\Sendinblue($user['auth_key']);

    // get verified domains list
    $verifiedDomains = $pdo->selectDataFromDb("verified_domains", ["domain"], ["user_id" => $user["id"]], true);
    $verifiedDomainsList = [];
    foreach ($verifiedDomains as $domain){
        array_push($verifiedDomainsList, $domain["domain"]);
    }

    $response['senders'] = [];

    try {
        $accountSendersRequest = $sendinblue->getAccountSenders();
        foreach ($accountSendersRequest['senders'] as $sender){
            $senderDomain = explode("@", $sender["email"])[1] ?? null;

            if (in_array($senderDomain, $verifiedDomainsList)){
                $response['senders'][] = [
                    "id" => $sender["id"],
                    "name" => $sender["name"],
                    "email" => $sender["email"],
                    "domain" => $senderDomain,
                    "verified" => true
                ];
            }
            else{
                $response['senders'][] = [
                    "id" => $sender["id"],
                    "name" => $sender["name"],
                    "email" => $sender["email"],
                    "domain" => $senderDomain,
                    "verified" => false
                ];
            }
        }
    } catch (Exception $exception){
        logError("Error while getting account senders in Sendinblue via Senders interface. Values from SIB account: {$user['email']}, {$user['auth_key']}", __FILE__, __LINE__, $exception);
        $response['errors'][] = "The system failed to retrieve the account senders. Please contact support at support@kyvio.com";
    }

    echo json_encode($response);
    exit;