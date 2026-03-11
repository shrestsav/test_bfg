<?php
require_once "sender/middlewares/dashboardAuthenticated.php";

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
<!-- begin #top-nav -->
<?php require_once "sender/partials/navbar.php" ?>
<!-- end #top-nav -->

<!-- begin #page-container -->
<div class="page__strut">
    <!-- begin open/hide Sidebar in mobile view -->
    <button type="button" class="page__sidebar-toggler collapsible__trigger" aria-controls="sidebar">
        <span class="hamburger">
            <span class="hamburger__bun"></span>
            <span class="hamburger__steak"></span>
            <span class="hamburger__bun"></span>
        </span>
    </button>
    <!-- end open/hide Sidebar in mobile view -->
    <!-- begin #sidebar-set -->
    <?php require_once "sender/partials/sidebar.php" ?>
    <!-- end #sidebar-set -->

    <!-- begin #main-container -->
    <main class="page__content">
        <div class="message-alert">
            <div id="error-container" class="alert alert-warning hidden"></div>
            <div id="success-container" class="alert alert-success hidden"></div>
            <div class="flashMessage" id="topError"></div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div id="mk-dboard-camp-list">
                    <div id="mk-dboard-camp-list-sent" class="pane pane-default pane-no-padding">
                        <h2 class="no-margin-top">Your Mailvio API Details</h2>
                        <p>
                            Connect your other marketing tools or your own software with Mailvio! we have an extensive easy-to-use API that allow you to fully control your Mailvio account via our API
                            <br /><br /><strong>IMPORTANT</strong> do NOT share your API key with anybody! This API key gives access to your full account. If you suspect your API key has fallen in the wrong hands
                            <u>immediately</u> contact <a href="https://support.kyvio.com/portal/newticket" target="_blank">support, by clicking here</a> and tell them to renew your API key.
                        </p>
                        <div class="form-group m-b-md">
                            <label class="pull-left text-md control-label col-md-12">
                                <span><strong>Your API Key:</strong></span>
                            </label>
                            <div class="input-wrap col-md-10">
                                <input readonly type="text" value="<?= $user['auth_key'] ?>" id="api_key" class="form-control col-md-10">
                            </div>
                            <button onclick="copy()" type="button" class="btn btn-primary create-sender col-md-2"><span>Copy</span></button>
                        </div>
                        <br />
                        <br />
                        <br />
                        <br />
                        <p>
                            <strong>Getting started with our API</strong>
                            <br />
                            Please click here.<a target="_blank" href="https://www.mailvio.com/api-getting-started">https://www.mailvio.com/api-getting-started</a>
                        </p>
                        <p>
                            <strong>API Reference</strong>
                            <br />
                            For the techie folks out there here all the details for our API.
                            <br /><a target="_blank" href="https://app.mailvio.com/api-reference/">https://app.mailvio.com/api-reference</a>
                        </p>
                        <p>
                            <strong>Mailvio API SDK</strong>
                            <br />
                            Download our PHP API SDK here.<a target="_blank" href="https://github.com/KVSocial/mailvio-api">https://github.com/KVSocial/mailvio-api</a>
                        </p>

                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
    function copy () {
         var copyText = document.getElementById("api_key");
          copyText.select();
          copyText.setSelectionRange(0, 99999)
          document.execCommand("copy");
    }
</script>
</body>
</html>
