<?php
    require_once "middlewares/adminSessionTimeout.php";
    require_once "middlewares/adminAuthenticated.php";
    require_once '../includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();
    $sql = "SELECT * FROM products WHERE mpz_plan_id IS NOT NULL AND status ='1'";
    $activeProducts = $pdo->query($sql, [], 2);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once "partials/head.php" ?>
</head>
<body id="page-top">
<?php require_once "partials/navbar.php" ?>
<div id="wrapper">

    <!-- Sidebar -->
    <?php require_once "partials/sidebar.php" ?>
    <div id="content-wrapper">
        <div class="container-fluid">
            <h2 class="font-weight-normal">Users - New</h2>
            <div class="row">
                <div class="col-xl-6 col-sm-6 mb-3">
                    <h3 class="font-weight-normal">User details</h3>
                    <div class="ui error message error-messages d-none">
                        <i class="close icon"></i>
                        <div class="header">
                            There were some errors with your submission
                        </div>
                        <ul class="list">
                        </ul>
                    </div>
                    <form id="create-user-form">
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="email">(payment) Email:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="email" id="email" class="form-control" name="email" required="required">
                                        <label for="email">(payment) Email:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="password">Password:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="password" id="password" class="form-control" name="password" required="required">
                                        <label for="password">Passowrd:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="company-name">Account name:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="company-name" class="form-control" name="company_name" required="required">
                                        <label for="company-name">Account name:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="first-name">First name:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="first-name" class="form-control" name="first_name" required="required">
                                        <label for="first-name">First name:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="last-name">Last name:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="last-name" class="form-control" name="last_name" required="required">
                                        <label for="last-name">Last name:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="country">Country:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="country" class="form-control" name="country">
                                        <label for="country">Country:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="city">City:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="city" class="form-control" name="city">
                                        <label for="city">City:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="zip">Zip:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="zip" class="form-control" name="zip">
                                        <label for="zip">Zip:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="open-rate-review">Open rate review:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <div class="ui toggle checkbox">
                                            <input type="checkbox" id="open-rate-review" name="open_rate_review">
                                            <label></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="spam-rate-review">Spam rate review:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <div class="ui toggle checkbox">
                                            <input type="checkbox" id="spam-rate-review" name="spam_rate_review">
                                            <label></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="onboarding-period">Onboarding period:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <div class="ui toggle checkbox">
                                            <input type="checkbox" id="onboarding-period" name="onboarding_period" checked="checked">
                                            <label></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="product_ids[]" class="product_ids">
                    </form>
                </div>
                <div class="col-xl-6 col-sm-6 mb-3">
                    <h3 class="font-weight-normal">Subscriptions/Products</h3>
                    <div class="form-group">
                        <h4 class="font-weight-normal">Select Products:</h4>
                        <div class="form-group">
                            <select class="form-control products-dropdown pre-scrollable">
                                <option value="">Select a product</option>
                                <?php foreach ($activeProducts as $product){ ?>
                                <option
                                    value="<?= $product['id'] ?>"
                                    data-email-credits="<?= $product['email_credits'] ?>"
                                    data-sms-credits="<?= $product['sms_credits'] ?>"
                                    data-period="<?= $product['period'] ?>">
                                    <?= $product['name'] ?> ( <?= $product['price'] ?> $)
                                </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mt-5">
                        <h3 class="font-weight-normal">User will receive these credits:</h3>
                        <p class="email-recurring">Email recurring: <span>0</span></p>
                        <p class="email-onetime">Email onetime: <span>0</span></p>
                        <br>
                        <p class="sms-recurring">SMS recurring: <span>0</span></p>
                        <p class="sms-onetime">SMS onetime: <span>0</span></p>
                    </div>
                </div>
            </div>
            <div class="ui segment loading d-none">
                <p></p>
                <div class="ui active inverted dimmer">
                    <div class="ui loader"></div>
                </div>
            </div>
            <div class="row">
                <button class="btn btn-primary m-0 m-auto create-user-btn">Create User</button>
            </div>

        </div>
        <!-- /.container-fluid -->
    </div>
    <!-- /.content-wrapper -->
</div>
<!-- /#wrapper -->
<script>
    $(document).ready(function(){
        /**
         * Event which will trigger when Create User button is clicked to submit the form
         */
        $('.create-user-btn').on('click', function () {

            var isFormValid = true;
            var formElement = $("#create-user-form");

            $('input[required=required]').each(function (i,v) {
                let element = $(v);

                if (v.checkValidity() === false){
                    element.addClass('border-danger');
                    isFormValid = false;
                }else {
                    element.removeClass('border-danger');
                }
            });

            /**
             *  Check if at least 1 product is selected
             */
            var selectedProducts = $('.product_ids').val();
            var selectProductsElement = $('.products-dropdown');

            if (selectedProducts.length === 0){
                isFormValid = false;
                selectProductsElement.addClass('border-danger');
            } else {
                isFormValid = true;
                selectProductsElement.removeClass('border-danger');
            }

            if (isFormValid === true){
                var formData = formElement.serialize();
                var loadingElement = $('.loading');
                var formInputs = $('input, checkbox, button.create-user-btn, select.products-dropdown');
                var errorMessagesElement = $('.error-messages');

                // add loading to page to disable/readonly
                loadingElement.removeClass('d-none');
                formInputs.attr('disabled', true);

                $.ajax({
                    type: "POST",
                    url: "/admin/actions/adminCreateUser",
                    dataType:'JSON',
                    contentType: "application/x-www-form-urlencoded",
                    data: formData,
                    success: function (response) {

                        if (response.errors){
                            loadingElement.addClass('d-none');
                            formInputs.attr('disabled', false);
                            errorMessagesElement.removeClass("d-none");
                            errorMessagesElement.find('ul').html("");

                            $.each(response.errors, function (i,v) {
                                errorMessagesElement.find('ul').append("<li>" + v + "</li>");
                            });
                        } else {
                            window.location.href = "/admin/users";
                        }
                    },
                    error : function (XMLHttpRequest, textStatus, errorThrown) {
                        loadingElement.addClass('d-none');
                        formInputs.attr('disabled', false);
                        errorMessagesElement.removeClass("d-none");
                        errorMessagesElement.find('ul').html("");
                        errorMessagesElement.find('ul').append("<li>" + errorThrown + "</li>");
                    }
                })
            }
        });

        /**
         * On products selection calculate the credits and show in page
         */
        $('.products-dropdown').on('change', function () {

            var selectedProducts = $(this).find("option:selected");
            var productIds = [];
            var emailRecurringCredits = 0;
            var smsRecurringCredits = 0;
            var emailOnetimeCredits = 0;
            var smsOnetimeCredits = 0;

            $.each(selectedProducts, function(i,v){
                var id = $(v).val();
                var period = $(v).data('period');
                var emailCredits = $(v).data('email-credits');
                var smsCredits = $(v).data('sms-credits');

                productIds.push(id);

                /**
                 * if period is onetime (3)
                 */
                if (period === 3){
                    emailOnetimeCredits += emailCredits;
                    smsOnetimeCredits += smsCredits;
                } else {
                    emailRecurringCredits += emailCredits;
                    smsRecurringCredits += smsCredits;
                }
            });

            $('.email-recurring span').text(emailRecurringCredits);
            $('.sms-recurring span').text(smsRecurringCredits);
            $('.email-onetime span').text(emailOnetimeCredits);
            $('.sms-onetime span').text(smsOnetimeCredits);

            $('.product_ids').val(productIds);
        });
        /**
         * On checkbox change set the input value 1 or 0
         */
        $('input[type=checkbox]').on('change', function () {
            if (this.checked === true){
                $(this).attr("checked", true);
            } else {
                $(this).attr("checked", false);
            }
        })
    })
</script>
</body>
</html>

