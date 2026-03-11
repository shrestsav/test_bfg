<?php
    require_once __DIR__ . '/includes/helpers.php';
    require_once __DIR__ . '/includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    $get = $_GET;

    if (!isset($get['data'])){
        redirect_to_error_page(400, "Missing data, this page is not directly accessible");
    }

    $data = crypt_data($get['data'], 'decrypt');
    $data = json_decode($data , true);

    if ($data == false){
        logError("Error decrypting data: |".$get['data']."|", __FILE__, __LINE__);
        redirect_to_error_page(400, "Invalid data, please contact support at support@kyvio.com");
    }

    $email = $data['email'];
    $first_name = $data['first_name'];
    $last_name = $data['last_name'];

    //check if this user is already setup with SIB
    $checkIfUserExistsByEmail = $pdo->selectDataFromDb('users', ['auth_key'], ['email' => $email]);
    if (!empty($checkIfUserExistsByEmail['auth_key']) ){
        redirect_to_error_page(500, "Your account is already setup, please login at <a href=\"https://mailvio.com/login\">mailvio.com/login</a>");
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
    <link rel="stylesheet" href="customStyles.css" type="text/css">
    <title>Mailvio Registration</title>
</head>

<body class="bgreg">
    <div class="container">
        <div class="row">
            <div class="heading col-sm-12 col-md-6">
                <img style="width: 100px;" src="images/mailvioooooooo.png">
                <h1><strong>Register Your Mailvio Account</strong></h1>
                <p>DO NOT SKIP: Watch this video, then register at the right..</p>
                <div class="embed-responsive embed-responsive-4by3">
                    <iframe src="https://player.vimeo.com/video/364788836?title=0&byline=0&portrait=0" style="position:absolute;top:0;left:0;width:100%;height:100%;" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>
                    <script src="https://player.vimeo.com/api/player.js"></script>
                </div>
            </div>
            <div class="col-sm-12 col-md-6">
                <form class="boxreg" id="mailvioRegform" action="" method="post">
                    <input type="hidden" name="encrypted_data" value="<?php echo $get['data']; ?>" />
                    <div class="row">
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input id="email" class="form-control" placeholder="Enter Email" type="email" name="email" value="<?= $email ?>" disabled>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="fname">Password</label>
                                <input id="password" class="form-control" placeholder="password" type="password" name="password" minlength="8" value="" required>
                                <small id="pwHelp" class="form-text text-muted">Min 8 characters!</small>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="fname">First Name</label>
                                <input id="fname" class="form-control" placeholder="Enter First Name" type="text" name="first_name" value="<?= $first_name ?>" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="lname">Last Name</label>
                                <input id="lname" class="form-control" placeholder="Enter Last Name" type="text" name="last_name" value="<?= $last_name ?>" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="sname">Company Name
                                    <strong class="tooltipp">(?)
                                        <span class="tooltipptext">Your official company name</span>
                                    </strong>
                                </label>
                                <input id="cname" class="form-control" placeholder="Company Name" type="text" name="company_name" required>
                            </div>
                        </div>

                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="sname">Sender Name
                                    <strong class="tooltipp">(?)
                                        <span class="tooltipptext">This will be the name from who all your emails are sent. We recommend to use your full name for better open rates. Alternatively you can also use your company name.</span>
                                    </strong>
                                </label>
                                <input id="sname" class="form-control" placeholder="Sender Name" type="text" name="sender_name" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="semail">Sender Email
                                    <strong class="tooltipp">(?)
                                        <span class="tooltipptext">This will be the FROM email address used in your
                                            Mailvio account, this can NOT easily be changed so make sure you set this
                                            correctly</span>
                                    </strong>
                                </label>
                                <input id="semail" class="form-control" placeholder="Enter Sender Email" type="text" name="sender_email" required>
                            </div>
                        </div>
                    </div>
                    <div class="text-center">
                        <input class="submitBtn" id="mailvioregbut" type="submit" value="Register">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" data-backdrop="static" data-keyboard="false" id="registermodal" tabindex="-1" role="dialog" aria-labelledby="registermodal" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header">
                <h4 class="modal-title" id="registermodaltitle">Processing your registration..</h4>
              </div>
              <div class="modal-body">
                  <div class="text-center">
                    <div class="spinner-border" style="width: 3rem; height: 3rem;" role="status">
                      <span class="sr-only response"></span>
                    </div>
                    <br />creating your account...
                    <br />This can take up to a few minutes.
                    <div id="setupresult"></div>
                  </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" id="gotomailvio" disabled>Go to Mailvio Login</button>
              </div>
            </div>
        </div>
    </div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js" integrity="sha384-UO2eT0CpHqdSJQ6hJty5KVphtPhzWj9WO1clHTMGa3JDZwrnQq4sF86dIHNDz0W1" crossorigin="anonymous"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js" integrity="sha384-JjSmVgyd0p3pXB1rRibZUAYoIIy6OrQ6VrjIEaFf/nJGzIxFDsf4x0xIM+B07jRM" crossorigin="anonymous"></script>

<script>
var finalaction = true;
$("#mailvioregbut").click(function(e){
    e.preventDefault();

    var formval = true;
    var pw = $('#password').val();
    if(pw.length < 8){
        $('#pwHelp').html('<div class="alert alert-danger" role="alert">8 characters minimum please!</div>');
        formval = false;
    }

    if(formval === true){
        $('#registermodal').modal({
          keyboard: false,
          backdrop: 'static'
        });
        $('#registermodal').modal('show');
        $.ajax({
            type: 'POST',
            url: 'actions/registerUser.php',
            data: $('#mailvioRegform').serialize(),
            dataType:'JSON',
            contentType: "application/x-www-form-urlencoded",
            success: function(responseData, textStatus, jqXHR) {
                console.log(responseData);
                finalaction = true;
                $('.spinner-border').hide();
                if(responseData.error){
                    $('#setupresult').append('<div class="alert alert-danger" role="alert">'+responseData.error+'</div>');
                }
                if(responseData.success){
                    $('#setupresult').append('<div class="alert alert-success" role="alert">'+responseData.success+'</div>');
                }
                else{
                    //no success at all
                    $('#gotomailvio').html('Close and try again');
                    finalaction = false;
                }
                $('#gotomailvio').prop('disabled', false);
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.log(errorThrown);
                $('#setupresult').append('<div class="alert alert-danger" role="alert">'+textStatus+'</div>');
                finalaction = false;
                $('#gotomailvio').prop('disabled', false);
            }
        });
}
});
$("#gotomailvio").click(function(){
    if(finalaction == true){
        window.location.href='https://mailvio.com/login';
    }
    else{
        $('#registermodal').modal('hide');
        $('#setupresult').html('');
        $('#gotomailvio').html('Go to Mailvio Login');
        $('#gotomailvio').prop('disabled', true);
        $('.spinner-border').show();
    }
});
</script>
</body>
</html>
