<?php
    $authenticated = false;
    /**
     * Check if admin is authenticated
     */
    if (isset($_SESSION['adminIsAuthenticated']) && $_SESSION['adminIsAuthenticated'] == true){
        $authenticated = true;
    }

    /**
     * If admin is not authenticated,redirect to login page
     */
    if ($authenticated == false){
        header('Location: /admin');
        exit;
    }


