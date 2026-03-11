<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="customStyles.css" type="text/css">
    <title>403</title>
</head>
<body class="bgforget">
<div class="parent container">
    <div class="border border-success rounded shadow p-2 mb-2 sm-white">
        <div class="text-center">
            <img style="width: 100px;" src="images/mailvioooooooo.png">
        </div>
        <div class="text-center">
            <h1 class="big-heading text-center"><strong>403 Forbidden</strong></h1>
            <p class="mid-heading">
                <?PHP
                if(isset($_GET['error'])){
                    $e = urldecode($_GET['error']);
                    $e = strip_tags($e);
                    if(strlen($e)> 400) $e = substr($e, 0, 400);
                    echo $e;
                }
                ?>
                <br /><br />
                <strong>Useful links</strong>
                <br /><a href="https://app.mailvio.com/forgot-password">Forgot your password? Click here</a>
                <br /><a href="https://support.kyvio.com">Contact Support (kyvio Support)</a>                 
            </p>
        </div>
    </div>
</div>
</body>
</html>
