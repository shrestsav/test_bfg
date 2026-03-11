<?php
    require_once __DIR__ . '/includes/helpers.php';
    require_once "sender/middlewares/dashboardAuthenticated.php";
    require_once 'includes/Database.php';
    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];
    if(!empty($user['mpz_username'])) {
        // User already registred
         redirect_to_error_page(400, "You already have a Mailvio v2 account. You can not register another account.");
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
    <link rel="stylesheet" href="customStyles.css" type="text/css">
    <title>Mailvio v2 Registration</title>
</head>

<body class="bgreg">
    <div class="container">
        <div class="row">
            <div class="heading col-sm-12 col-md-6">
                <img style="width: 100px;" src="images/mailvioooooooo.png">
                <h1><strong>Register Your Mailvio v2 Account</strong></h1>
                <p>
                <strong>Why are we asking you to register (again) for a Mailvio v2 account?</strong>
                <br />Mailvio v2 is completely rebuild from the ground up, this means it is a complete new app. And in Mailvio v1 we took the (obvious) decision to not save your password in plain text but in a hashed string. That means we can compare your password to check if it is correct but we have no way of knowing your password. In Mailvio v2 we use another (even stronger) encryption so we can't just copy over your password, hence you need to set it yourself.
                <br /><br />Long story short; it is what is best for your security.
                </p>
            </div>
            <div class="col-sm-12 col-md-6">
                <form class="boxreg" id="mailvioRegform" action="" method="post">
                    <div class="row">
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input id="email" class="form-control" placeholder="Enter Email" type="email" name="email" value="<?= $user['email'] ?>" disabled>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="fname">Password</label>
                                <input id="password" class="form-control" placeholder="Password" type="password" name="password" minlength="8" value="" required>
                                <small id="pwHelp" class="form-text text-muted">Min 8 characters!</small>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="fname">Confirm Password</label>
                                <input id="password" class="form-control" placeholder="Confirm Password" type="password" name="confirm_password" minlength="8" value="" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="fname">First Name</label>
                                <input id="fname" class="form-control" placeholder="Enter First Name" type="text" name="first_name" value="<?= $user['first_name'] ?>" required disabled>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="lname">Last Name</label>
                                <input id="lname" class="form-control" placeholder="Enter Last Name" type="text" name="last_name" value="<?= $user['last_name'] ?>" required disabled>
                            </div>
                        </div>
                        <div class="col-12 col-sm-12 col-md-12">
                            <div class="form-group">
                                <label for="sname">Company Name
                                </label>
                                <input id="cname" class="form-control" placeholder="Company Name" type="text" name="account_name" value="<?= $user['company_name'] ?? '' ?>" required>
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
                    <div class="spinner-border1">
                        <br />creating your account...
                        <br />This can take up to a few minutes.
                    </div>
                    <div id="setupresult"></div>
                  </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" id="gotomailvio" disabled>Go to Mailvio2</button>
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
            url: 'actions/registerMpzUser.php',
            data: $('#mailvioRegform').serialize(),
            dataType:'JSON',
            contentType: "application/x-www-form-urlencoded",
            success: function(responseData, textStatus, jqXHR) {
                console.log(responseData);
                finalaction = true;
                $('.spinner-border').hide();
                $('.spinner-border1').hide();
                if(responseData.error){
                    $('#setupresult').append('<div class="alert alert-warning" role="alert">'+responseData.error+'</div>');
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
        window.location.href='/v1-or-v2';
    }
    else{
        $('#registermodal').modal('hide');
        $('#setupresult').html('');
        $('#gotomailvio').html('Go to Mailvio2');
        $('#gotomailvio').prop('disabled', true);
        $('.spinner-border').show();
        $('.spinner-border1').show();
    }
});
</script>
</body>
</html>
