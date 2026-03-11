<?php
    require_once "middlewares/adminSessionTimeout.php";
    require_once "middlewares/adminAuthenticated.php";
    require_once '../includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     *  Get url query params for filtering the data
     */
    $get = $_GET;

    $urlParamPoolId = isset($get['id']) ? $get['id'] : null;

    /**
     * If user ID is not passed in query params redirect to users page
     */
    if ($urlParamPoolId == null){
        header('Location: /admin/ip-stats');
        exit;
    }

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get ip data
     */
    $getPoolIpSql = "SELECT * FROM pool_ips WHERE id=:id";

    $poolIp = $pdo->query($getPoolIpSql, ['id' => $urlParamPoolId], 1);

    /**
     * If pool ipnot found redirect to users page
     */
    if ($poolIp == false){
        header('Location: /admin/users');
        exit;
    }

    /**
     * Check if referrer page is editUser's page to show errors.
     */
    $updatePoolipErrors = false;

    if (isset($_SERVER['HTTP_REFERER']) && parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH) == "/admin/ip-management"){
        $updatePoolipErrors = $_SESSION['update_poolip_errors'] ?? [];
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once "partials/head.php" ?>
</head>
<body id="page-top">
<?php require_once "partials/navbar.php" ?>
<div id="wrapper">
    <?php require_once "partials/sidebar.php" ?>
    <div id="content-wrapper">
        <div class="container-fluid">
            <h2 class="font-weight-normal">Ip Management</h2>

            <div class="row">
                <div class="col-xl-6 col-sm-6 mb-3">
                    <?php if ($updatePoolipErrors) { ?>
                        <div class="ui error message">
                            <i class="close icon"></i>
                            <div class="header">
                                There were some errors with your submission
                            </div>
                            <ul class="list">
                                <?php foreach ($updatePoolipErrors as $error) { ?>
                                    <li><?= $error ?></li>
                                <?php } ?>
                            </ul>
                        </div>
                    <?php } ?>
                    <form id="poolip-edit-form" method="POST" action="actions/adminEditPoolIp">
                        <input value="<?= $urlParamPoolId ?>" name="id" hidden>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="ip">IP:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="ip" class="form-control" name="ip" value="<?= $poolIp['ip'] ?>">
                                        <label for="ip">IP:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="domain">Domain:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="text" id="domain" class="form-control" name="domain" value="<?= $poolIp['domain'] ?>">
                                        <label for="domain">Domain:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="sandbox">Sandbox:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <div class="ui toggle checkbox">
                                            <input type="checkbox" id="sandbox" name="is_sandbox_ip" <?= $poolIp['is_sandbox_ip'] == 1 ? "checked" : ""?>>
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
                                        <label for="status">Status:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <div class="ui toggle checkbox">
                                            <input type="checkbox" id="status" name="status" <?= $poolIp['status'] == 1 ? "checked" : ""?>>
                                            <label>*warning: if you turn OFF the status all users will be moved to a new IP next time IP pool cron runs.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <label for="level">Level:</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label-group">
                                        <input type="number" id="level" class="form-control" name="level" value="<?= $poolIp['level'] ?>" min="1" max="7">
                                        <label for="level">Level:</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <input type="submit" class="btn btn-primary m-0 m-auto" value="Save Settings">
                        </div>
                    </form>
                    <br>
                    <p class="m-0 m-auto">
                        <b>NOTE:</b> if you are shutting down an IP in an emergency.
                        <br>
                        <b>First:</b> think hard if that is really the best cource of action.
                        <br>
                        <b>Second:</b> after turning it off (AND SAVING IT!) ask a developer to manually run the accountIpPool cron.That will re-calc everybodies
                        <br>
                        Sender score and move user to new IP pool structure with the IP disabled.
                    </p>
                </div>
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
         * On checkbox change set the input value 1 or 0
         */
        $('input[type=checkbox]').on('change', function () {
            if (this.checked === true){
                $(this).attr("checked", true);
            } else {
                $(this).attr("checked", false);
            }
        });
    })
</script>
</body>
</html>

