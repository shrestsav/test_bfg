<?php
require_once __DIR__ . '/includes/helpers.php';

/**
 * Get configs
 */
$config = getConfigs();

/**
 * Start session
 */
session_start();

/**
 * Check if user is authenticated to dashboard
 */
if (isset($_SESSION['dashboardAuthenticated']) && $_SESSION['dashboardAuthenticated'] == true) {
    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];
    // If user is already registred for MPZ, Then redirect to v1-or-v2
    if (!empty($user['mpz_username']) && !empty($user['mpz_pw'])) {
        if ($config['sib_enabled'] != 'true') {
            unset($_SESSION['dashboardAuthenticated']);
            unset($_SESSION['dashboardAuthenticatedUser']);
        } else {
            header('Location: /v1-or-v2');
        }
    } else {
        if ($config['sib_enabled'] != 'true') {
            unset($_SESSION['dashboardAuthenticated']);
            unset($_SESSION['dashboardAuthenticatedUser']);
        } else {
            header('Location: /dashboard');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Mailvio Control Center</title>

    <link href="bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="bootstrap/css/bootstrap-grid.css" rel="stylesheet">
</head>

<body>
    <div class="container">
        <div class="row">
            <form id="login-form" class="login-form form-group mx-auto" method="POST" action="actions/dashboardLogin.php">
                <div class="form-group text-center">
                    <img class="mb-3" src="images/mailvioooooooo.png" alt="Mailvio">
                    <?php
                    if (isset($_GET['pwreset']) && $_GET['pwreset'] == 1) {
                        echo "<div class=\"alert alert-info\" role=\"alert\">";
                        echo "Your password reset email has been sent to your email. Please check your email asap. The reset link is valid for 24h.";
                        echo "</div><br /><br />";
                    }
                    ?>
                    <h2 class="mb-3 font-weight-italic text-center">
                        Mailvio Control Center
                    </h2>
                    <h5 class="text-justify">
                        Welcome to the Mailvio <br>
                        Your recession-proof Email marketing Automation platform!
                    </h5>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                <?php if (!empty($_SESSION['error'])) { ?>
                    <div class="form-group text-danger">
                        <label calss="text-danger"><?php echo $_SESSION['error'] ?></label>
                    </div>
                <?php } ?>
                <div class="form-group text-center">
                    <button class="btn btn-block btn-success" type="submit">Login</button>
                </div>
                <div class="form-group pull-right">
                    <a href="/forgot-password">I forgot my password :(</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        // Remove Transpond token from cookie
        document.cookie = 'MT=; Max-Age=-99999999;';

        // Remove Welcome Modal Shown Flag from cookie
        document.cookie = 'WM=; Max-Age=-99999999;';

        // Get parameters from url
        const queryString = window.location.search;
        const urlParams = new URLSearchParams(queryString);
        const message = urlParams.get('message')
        const type = urlParams.get('type')

        // If message exists on URL params then call showMessage() function
        if (message != null && message != '' && type != null && type != '') {
            showMessage(type, message)
        }

        /**
         * Function to display message on body if message exists
         */
        function showMessage(type, message) {
            var htmlDiv = document.getElementById("login-form");
            htmlDiv.insertAdjacentHTML("afterbegin", `<h4 class='message-${type} mb-3 font-weight-italic text-center'>` + message + "</h4>");
        }
    </script>
    <style>
        .message-success {
            padding: 15px 20px;
            background: #5cb85c;
            color: white;
        }

        .message-error {
            padding: 15px 20px;
            background: red;
            color: white;
        }
    </style>
</body>

</html>
<?php
unset($_SESSION["error"]);
?>