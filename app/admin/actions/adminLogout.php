<?php
    require_once "../middlewares/adminSessionTimeout.php";
    require_once "../middlewares/adminAuthenticated.php";

    /**
     * Unset from session the status of admin auth
     */
    unset($_SESSION['adminIsAuthenticated']);

    /**
     * redirect to login page
     */
    header('Location: /admin');
    exit;