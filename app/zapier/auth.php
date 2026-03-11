<?php

/*
This is used to for authentication in zapier.
We will check if "api_key" is the in the "mailvio" db
*/
    require_once '../includes/Database.php';
    /**
     * Set the db connection
     */
    $pdo = new \app\config\Database();
    $pdo->getConnection();
    if (!empty($_GET)){
        // Get api_key
        $api_key = strip_tags(trim($_GET['api_key'] ?? ''));
        $getUserSql = "SELECT * FROM users WHERE auth_key=:api_key";
        $user = $pdo->query($getUserSql, [":api_key" => $api_key], 1);
        // Check if user exist
        if ($user){
            echo json_encode($user);
            exit;
        }
    }
    header("HTTP/1.0 404 Not Found");
    echo "Could not find the user.\n";
    exit;
?>