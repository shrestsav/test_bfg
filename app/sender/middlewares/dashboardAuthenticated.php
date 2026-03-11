<?php
    /**
     * Start session
     */
    session_start();

    $authenticated = false;

    /**
     * Check if user is authenticated to dashboard
     */
    if (isset($_SESSION['dashboardAuthenticated']) && $_SESSION['dashboardAuthenticated'] == true){
        $authenticated = true;
    }

    /**
     * If user is not authenticated to dashboard,redirect to Mailvio login page
     */
    if ($authenticated == false){
        header('Location: /login');
        exit;
    }


