<?php
    require_once "middlewares/adminSessionTimeout.php";
    require_once "middlewares/adminAuthenticated.php";
    require_once '../includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get all users from db
     */
    $sql = "SELECT u.*, eu.sent, eu.unique_views, eu.complaints, eu.soft_bounces + eu.hard_bounces AS bounces
          FROM users AS u
          LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
          WHERE eu.type = 'total'
          OR eu.type IS NULL";

    $users = $pdo->query($sql , [], 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once "partials/head.php" ?>
    <!-- Custom styles and scripts used only on this page -->
    <link href="assets/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <script src="assets/js/jquery.dataTables.min.js"></script>
    <script src="assets/js/dataTables.bootstrap4.min.js"></script>
</head>
<body id="page-top">
    <?php require_once "partials/navbar.php" ?>
    <div id="wrapper">
        <!-- Sidebar -->
        <?php require_once "partials/sidebar.php" ?>
        <div id="content-wrapper">
            <div class="container-fluid">
                <!-- DataTables Example -->
                <div class="card mb-3">
                    <div class="card-header h4">
                        <span>Users</span>
                        <span>
                            <a class="btn btn-primary float-right" href="/admin/createUser">Add new user</a>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <div class="ui error message error-messages d-none">
                                <i class="close icon"></i>
                                <div class="header">
                                    There were some errors with your submission
                                </div>
                                <ul class="list">
                                </ul>
                            </div>
                            <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Sender Score</th>
                                    <th>Open Rate</th>
                                    <th>Bounce Rate</th>
                                    <th>Spam Rate</th>
                                    <th>Flags</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                foreach ($users as $user) {
                                ?>
                                <tr>
                                    <td><?= $user['id'] ?></td>
                                    <td><?= $user['first_name'] ?> <?= $user['last_name']?></td>
                                    <td><?= $user['email'] ?> </td>
                                    <td><?= $user['sender_score'] ?></td>
                                    <td>
                                        <?PHP
                                            if($user['sent'] - $user['bounces'] > 0){
                                                echo number_format(($user['unique_views'] / ($user['sent'] - $user['bounces'])) * 100, 1);
                                            }
                                            else{
                                                echo "0";
                                            }
                                        ?>%
                                    </td>
                                    <td>
                                        <?= $user['sent'] == 0
                                            ? 0
                                            : number_format(($user['bounces'] / $user['sent']) * 100, 1) ?>
                                        %
                                    </td>
                                    <td><?= $user['sent'] == 0
                                            ? 0
                                            : number_format(($user['complaints'] / $user['sent']) * 100, 1) ?>
                                        %
                                    </td>
                                    <td>
                                        <?= $user['open_rate_review'] != 0 ? 'Open rate review' : '' ?><br>
                                        <?= $user['spam_review'] != 0 ? 'Spam review' : '' ?><br>
                                        <?= $user['onboarding_period'] == 1 ? 'Onboarding period' : '' ?><br>
                                        <?= $user['sleep_account'] == 1 ? 'Sleep Account' : '' ?>
                                    </td>
                                    <td>
                                        <a href="/admin/editUser?id=<?= $user['id'] ?>">
                                            <i class="fa fa-lg fa-edit"></i>
                                        </a>
                                        <a href="/admin/actions/adminDeleteUser?id=<?= $user['id'] ?>" class="delete-user">
                                            <i class="fa fa-lg fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <!-- /.container-fluid -->
        </div>
        <!-- /.content-wrapper -->
    </div>
    <!-- /#wrapper -->
    <div class="ui dimmer modals page transition hidden">
        <div class="ui tiny modal transition hidden delete-user-modal">
            <div class="header">
                Delete account with email: <i class="user-email"></i>
            </div>
            <div class="content">
                <p>Are you sure you want to delete the account ?</p>
                <p>This can NOT be undone!</p>
            </div>
            <div class="actions">
                <div class="ui negative button">
                    No
                </div>
                <div class="ui positive right labeled icon button">
                    Yes<i class="checkmark icon"></i>
                </div>
            </div>
        </div>
    </div>
    <script>
        /**
         * init the datatables for users table
         * */
        $('#usersDataTable').dataTable({
            "columns": [
                null,
                null,
                null,
                { "searchable": false },
                { "searchable": false },
                { "searchable": false },
                { "searchable": false },
                { "searchable": false, "orderable": false },
                { "searchable": false, "orderable": false }
            ],
            "pageLength": getCookie('usersTableLenght'),
            "lengthMenu": [50, 100, 500]
        });

        /**
         * Delete user with confirm modal
         */
        $(document).on('click', '.delete-user', function (e) {
            e.preventDefault();

            var modalElement = $('.delete-user-modal');
            var element = $(this);
            var email = element.closest("tr").find("td:nth-child(3)").text();

            modalElement.find('.user-email').text(email);

            modalElement.modal({
                onApprove : function() {

                    var errorMessagesElement = $('.error-messages');

                    $.ajax({
                        type: "GET",
                        url: element.attr('href'),
                        dataType:'JSON',
                        contentType: "application/x-www-form-urlencoded",
                        data: {},
                        success: function (response) {
                            if (response.errors){
                                errorMessagesElement.removeClass("d-none");
                                errorMessagesElement.find('ul').html("");

                                $.each(response.errors, function (i,v) {
                                    errorMessagesElement.find('ul').append("<li>" + v + "</li>");
                                });
                            } else {
                                errorMessagesElement.addClass("d-none");
                                element.closest("tr").remove();
                            }
                        }
                    });
                }
            }).modal('show');
        });

        /**
         * On table length select store the selected value in cookie
         */
        $(document).on('change', 'select[name=usersDataTable_length]', function () {
            var selectedLength = $(this).find('option:selected').val();

            setCookie('usersTableLenght', selectedLength);
        });

        /**
         * Function to set a cookie
         * @param name
         * @param value
         * @param days
         */
        function setCookie(name,value,days = 30) {
            var date = new Date();
            date.setTime(date.getTime()+(days*24*60*60*1000));
            var expires = "; expires="+ date.toGMTString();
            document.cookie = name+"="+value+expires+"; path=/";
        }
        /**
         * Function to get a cookie
         * @param name
         * @returns {*}
         */
        function getCookie(name) {
            var nameEQ = name + "=";
            var ca = document.cookie.split(';');
            for(var i=0;i < ca.length;i++) {
                var c = ca[i];
                while (c.charAt(0)==' ') c = c.substring(1,c.length);
                if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
            }
            return null;
        }
    </script>
</body>
</html>
