<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="customStyles.css" type="text/css">
    <title>Forgot password</title>
</head>

<body class="bgforget">
    <div class="parent container">
        <div class="border border-success rounded shadow p-2 mb-2 sm-white">
            <div class="text-center">
                <img style="width: 100px;" src="images/mailvioooooooo.png">
            </div>
            <form class="boxforget" method="POST" action="actions/forgotPassword.php">
                <h2 class="text-center"><strong>Forgot your password?</strong></h2>
                <div class="form-group">
                    <label style="color:#aaa" for="email" class="font-weight-bolder">Your account email address</label>
                    <input id="email" class=" form-control " placeholder="Email Address" type="email" name="email"/>
                </div>
                <div class="text-center">
                    <input class="submitBtn" type="submit" value="Submit">
                </div>
            </form>
        </div>
    </div>
</body>
</html>