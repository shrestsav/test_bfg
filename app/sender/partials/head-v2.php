<?php
    require_once "sender/middlewares/dashboardAuthenticated.php";
    require_once 'includes/Database.php';
    $config = getConfigs();
    
    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];

    /**
     * If user is not authorized to access mass campaign dashboard, redirect them
     */
    if ($user['can_mass_campaign'] != 1) {
        header('Location: /v1-or-v2');
        exit;
    }
    
    /**
     * Theme paths
     */
    $bootstrap = "./theme/bootstrap";
    $css = "./theme/css";
    $plugins = "./theme/plugins";
    $js = "./theme/js";
?>

<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="keywords" content="">
<meta name="description" content="">
<meta name="author" content="">
<link rel="icon" type="image/png" sizes="16x16" href="https://<?= $config['app_domain'] ?>/kyvio_push/favicon.ico">
<title>Mailvio Control Center</title>
<!-- ===== Bootstrap CSS ===== -->
<link href="<?= $bootstrap ?>/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- ===== Plugin CSS ===== -->
<link href="<?= $plugins ?>/components/datatables/jquery.dataTables.min.css" rel="stylesheet" type="text/css" />
<link href="https://cdn.datatables.net/buttons/1.2.2/css/buttons.dataTables.min.css" rel="stylesheet" type="text/css" />
<!-- ===== Animation CSS ===== -->
<link href="<?= $css ?>/animate.css" rel="stylesheet">
<!-- ===== Custom CSS ===== -->
<link href="<?= $css ?>/style.css" rel="stylesheet">
<!-- ===== Color CSS ===== -->
<link href="<?= $css ?>/green.css" id="theme" rel="stylesheet">

<!-- ===== VUE JS ===== -->
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.1.3/axios.min.js"></script>

<style>
    .profile-action {
        width: 40px;
        height: 40px;
    }

    .navbar-top-links .dropdown-menu {
        width: 180px;
        border: 1px solid #dbdbdb;
        border-radius: 0px 0px 10px 10px;
    }

    .navbar-header,
    .right-sidebar .rpanel-title {
        background: linear-gradient(to right, #8ec742 1%, #a8d966 100%)
    }
</style>