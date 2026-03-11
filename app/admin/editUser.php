<?php
    require_once "middlewares/adminSessionTimeout.php";
    require_once "middlewares/adminAuthenticated.php";
    require_once '../includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();
    $config = getConfigs();
    //errorLog('Debug config var: '.json_encode($config), 'DEBUG', __FILE__, __LINE__);

    /**
     *  Get url query params for filtering the data
     */
    $get = $_GET;

    $urlParamUserId = isset($get['id']) ? $get['id'] : null;
    $urlParamPeriod = isset($get['p']) ? $get['p'] : null;
    $urlParamQuery = isset($get['q']) ? $get['q'] : null;

    /**
     * If user ID is not passed in query params redirect to users page
     */
    if ($urlParamUserId == null){
        header('Location: /admin/users');
        exit;
    }

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get user data
     */
    $getUserSql = "SELECT u.*,uc.email_credits,uc.email_ot_credits,uc.sms_credits,uc.sms_ot_credits,uc.daily_limit,uc.max_contacts, u.note
                  FROM users AS u
                  LEFT JOIN user_credits as uc ON u.id = uc.user_id
                  WHERE u.id=:userId ";

    $user = $pdo->query($getUserSql, ['userId' => $urlParamUserId], 1);
    // Get all products
    $sql = "SELECT * FROM products WHERE mpz_plan_id IS NOT NULL AND status ='1'";
    $activeProducts = $pdo->query($sql, [], 2);
    /**
     * If user not found redirect to users page
     */
    if ($user == false){
        header('Location: /admin/users');
        exit;
    }

    /**
     * Get user's subscriptions with products
     */
    $getUserSubscriptionsSql = "SELECT s.id, s.status, p.name, p.price, s.period, s.expire_date, p.id as prodid, s.created_at, s.subscription_id
                                FROM subscriptions as s
                                LEFT JOIN products as p ON s.product_id = p.id
                                WHERE user_id=:userId";

    $userSubscriptions = $pdo->query($getUserSubscriptionsSql, [':userId' => $urlParamUserId], 2);
    //lets determien if user is unlimited user or not
    $userIsUnlimited = false;
    foreach($userSubscriptions as $k => $row){
        if(in_array($row['prodid'], $config["mailviounlimproduct"])){
            $userIsUnlimited = true;
            break;
        }
    }

    //retrieve total amount spend by this user
    $sql = "SELECT amount, currency, type FROM transactions WHERE buyer_email = :userEmail ";
    $userTransactions = $pdo->query($sql, [':userEmail' => $user['email'] ], 2);
    $userTotalSpent = [];
    $addToAmountTypes = ['order.success', 'SALE','order.subscription_payment','BILL','sales','subscription-payment'];
    $deductFromAmountTypes = ['RFND','CGBK','refund'];
    if(is_array($userTransactions)){
        foreach($userTransactions as $k => $row){
            if(in_array($row['type'], $addToAmountTypes)){
                if(!isset($userTotalSpent[$row['currency']]) ) $userTotalSpent[$row['currency']] = 0;
                $userTotalSpent[$row['currency']] = $userTotalSpent[$row['currency']] + $row['amount'];
            }
            if(in_array($row['type'], $deductFromAmountTypes) ){
                if(!isset($userTotalSpent[$row['currency']]) ) $userTotalSpent[$row['currency']] = 0;
                $userTotalSpent[$row['currency']] = $userTotalSpent[$row['currency']] - $row['amount'];
            }
        }
    }


    /**
     * Get all email usage records from db based on query params (filters)
     */
    switch ($urlParamPeriod){
        case "day":
            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage
                                     WHERE user_id = :userId
                                     AND DATE(created_at)=:date
                                     AND type = 'day'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['userId' => $urlParamUserId,'date' => $urlParamQuery], 2);
            break;
        case "week":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getWeekFromQueryParam = explode('-', $urlParamQuery)[1];

            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage
                                     WHERE user_id = :userId
                                     AND YEAR(DATE(created_at)) = :year
                                     AND WEEK(DATE(created_at)) = :week
                                     AND type='week'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['userId' => $urlParamUserId, 'year' => $getYearFromQueryParam, 'week' => $getWeekFromQueryParam], 2);
            break;
        case "month":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getMonthFromQueryParam = explode('-', $urlParamQuery)[1];
            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage
                                     WHERE user_id = :userId
                                     AND YEAR(date(created_at))=:year
                                     AND MONTH(date(created_at))=:month
                                     AND type = 'month'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['userId' => $urlParamUserId, 'year' => $getYearFromQueryParam,'month' => $getMonthFromQueryParam], 2);
            break;
        default:
            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage
                                     WHERE user_id = :userId
                                     AND type = 'total'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['userId' => $urlParamUserId], 2);
            break;
    }

    /**
     * Generate the totals for email usage stats
     */
    $emailUsageReportsTotals = [
        'sent'              => [ 'value' => 0, 'title' => 'Emails Sent'],
        'delivered'         => [ 'value' => 0, 'title' => 'Emails Delivered'],
        'complaints'        => [ 'value' => 0, 'title' => 'Spam Complaints'],
        'hard_bounces'      => [ 'value' => 0, 'title' => 'Hard Bounces'],
        'soft_bounces'      => [ 'value' => 0, 'title' => 'Soft Bounces'],
        'blocked'           => [ 'value' => 0, 'title' => 'Emails Blocked'],
        'invalid'           => [ 'value' => 0, 'title' => 'Emails Invalid'],
        'unsubscribed'      => [ 'value' => 0, 'title' => 'Emails Unsubscribed'],
        'unique_clicks'     => [ 'value' => 0, 'title' => 'Unique Clicks'],
        'unique_views'      => [ 'value' => 0, 'title' => 'Unique Views'],
        'viewed'            => [ 'value' => 0, 'title' => 'Viewed'],
        'clickers'          => [ 'value' => 0, 'title' => 'Clicked']
    ];

    /**
     * Loop over all reports to calculate the totals
     */
    foreach ($emailUsageReports as $report){
        foreach (array_keys($emailUsageReportsTotals) as $titleKey){
            $emailUsageReportsTotals[$titleKey]['value'] += $report[$titleKey];
        }
    }

    /**
     * Loop over the totals and calculate the rate in %
     */
    foreach ($emailUsageReportsTotals as $titleKey => &$total){
        if ($titleKey == 'sent') continue;

        if (in_array($titleKey, ['delivered', 'blocked', 'invalid'])){
            $totalSentEmails = $emailUsageReportsTotals['sent']['value'];

            if ($totalSentEmails == 0) {
                $total['percentage'] = 0;
            } else {
                $total['percentage'] = number_format(( $total['value'] / $totalSentEmails ) * 100, 1);
            }
        } else {
            $totalDeliveredEmails = $emailUsageReportsTotals['delivered']['value'];

            if ($totalDeliveredEmails == 0){
                $total['percentage'] = 0;
            } else {
                $total['percentage'] = number_format(( $total['value'] / $totalDeliveredEmails ) * 100, 1);
            }
        }
    }

    /**
     * Check if referrer page is editUser.php's page to show errors.
     */
    $updateUserErrors = false;
    $updateUserCreditsErrors = false;
    $updateUserSubscriptionErrors = false;
    if (isset($_SERVER['HTTP_REFERER']) && parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH) == "/admin/editUser" || empty($_SERVER['HTTP_REFERER'])){
        $updateUserErrors = $_SESSION['update_user_errors'] ?? [];
        $updateUserCreditsErrors = $_SESSION['update_user_credits_errors'] ?? [];
        $updateUserSubscriptionErrors = $_SESSION['update_user_subscription_errors'] ?? [];
        unset($_SESSION['update_user_subscription_errors'], $_SESSION['update_user_errors'], $_SESSION['update_user_credits_errors']);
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
        <!-- Sidebar -->
        <?php require_once "partials/sidebar.php" ?>
        <div id="content-wrapper">
            <div class="container-fluid">
                <h2 class="font-weight-normal">Users - #<?= $urlParamUserId ?></h2>
                <div class="row">
                    <div class="col-xl-3 col-sm-3 mb-3 d-inline-flex">
                        <h3 class="pl-5 pr-5">Period</h3>
                        <div class="form-group">
                            <select class="form-control period-dropdown">
                                <option value="total">All Time</option>
                                <option value="day" <?= $urlParamPeriod == 'day' ? "selected" : ""?> >Daily</option>
                                <option value="week" <?= $urlParamPeriod == 'week' ? "selected" : ""?> >Weekly</option>
                                <option value="month" <?= $urlParamPeriod == 'month' ? "selected" : ""?> >Monthly</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-xl-9 col-sm-9 mb-3">
                        <div id="calendar"></div>
                    </div>
                </div>
                <div class="row">
                    <?php foreach ($emailUsageReportsTotals as $titleKey => $total) { ?>
                        <div class="col-xl-3 col-sm-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="font-weight-bold">
                                        <span><?= $total['title'] ?></span>
                                        <span class="float-right font-weight-italic"><?= isset($total['percentage']) ? $total['percentage'] . "%" : false ?></span>
                                    </div>
                                </div>
                                <div class="card-footer clearfix">
                                    <?= $total['value'] ?>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <div class="row">
                    <div class="col-xl-6 col-sm-6 mb-3">
                        <h3 class="font-weight-normal">User details</h3>
                        <?php if ($updateUserErrors) { ?>
                            <div class="ui error message">
                                <i class="close icon"></i>
                                <div class="header">
                                    There were some errors with your submission
                                </div>
                                <ul class="list">
                                    <?php foreach ($updateUserErrors as $error) { ?>
                                        <li><?= $error ?></li>
                                    <?php } ?>
                                </ul>
                            </div>
                        <?php } ?>
                        <form id="user-edit-form" method="POST" action="actions/adminEditUser.php">
                            <input value="<?= $urlParamUserId ?>" name="user_id" hidden>
                            <div class="form-group">
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <label for="email">(payment) Email:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <input type="email" id="email" class="form-control" value="<?= $user['email'] ?>" readonly>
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
                                            <input type="password" id="password" autocomplete="off" class="form-control" name="password" value="">
                                            <label for="password">Password:</label>
                                        </div>
                                        <small>Only fill out this field if you need to CHANGE the password</small>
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
                                            <input type="password" id="password" autocomplete="off" class="form-control" name="password" value="">
                                            <label for="password">Password:</label>
                                        </div>
                                        <small>Only fill out this field if you need to CHANGE the password</small>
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
                                            <input type="text" id="first-name" class="form-control" name="first_name" value="<?= $user['first_name'] ?>">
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
                                            <input type="text" id="last-name" class="form-control" name="last_name" value="<?= $user['last_name'] ?>">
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
                                            <input type="text" id="country" class="form-control" name="country" value="<?= $user['country'] ?>">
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
                                            <input type="text" id="city" class="form-control" name="city" value="<?= $user['city'] ?>">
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
                                            <input type="text" id="zip" class="form-control" name="zip" value="<?= $user['zip'] ?>">
                                            <label for="zip">Zip:</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <label for="sender_score">Sender score:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <input type="text" id="sender_score" class="form-control" name="sender_score" value="<?= $user['sender_score'] ?>">
                                            <label for="sender_score">Sender score:</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <label for="mass-campaign-access">Mass Campaign Access:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <div class="ui toggle checkbox">
                                                <input type="checkbox" id="mass-campaign-access" name="can_mass_campaign" <?= $user['can_mass_campaign'] != 0 ? "checked" : ""?> >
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
                                            <label for="open-rate-review">Open rate review:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <div class="ui toggle checkbox">
                                                <input type="checkbox" id="open-rate-review" name="open_rate_review" <?= $user['open_rate_review'] != 0 ? "checked" : ""?> >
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
                                                <input type="checkbox" id="spam-rate-review" name="spam_review" <?= $user['spam_review'] != 0 ? "checked" : ""?> >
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
                                                <input type="checkbox" id="onboarding-period" name="onboarding_period" <?= $user['onboarding_period'] == 1 ? "checked" : ""?> >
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
                                            <label for="created_at">Created at:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <input type="datetime" id="created_at" class="form-control" name="created_at" value="<?= $user['created_at'] ?>">
                                            <label for="created_at">Created at:</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <label for="updated_at">Last updated at:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <input type="datetime" id="updated_at" class="form-control" name="updated_at" value="<?= $user['updated_at'] ?>">
                                            <label for="updated_at">Last updated at:</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <label for="deleted_at">Deleted at:</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label-group">
                                            <input type="datetime" id="deleted_at" class="form-control" name="deleted_at" value="<?= $user['deleted_at'] ?>">
                                            <label for="deleted_at">Deleted at:</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="form-row">
                                    <div class="col-md-12">
                                        Note:
                                        <div class="form-label-group">
                                            <textarea name="note" class="form-control" rows="10" placeholder="Note"><?= $user['note'] ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <input type="submit" class="btn btn-primary m-0 m-auto submit-edit-form" value="Save changes">
                            </div>
                        </form>
                    </div>
                    <div class="col-xl-6 col-sm-6 mb-3">
                        <h3 class="font-weight-normal">Subscriptions</h3>
                        <div class="table-responsive">
                            <?php if ($updateUserSubscriptionErrors) { ?>
                                <div class="ui error message">
                                    <i class="close icon"></i>
                                    <div class="header">
                                        There were some errors with your submission
                                    </div>
                                    <ul class="list">
                                        <?php foreach ($updateUserSubscriptionErrors as $error) { ?>
                                            <li><?= $error ?></li>
                                        <?php } ?>
                                    </ul>
                                </div>
                            <?php } ?>
                            <form id="user-subscription-edit-form" method="POST" action="actions/adminEditUserSubscription.php">
                                <input value="<?= $urlParamUserId ?>" name="user_id" hidden>
                                <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        <th>Status</th>
                                        <th>Subscription Id</th>
                                        <th>Amount</th>
                                        <th>Type</th>
                                        <th>Dates</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                            $subscriptionStatusTexts = [0 => 'Off', 1 => 'On', 2 => 'Paused', 3 => 'Refunded', 4=> 'Cancelled'];
                                            foreach ($userSubscriptions as $subscription) {
                                        ?>
                                        <tr>
                                            <td><?= $subscription['id'] ?></td>
                                            <td>
                                                <select class="form-control products-dropdown pre-scrollable" name="product[<?= $subscription['id'] ?>]">
                                                    <?php foreach ($activeProducts as $product){ ?>
                                                        <option
                                                            value="<?= $product['id'] ?>" <?php echo ($subscription['prodid'] == $product['id']) ? "selected":""; ?>>
                                                            <?= $product['name'] ?> ( <?= $product['price'] ?> $)
                                                        </option>
                                                    <?php } ?>
                                                </select>

                                            </td>
                                            <td>
                                                <select name="status[<?= $subscription['id'] ?>]">
                                                    <option value="">Select One</option>
                                                    <option <?php echo ($subscription['status'] ==0) ? "selected":""; ?> value="0">Off</option>
                                                    <option <?php echo ($subscription['status'] ==1) ? "selected":""; ?> value="1">On</option>
                                                    <option <?php echo ($subscription['status'] ==3) ? "selected":""; ?> value="3">Refunded</option>
                                                    <option <?php echo ($subscription['status'] ==4) ? "selected":""; ?> value="4">Cancelled</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="subscription_id[<?= $subscription['id'] ?>]" value="<?= $subscription['subscription_id'] ?>" ></td>
                                            <td><?= $subscription['price'] ?></td>
                                            <td><?= $subscription['period'] ?></td>
                                            <td>
                                                <div class="form-group">
                                                    <div class="form-row">
                                                        <div class="form-label-group">
                                                            <input type="datetime" class="form-control" name="created_date" value="<?= $subscription['created_at'] ?>" disabled>
                                                            <label for="expire_date_<?= $subscription['id'] ?>">Created at: </label>
                                                        </div>
                                                    </div>
                                                    <div class="form-row">
                                                        <div class="form-label-group">
                                                            <input type="datetime" id="expire_date_<?= $subscription['id'] ?>" class="form-control" name="expire_date[<?= $subscription['id'] ?>]" value="<?= $subscription['expire_date'] ?>">
                                                            <label for="expire_date_<?= $subscription['id'] ?>">Expires at: </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                            }
                                        ?>
                                    </tbody>
                                </table>
                                <div class="text-center">
                                    <input type="submit" class="btn btn-primary m-0 m-auto submit-credit-form" value="Save changes">
                                </div>
                            </form>
                        </div>
                        <div class="form-group mt-5">
                            <p class="total-spent">Total spent:<br />
                            <?php
                            if(is_array($userTotalSpent) && count($userTotalSpent) > 0){
                                foreach($userTotalSpent as $cur => $amount){
                                    echo "$amount $cur<br />";
                                }
                            }
                            else{
                                echo "0 USD";
                            }
                            ?>
                            </span></p>
                        </div>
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

            var url = new URL(window.location.href);
            var urlParams = url.searchParams;

            let urlIdParam = urlParams.get('id');
            let urlPeriodParam = urlParams.get('p');
            let urlQueryParam = urlParams.get('q');

            renderCalendarOnPageLoad();
            /**
             * Function to render calendar if there is a filter set
             */
            function renderCalendarOnPageLoad() {

                switch(urlPeriodParam) {
                    case 'day':
                        renderDayViewCalendar(urlQueryParam);
                        break;
                    case 'week':
                        renderWeekViewCalendar(urlQueryParam);
                        break;
                    case 'month':
                        renderMonthViewCalendar(urlQueryParam);
                        break;
                    default:
                        break;
                }
            }
            /**
             * On period change switch between calendar types
             */
            $('.period-dropdown').on('change', function () {

                var selectedValue = $(this).find('option:selected').val();

                var initialDate = null;

                if(selectedValue === urlPeriodParam){
                    initialDate = urlQueryParam;
                }

                switch(selectedValue) {
                    case 'day':
                        renderDayViewCalendar(initialDate);
                        break;
                    case 'week':
                        renderWeekViewCalendar(initialDate);
                        break;
                    case 'month':
                        renderMonthViewCalendar(initialDate);
                        break;
                    default:
                        window.location.href = "/admin/editUser?id="+urlIdParam;
                        break;
                }
            });
            /**
             * Render the day view calendar
             * */
            function renderDayViewCalendar(initial = null){
                var options = {
                    inline: true,
                    type: 'date',
                    today: true,
                    maxDate: new Date(),
                    disableYear: true,
                    disableMonth: true,
                    onChange: function (date) {
                        var selectedDay = date.toISOString().split("T")[0];

                        window.location.href = "/admin/editUserid=" + urlIdParam + "&p=day&q=" + encodeURIComponent(selectedDay);
                    },
                };

                if (initial !== null){
                    options.initialDate = initial
                }

                $('#calendar').html('').calendar(options);
            }
            /**
             * Render the day week calendar
             * */
            function renderWeekViewCalendar(initial = null){
                var options = {
                    inline: true,
                    type: 'date',
                    firstDayOfWeek: 1,
                    today: true,
                    maxDate: new Date(),
                    disableYear: true,
                    disableMonth: true,
                    showWeekNumbers: true,
                    className   : {
                        weekCell: 'week-icon',
                        activeCell: 'inactive',
                    }
                };

                if (initial !== null){
                    options.initialDate = getDateByWeek(initial.split("-")[1], initial.split("-")[0])
                }

                $('#calendar').html('').calendar(options);

                // add background color to selected week in calendar cell
                if (initial !== null){
                    $('#calendar').find("th[class=week-icon]:contains('" + initial.split("-")[1] +"')").css("background-color", "#e0e0e0");
                }
            }
            /**
             * Render the month view calendar
             * */
            function renderMonthViewCalendar(initial = null){
                var options = {
                    inline: true,
                    type: 'month',
                    initialDate: new Date(),
                    maxDate: new Date(),
                    onChange: function (date, text, mode) {
                        var selectedDateMonth = date.getMonth() + 1;
                        var selectedDateYear = date.getFullYear();

                        var selectedDate = selectedDateYear + "-" + selectedDateMonth;

                        window.location.href = "/admin/editUser?id=" + urlIdParam + "&p=month&q=" + encodeURIComponent(selectedDate);
                    }
                };

                if (initial !== null){
                    options.initialDate = initial
                }

                $('#calendar').html('').calendar(options);
            }

            /**
             * Function to return the date based on week number
             */
            function getDateByWeek( weeks, year ) {
                var date = new Date(year, 0, 1);
                var requiredDate = --weeks * 7;

                // Add required number of days
                date.setDate(1 - date.getDay() + ++requiredDate );
                return date;
            }

            /**
             * Custom code for selecting the week number from calendar
             */
            $(document).on('click', '.week-icon', function () {
                var selectedWeek = $(this).text();
                var selectedYear = $('.calendar table thead tr th span:nth-child(1)').text().split(" ")[1];

                var selectedDate = selectedYear + "-" + selectedWeek;

                window.location.href = "/admin/editUser?id=" + urlIdParam + "&p=week&q=" + encodeURIComponent(selectedDate);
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
            });

            $('.question-sign').popup();
        })
    </script>
</body>
</html>
