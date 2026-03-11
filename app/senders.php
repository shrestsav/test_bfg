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
                <div class="flashMessage" id="topError"></div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div id="mk-dboard-camp-list">
                        <div id="mk-dboard-camp-list-sent" class="pane pane-default pane-no-padding">
                            <h2 class="no-margin-top">Your account senders</h2>
                                <div id="senders-table-container" class="table-responsive text-center">
                                    <table class="table table-hover table-middle no-margin-bottom spacer-top-sm">
                                        <thead>
                                            <tr>
                                                <th class="td-w-xlg">Sender name</th>
                                                <th class="td-w-xlg">Sender email</th>
                                                <th class="td-w-xlg">Sender domain</th>
                                                <th class="td-w-md">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="mk-dboard-camp-sent">
                                        </tbody>
                                    </table>
                                </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div id="mk-dboard-camp-list">
                        <div id="mk-dboard-camp-list-sent" class="pane pane-default pane-no-padding">
                            <h2 class="no-margin-top">Create new sender</h2>
                            <div id="senders-table-container" class="table-responsive text-center">
                                <form id="create-sender-form">
                                    <div class="form-group m-b-md">
                                        <label class=" pull-left text-md control-label">
                                            <span>Sender name</span>
                                        </label>
                                        <span class="input-wrap">
                                            <input type="text" id="sender-name-input" class="form-control" placeholder="" name="name">
                                        </span>
                                    </div>
                                    <div class="form-group m-b-md">
                                        <label class="pull-left text-md control-label">
                                            <span>Sender email</span>
                                        </label>
                                        <span class="input-wrap">
                                            <input type="text" id="sender-email-input" class="form-control" placeholder="" name="email">
                                        </span>
                                    </div>
                                    <button type="button" class="btn btn-primary create-sender"><span>Create new sender</span></button>
                                    <br /><br />Note: creating a new sender might take a while - so please be patient and don't reload the page or click anything!
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
        $(document).ready(function () {
            var spinnerElement = $(".spinner-span");
            var tableSpinner = spinnerElement.clone().removeClass("hidden");
            var formSpinner = spinnerElement.clone().removeClass("hidden");
            var createSenderForm = $("#create-sender-form");
            var tableContainer = $("#senders-table-container");
            var table = tableContainer.find("table").clone();
            var errorContainer = $("#error-container");

            /**
             * Enable loader
             */
            tableContainer.html("").append(tableSpinner);

            /**
             *  Make an ajax call to get the senders for the user
             */
            getSenders();

            $(document).on('click', '.create-sender', function () {
                 formSpinner.removeClass("hidden");
                 createSenderForm.prepend(formSpinner);
                 createSenderForm.find("input, button").attr("disabled", true);

                 var emailInput = $("#sender-email-input");
                 var nameInput = $("#sender-name-input");
                 var emailValue = emailInput.val();
                 var nameValue = nameInput.val();

                 createSender(emailValue, nameValue);
            });

            /**
             * Event to trigger when delete sender buttin is hit
             */
            $(document).on('click', '.delete-sender', function () {
               var senderId = $(this).data("id");
               var senderRow = $(this).closest("tr");

               deleteSender(senderId, senderRow);
            });

            /**
             *  Function to create the user's sender
             *
             *  @param email
             *  @param name
             */
            function createSender(email, name) {
                $.ajax({
                    url: "/sender/actions/createSender",
                    type: "POST",
                    data: {
                        email: email,
                        name: name
                    },
                    dataType: "json",
                    success: function (response) {
                        if (response.errors){
                            formSpinner.addClass("hidden");
                            createSenderForm.find("input, button").attr("disabled", false);
                            errorContainer.removeClass("hidden").text(response.errors);
                        }
                        else {
                            window.location.reload();
                        }
                    },
                    error: function () {
                        formSpinner.addClass("hidden");
                        createSenderForm.find("input, button").attr("disabled", false);
                        errorContainer.removeClass("hidden").text("The system failed to create an account sender. Please contact support at support@kyvio.com")
                    }
                })
            }

            /**
             * Function to get the user's senders
             */
            function getSenders() {
                $.ajax({
                    url: "/sender/actions/getSenders",
                    type: "POST",
                    data: {},
                    dataType : "json",
                    success: function (response) {
                        if (response.errors){
                            errorContainer.removeClass("hidden").text(response.errors);
                        } else {
                            var tableRows = "";
                            var sendersCount = response.senders.length;

                            $.each(response.senders, function (i,v) {
                                tableRows += "<tr>" +
                                    "<td>" + v.name + "</td>" +
                                    "<td>" + v.email + "</td>" +
                                    "<td>" + v.domain+ "</td>" +
                                    "<td>";

                                if (sendersCount > 1){
                                    tableRows += "<a class='btn btn-error delete-sender' data-id=" + v.id + ">" +
                                        "<i class='fa fa-trash'></i>" +
                                        "</a>";
                                }

                                tableRows += "</td></tr>";
                            });

                            tableContainer.find(".spinner-span").remove();
                            tableContainer.append(table).find("tbody").html(tableRows);
                        }
                    },
                    error: function () {
                        errorContainer.removeClass("hidden").text("The system failed to retrieve the account senders. Please contact support at support@kyvio.com");
                    }
                })
            }

            /**
             * Function to delete the given user's sender
             *
             * @param id
             * @param row
             */
            function deleteSender(id, row) {

                $.ajax({
                    url: "/sender/actions/deleteSender",
                    type: "POST",
                    data: { sender_id: id },
                    dataType: "json",
                    success: function (response) {
                        if (response.errors){
                            errorContainer.removeClass("hidden").text(response.errors);
                        } else {
                            row.remove();
                            if ($('.delete-sender').length == 1){
                                $('.delete-sender').remove();
                            }
                            errorContainer.addClass("hidden")
                        }
                    },
                    error: function () {
                        errorContainer.removeClass("hidden").text("The system failed to delete the account sender. Please contact support at support@kyvio.com");
                    }
                })
            }
        })
    </script>
</body>
</html>
