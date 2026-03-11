<?php
    require_once "middlewares/adminSessionTimeout.php";
    require_once "middlewares/adminAuthenticated.php";
    require_once '../includes/Database.php';

    /**
     *  Get url query params for filtering the data
     */
    $get = $_GET;

    $urlParamPeriod = isset($get['p']) ? $get['p'] : null;
    $urlParamQuery = isset($get['q']) ? $get['q'] : null;

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get all email usage records from db based on query params (filters)
     */
    switch ($urlParamPeriod){
        case "day":
            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage WHERE
                                     DATE(created_at)=:date
                                     AND type = 'day'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['date' => $urlParamQuery], 2);
            /**
             * Get the users based on filters
             */
            $usersSql = "SELECT u.*,uc.*,eu.sent as last_month_sent,s.id AS subscription FROM users AS u
                         LEFT JOIN user_credits AS uc ON uc.user_id = u.id
                         LEFT JOIN subscriptions AS s ON u.id = s.user_id AND s.period != 'onetime' AND s.status = 1
                         LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id AND eu.type = 'month' AND MONTH(eu.created_at) = " . date("m", strtotime("-1 month")) . "
                         WHERE DATE(u.created_at)=:date";
            $usersWithDuplicates = $pdo->query($usersSql, ['date' => $urlParamQuery], 2);
            /**
             * Get the transactions based on filters
             */
            $transactionsSql = "SELECT id,amount FROM transactions 
                                WHERE DATE(created_at)=:date 
                                AND type IN ('SALE','order.subscription_payment','order.success', 'bill','sales','subscription-payment')";
            $transactions = $pdo->query($transactionsSql, ['date' => $urlParamQuery], 2);
            break;
        case "week":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getWeekFromQueryParam = explode('-', $urlParamQuery)[1];

            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage
                                     WHERE YEAR(DATE(created_at)) = :year
                                     AND WEEK(DATE(created_at)) = :week
                                     AND type='week'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['year' => $getYearFromQueryParam, 'week' => $getWeekFromQueryParam], 2);
            /**
             * Get the users based on filters
             */

            $usersSql = "SELECT u.*,uc.*,eu.sent as last_month_sent,s.id AS subscription FROM users AS u
                         LEFT JOIN user_credits AS uc ON uc.user_id = u.id
                         LEFT JOIN subscriptions AS s ON u.id = s.user_id AND s.period != 'onetime' AND s.status = 1
                         LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id AND eu.type = 'month' AND MONTH(eu.created_at) = ".date("m", strtotime("-1 month"))."
                         WHERE YEAR(DATE(u.created_at)) = :year
                         AND WEEK(DATE(u.created_at)) = :week";

            $usersWithDuplicates = $pdo->query($usersSql, ['year' => $getYearFromQueryParam, 'week' => $getWeekFromQueryParam, 'week2' => $getWeekFromQueryParam], 2);
            /**
             * Get the transactions based on filters
             */
            $transactionsSql = "SELECT id,amount FROM transactions 
                                WHERE YEAR(DATE(created_at)) = :year 
                                AND WEEK(DATE(created_at)) = :week 
                                AND type IN ('SALE','order.subscription_payment','order.success', 'bill','sales','subscription-payment')";
            $transactions = $pdo->query($transactionsSql, ['year' => $getYearFromQueryParam, 'week' => $getWeekFromQueryParam], 2);
            break;
        case "month":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getMonthFromQueryParam = explode('-', $urlParamQuery)[1];
            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage WHERE
                                     YEAR(date(created_at))=:year
                                     AND MONTH(date(created_at))=:month
                                     AND type = 'month'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, ['year' => $getYearFromQueryParam,'month' => $getMonthFromQueryParam], 2);
            /**
             * Get the users based on filters
             */

            $usersSql = "SELECT u.*,uc.*,eu.sent as last_month_sent,s.id AS subscription FROM users AS u
                         LEFT JOIN user_credits AS uc ON uc.user_id = u.id
                         LEFT JOIN subscriptions AS s ON u.id = s.user_id AND s.period != 'onetime' AND s.status = 1
                         LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id AND eu.type = 'month' AND MONTH(eu.created_at) = ".date("m", strtotime("-1 month"))."
                         WHERE YEAR(date(u.created_at))=:year
                         AND MONTH(date(u.created_at))=:month";

            $usersWithDuplicates = $pdo->query($usersSql, ['year' => $getYearFromQueryParam,'month' => $getMonthFromQueryParam], 2);
            /**
             * Get the transactions based on filters
             */
            $transactionsSql = "SELECT id,amount FROM transactions WHERE
                                YEAR(date(created_at))=:year
                                AND MONTH(date(created_at))=:month 
                                AND type IN ('SALE','order.subscription_payment','order.success', 'bill','sales','subscription-payment')";
            $transactions = $pdo->query($transactionsSql, ['year' => $getYearFromQueryParam,'month' => $getMonthFromQueryParam], 2);
            break;
        default:
            /**
             * Get the email usages based on filters
             */
            $emailUsageReportsSql = "SELECT * FROM mpz_email_usage
                                     WHERE type = 'total'";
            $emailUsageReports = $pdo->query($emailUsageReportsSql, [], 2);
            /**
             * Get the users based on filters
             */
            $usersSql = "SELECT u.*,eu.sent AS last_month_sent, s.id AS subscription, u.mpz_username
                         FROM users AS u
                         LEFT JOIN subscriptions AS s ON u.id = s.user_id AND s.period != 'onetime' AND s.status = 1
                         LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id AND eu.type = 'month' AND MONTH(eu.created_at) = ".date("m", strtotime("-1 month"));

            $usersWithDuplicates = $pdo->query($usersSql, [], 2);


            /**
             * Get the transactions based on filters
             */
            $transactionsSql = "SELECT id,amount FROM transactions 
                                WHERE type IN ('SALE','order.subscription_payment','order.success', 'bill','sales','subscription-payment')";
            $transactions = $pdo->query($transactionsSql, [], 2);
            break;
    }

    /**
     * $usersWithDuplicates contains duplicate user because of multiple non onetime and active subscriptions, so need to remove them.
     */
    $users = [];
    foreach ($usersWithDuplicates as $user){
        if(!array_key_exists($user['id'],$users)) $users[$user['id']] = $user;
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
            }
            else {
                $total['percentage'] = number_format(( $total['value'] / $totalSentEmails ) * 100, 1);
            }
        }
        else {
            $totalDeliveredEmails = $emailUsageReportsTotals['delivered']['value'];

            if ($totalDeliveredEmails == 0){
                $total['percentage'] = 0;
            }
            else {
                $total['percentage'] = number_format(( $total['value'] / $totalDeliveredEmails ) * 100, 1);
            }
        }
    }

    /**
    * Get the number of signed up users
    */
    $usersCount = count($users);

    /**
     * Calculate the user totals
     */
    $usersWithOnboardingPeriod = 0;
    $usersWithSpamReview = 0;
    $usersWithOpenRateReview = 0;
    $activeUsers = 0;
    $sleepUsers = 0;
    $usersWithAuthKey = 0;
    $activeSibUsers = 0;

    foreach ($users as $user){
        // if user onboarding is ON increment the counter
        if ($user['onboarding_period'] == 1) $usersWithOnboardingPeriod++;
        // if user is under spam review  increment the counter
        if ($user['spam_review'] > 0) $usersWithSpamReview++;
        // if user is under opem rate review  increment the counter
        if ($user['open_rate_review'] > 0) $usersWithOpenRateReview++;
        // if user sleep account is ON increment the counter
        if ($user['sleep_account'] == 1) $sleepUsers++;
        // if user's auth key is null or empty increment the counter
        if (!empty($user['mpz_username'])) $usersWithAuthKey++;
        // if user does not have any active subscription increment the counter
        if (is_numeric($user["subscription"])) $activeUsers++;
    }

    /**
     * Get summed revenue and subscriptions count
     */
    $transactionsSummedAmount = 0;

    foreach ($transactions as $transaction){
        $transactionsSummedAmount += $transaction['amount'];
    }

    $subscriptionsCount = count($transactions);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once "partials/head.php" ?>
    <!-- Custom styles and scripts used only on this page -->
    <link href="assets/css/calendar.min.css" rel="stylesheet" type="text/css">
    <script src="assets/js/calendar.min.js"></script>
</head>
<body id="page-top">
    <?php require_once "partials/navbar.php" ?>
    <div id="wrapper">
        <!-- Sidebar -->
        <?php require_once "partials/sidebar.php" ?>
        <div id="content-wrapper">
            <div class="container-fluid">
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
                <!-- Icon Cards-->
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
                <hr>
                <div class="row">
                    <div class="col-xl-3 col-sm-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="mr-5 font-weight-bold">Users</div>
                            </div>
                            <div class="card-footer clearfix">
                                <?= $usersCount ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="mr-5 font-weight-bold">Revenue</div>
                            </div>
                            <div class="card-footer clearfix">
                                <?= $transactionsSummedAmount ?> USD
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="mr-5 font-weight-bold"># of Subscriptions</div>
                            </div>
                            <div class="card-footer clearfix">
                                <?= $subscriptionsCount ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6 col-sm-6 mb-3 d-block font-weight-bold">
                    <span># of users in Onboarding period: <?= $usersWithOnboardingPeriod ?></span><br>
                    <span># of users in 'Open rate review': <?= $usersWithOpenRateReview ?></span><br>
                    <span># of users in 'Spam rate review': <?= $usersWithSpamReview ?></span><br>
                    <span># of users with active subscription: <?= $activeUsers ?></span><br>
                    <span># of sleep users: <?= $sleepUsers ?></span><br>
                    <span># of users that are 'MPZ active': <?= $usersWithAuthKey ?></span>
                </div>
            </div>
            <!-- /.container-fluid -->
        </div>
        <!-- /.content-wrapper -->
    </div>
    <!-- /#wrapper -->
    <script>
        $(document).ready(function() {

            var url = new URL(window.location.href);
            var urlParams = url.searchParams;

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
                        window.location.href = "/admin/dashboard";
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
                    firstDayOfWeek: 1,
                    today: true,
                    maxDate: new Date(),
                    disableYear: true,
                    disableMonth: true,
                    onChange: function (date) {
                        var selectedDay = date.toISOString().split("T")[0];

                        window.location.href = "/admin/dashboard?p=day&q=" + encodeURIComponent(selectedDay);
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
                    maxDate: new Date(),
                    onChange: function (date, text, mode) {
                        var selectedDateMonth = date.getMonth() + 1;
                        var selectedDateYear = date.getFullYear();

                        var selectedDate = selectedDateYear + "-" + selectedDateMonth;

                        window.location.href = "/admin/dashboard?p=month&q=" + encodeURIComponent(selectedDate);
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

                window.location.href = "/admin/dashboard?p=week&q=" + encodeURIComponent(selectedDate);
            });
        });
    </script>
</body>
</html>
