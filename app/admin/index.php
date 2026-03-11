<?php
    require_once "middlewares/adminSessionTimeout.php";

    /**
     * if admin is authenticated, redirect to dashboard page.Else show the login form
    **/
    if (isset($_SESSION['adminIsAuthenticated']) && $_SESSION['adminIsAuthenticated'] == true){
        header('Location: dashboard');
        exit;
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
    <title>Mailvio App Admin</title>

    <link href="../bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="../bootstrap/css/bootstrap-grid.css" rel="stylesheet">
</head>
<body>
<div class="container">
    <div class="row">
        <form class="login-form form-group mx-auto" method="POST" action="actions/adminLogin.php">
            <div class="form-group">
                <img class="mb-3" src="../images/mailvioooooooo.png" alt="">
                <h3 class="mb-3 font-weight-italic">Mailvio App Admin v0.1</h3>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <div class="form-group text-center">
                <button class="btn btn-block btn-success" type="submit">Login</button>
            </div>
        </form>
    </div>
</div>
</html>
