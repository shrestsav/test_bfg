<?php

require_once "sender/middlewares/dashboardAuthenticated.php";
require_once __DIR__ . '/includes/helpers.php';
require_once 'integrations/MPZMail.php';
/**
 * Get configs
 */
$config = getConfigs();
/**
 * Get user from session
 */
$user = $_SESSION['dashboardAuthenticatedUser'];
?>

<html class="page">

<head>
    <?php require_once "sender/partials/head.php" ?>
</head>

<body class="page__body">
    <!-- begin #page-container -->
    <div class="page__strut">
        <!-- begin #main-container -->
        <main class="page__content">
            <?php
            if ($config['sib_enabled'] != 'true') {
            ?>
                <div class="row spacer-top-md dboard-block flex-box">
                    <h2 class="col-md-12 text-center">Please wait....</h2>
                    <?php
                    // If mass campaign is enabled for user, redirect them to mass campaign dashboard
                    if ($user['can_mass_campaign'] == 1) {
                    ?>
                        <a class="no-margin text-success mailvio2Dashboard" data-base-href="<?= $config['mailvio_dashboard_domain'] ?>/dashboard-v2" href="#" style="display: none">
                            Click here
                        </a>
                    <?php
                    }
                    // else redirect them to transpond dashboard
                    else {
                    ?>
                        <a class="no-margin text-success mailvio2" data-base-href="<?= $config['mpz_app_url'] ?>" style="display:none" href="#">Click here</a>
                    <?php
                    }
                    ?>
                </div>
            <?php
            }
            else {
            ?>
                <div class="row spacer-top-md dboard-block flex-box">
                    <h2 class="col-md-12 text-center">
                        Select your Mailvio account
                    </h2>
                    <div class="col-md-2"></div>
                    <div class="col-md-3 col-sm-6 text-center box">
                        <div class="pane pane-default text-center cursor-default box-border-all">
                            <h2 class="no-margin">
                                <span id="mk-dboard-total-contacts">
                                    Access Mailvio 1
                                </span>
                            </h2>
                            <a class="no-margin text-success" href="/dashboard">
                                Click here
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2"></div>
                    <div class="col-md-3 col-sm-6 text-center box">
                        <div class="pane pane-default text-center cursor-default box-border-all">
                            <h2 class="no-margin">
                                <span id="mk-dboard-total-contacts">
                                    Access Mailvio 2
                                </span>
                            </h2>
                            <a class="no-margin text-success mailvio2" data-base-href="<?= $config['mpz_app_url'] ?>" href="#">
                                Click here
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            <?php } ?>
        </main>
    </div>
    <script>
        $(document).ready(function() {
            var sib_enabled = true;

            /**
             * Redirect User to Mailvio2 Dashboard
             */
            $(document).on('click', '.mailvio2Dashboard', function(e) {
                e.preventDefault();
                $(".mailvio2Dashboard").text("Please wait.. Redirecting to Dashboard");
                var link = $(this);

                /**
                 * Get Transpond token and store in cookie
                 */
                $.ajax({
                    url: '/sender/actions/getMPZUserSsoToken.php',
                    type: 'POST',
                    data: {},
                    success: function(response) {
                        try {
                            var responseData = JSON.parse(response)
                            document.cookie =
                                `MT=${responseData.token}; max-age=` + 24 * 60 * 60 // Set token cookie for 1 day
                            window.location = link.data('base-href');
                        }
                        catch (e) {}
                    },
                    error: function() {},
                })
            });

            /**
             * On nav items click get the sso for logged account and open the href with given sso token
             */
            $(document).on('click', '.mailvio2', function(e) {
                $(".mailvio2").text("Please wait..");
                var link = $(this);

                e.preventDefault();

                $.ajax({
                    url: "/sender/actions/getMPZUserSsoToken.php",
                    type: "POST",
                    data: {},
                    success: function(response) {
                        try {
                            var responseData = JSON.parse(response);
                            if (responseData.token === null) {
                                if (!sib_enabled) {
                                    window.location = 'https://' + link.data('base-href');
                                    return;
                                }
                                window.open('https://' + link.data('base-href'));
                            }
                            if (!sib_enabled) {
                                window.location = 'https://' + link.data('base-href') + "/?usertoken=" + responseData.token;
                                return;
                            }
                            window.open('https://' + link.data('base-href') + "/?usertoken=" + responseData.token);
                        }
                        catch (e) {
                            if (!sib_enabled) {
                                window.location = 'https://' + link.data('base-href');
                                return;
                            }
                            window.open('https://' + link.data('base-href'));
                        }
                        $(".mailvio2").text("Click here");
                    },
                    error: function() {
                        if (!sib_enabled) {
                            window.location = 'https://' + link.data('base-href');
                            return;
                        }
                        window.open('https://' + link.data('base-href'));
                        $(".mailvio2").text("Click here");
                    }
                });
            });
            <?php
            if ($config['sib_enabled'] != 'true') {
            ?>
                sib_enabled = false;
                $(".mailvio2").click();
                $(".mailvio2Dashboard").click();
            <?php
            }
            ?>
        });
    </script>
</body>

</html>