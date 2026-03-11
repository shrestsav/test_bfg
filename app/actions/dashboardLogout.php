<?php
    require_once "../sender/middlewares/dashboardAuthenticated.php";

    /**
     * Unset from session the status of dashboard auth
     */
    unset($_SESSION['dashboardAuthenticated']);
    unset($_SESSION['dashboardAuthenticatedUser']);

    /**
     * redirect to login page
     */
    header('Location: /login');
    exit;