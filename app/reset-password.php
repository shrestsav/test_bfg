<?php
    require_once __DIR__ . '/includes/helpers.php';
    require_once __DIR__ . '/includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    $get = $_GET;

    if (!isset($get['data'])){
        redirect_to_error_page(400, "Missing query params, this page is not directly accessible");
    }

    $data = crypt_data($get['data'], 'decrypt');
    $data = json_decode($data , true);

    if ($data == false){
        redirect_to_error_page(400, "Invalid data, please contact support at support@kyvio.com");
    }

    $currentDate = date('Y-m-d H:i:s');

    if ($currentDate > $data['valid_until']){
        redirect_to_error_page(400, "The link your followed is expired, you will need to re-request your password reset link at mailvio.com/forgot-password");
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
    <link rel="stylesheet" href="customStyles.css" type="text/css">
    <title>Mailvio - Reset password</title>
</head>
<body class="bgforget">
     <div class="parent container">
        <div class="p-2 mb-2 sm-white">
            <div class="text-center">
                <img style="width: 100px;" src="images/mailvioooooooo.png">
            </div>
            <form class="boxreg mx-auto" id="resetpwform" method="POST" action="actions/resetPassword.php">
                <input type="hidden" name="encrypted_data" value="<?php echo $get['data']; ?>" />
                <h2 class="text-center"><strong>Set new password</strong></h2>
                <div id="message"></div>
                <div class="form-group">
                    <label style="color:#aaa" for="email" class="font-weight-bolder">New password</label>
                    <input id="password" class=" form-control " placeholder="*******" type="password" name="password">
                </div>
                <div class="form-group">
                    <label style="color:#aaa" for="email" class="font-weight-bolder">Confirm password</label>
                    <input id="password2" class=" form-control " placeholder="*******" type="password" name="confirm-password">
                </div>
                <div class="text-center">
                    <input class="submitBtn" id="subform" type="submit" name="reset-form" value="Submit">
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" data-backdrop="static" data-keyboard="false" id="resetmodal" tabindex="-1" role="dialog" aria-labelledby="resetmodal" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header">
                <h4 class="modal-title" id="resetmodaltitle">Processing your password reset..</h4>
              </div>
              <div class="modal-body">
                  <div class="text-center">
                    <div class="spinner-border" style="width: 3rem; height: 3rem;" role="status">
                      <span class="sr-only response"></span>
                    </div>
                    <br />Resetting your password...just a second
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
        var finalaction = false;
        $("#subform").click(function(e){
            e.preventDefault();
            var pw1 = $('#password').val();
            var pw2 = $('#password2').val();

            if(pw1 === pw2){
                if(pw1.length < 8){
                    $('#message').html('<div class="alert alert-danger" role="alert">Password must be 8 characters minimum please!</div>');
                }
                else{
                    $('#resetmodal').modal({
                        keyboard: false,
                        backdrop: 'static'
                    });

                    $('#resetmodal').modal('show');
                    $.ajax({
                        type: 'POST',
                        url: 'actions/resetPassword.php',
                        data: $('#resetpwform').serialize(),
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
            }
            else{
                $('#message').html("<div class=\"alert alert-danger\" role=\"alert\">Password confirmation does not match with the password, please make sure they match!</div>");
            }
        });

        $("#gotomailvio").click(function(){
            if(finalaction == true){
                window.location.href='https://app.mailvio.com/login';
            }
            else{
                $('#resetmodal').modal('hide');
                $('#setupresult').html('');
                $('#gotomailvio').html('Go to Mailvio Login');
                $('#gotomailvio').prop('disabled', true);
                $('.spinner-border').show();
            }
        });
    </script>
</body>
</html>
