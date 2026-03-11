<?php
    require_once "middlewares/adminSessionTimeout.php";
    require_once "middlewares/adminAuthenticated.php";
    require_once '../includes/Database.php';
    require_once '../includes/helpers.php';
    /**
     *  Get url query params for filtering the data
     */
    $get = $_GET;

    $urlParamPeriod = isset($get['p']) ? $get['p'] : null;
    $urlParamQuery = isset($get['q']) ? $get['q'] : null;
    $urlParamUserCount = isset($get['uc']) ? $get['uc'] : 20;

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get all email usage records from db based on query params (filters)
     */
    switch ($urlParamPeriod){
        case "day":
            /**
             * Get the top users with highest open rate
             */
            $topUserOpenRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_views / eu.delivered ) * 100 as open_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE DATE(eu.created_at)=:date
                            AND eu.type = 'day'
                            ORDER BY open_rate DESC
                            LIMIT :limit";
            $topUserOpenRate = $pdo->query($topUserOpenRateSql, ["limit" => $urlParamUserCount, "date" => $urlParamQuery], 2);
            /**
             * Get the top users with highest spam rate
             */
            $topUserSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.complaints / eu.delivered ) * 100 as spam_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE DATE(eu.created_at)=:date
                            AND eu.type = 'day'
                            ORDER BY spam_rate DESC
                            LIMIT :limit";
            $topUserSpamRate = $pdo->query($topUserSpamRateSql, ["limit" => $urlParamUserCount, "date" => $urlParamQuery], 2);
            /**
             * Get the top users with highest hard bounce rate
             */
            $topUserHardBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.hard_bounces / eu.sent ) * 100 as hb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE DATE(eu.created_at)=:date
                            AND eu.type = 'day'
                            ORDER BY hb_rate DESC
                            LIMIT :limit";
            $topUserHardBounceSpamRate = $pdo->query($topUserHardBounceSpamRateSql, ["limit" => $urlParamUserCount, "date" => $urlParamQuery], 2);
            /**
             * Get the top users with highest soft bounce rate
             */
            $topUserSoftBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.soft_bounces / eu.sent ) * 100 as sb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE DATE(eu.created_at)=:date
                            AND eu.type = 'day'
                            ORDER BY sb_rate DESC
                            LIMIT :limit";
            $topUserSoftBounceSpamRate = $pdo->query($topUserSoftBounceSpamRateSql, ["limit" => $urlParamUserCount, "date" => $urlParamQuery], 2);
            /**
             * Get the top users with highest click rate
             */
            $topUserClickRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_clicks / eu.delivered ) * 100 as click_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE DATE(eu.created_at)=:date
                            AND eu.type = 'day'
                            ORDER BY click_rate DESC
                            LIMIT :limit";
            $topUserClickRate = $pdo->query($topUserClickRateSql, ["limit" => $urlParamUserCount, "date" => $urlParamQuery], 2);
            break;
        case "week":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getWeekFromQueryParam = explode('-', $urlParamQuery)[1];

            /**
             * Get the top users with highest open rate
             */
            $topUserOpenRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_views / eu.delivered ) * 100 as open_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(DATE(eu.created_at)) = :year 
                            AND WEEK(DATE(eu.created_at)) = :week 
                            AND eu.type = 'week'
                            ORDER BY open_rate DESC
                            LIMIT :limit";
            $topUserOpenRate = $pdo->query($topUserOpenRateSql, ["limit" => $urlParamUserCount, "year" => $getYearFromQueryParam, "week" => $getWeekFromQueryParam - 1], 2);
            /**
             * Get the top users with highest spam rate
             */
            $topUserSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.complaints / eu.delivered ) * 100 as spam_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(DATE(eu.created_at)) = :year 
                            AND WEEK(DATE(eu.created_at)) = :week 
                            AND eu.type = 'week'
                            ORDER BY spam_rate DESC
                            LIMIT :limit";
            $topUserSpamRate = $pdo->query($topUserSpamRateSql, ["limit" => $urlParamUserCount, "year" => $getYearFromQueryParam, "week" => $getWeekFromQueryParam - 1], 2);
            /**
             * Get the top users with highest hard bounce rate
             */
            $topUserHardBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.hard_bounces / eu.sent ) * 100 as hb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(DATE(eu.created_at)) = :year 
                            AND WEEK(DATE(eu.created_at)) = :week 
                            AND eu.type = 'week'
                            ORDER BY hb_rate DESC
                            LIMIT :limit";
            $topUserHardBounceSpamRate = $pdo->query($topUserHardBounceSpamRateSql, ["limit" => $urlParamUserCount, "year" => $getYearFromQueryParam, "week" => $getWeekFromQueryParam - 1], 2);
            /**
             * Get the top users with highest soft bounce rate
             */
            $topUserSoftBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.soft_bounces / eu.sent ) * 100 as sb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(DATE(eu.created_at)) = :year 
                            AND WEEK(DATE(eu.created_at)) = :week 
                            AND eu.type = 'week'
                            ORDER BY sb_rate DESC
                            LIMIT :limit";
            $topUserSoftBounceSpamRate = $pdo->query($topUserSoftBounceSpamRateSql, ["limit" => $urlParamUserCount, "year" => $getYearFromQueryParam, "week" => $getWeekFromQueryParam - 1], 2);
            /**
             * Get the top users with highest click rate
             */
            $topUserClickRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_clicks / eu.delivered ) * 100 as click_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(DATE(eu.created_at)) = :year 
                            AND WEEK(DATE(eu.created_at)) = :week 
                            AND eu.type = 'week'
                            ORDER BY click_rate DESC
                            LIMIT :limit";
            $topUserClickRate = $pdo->query($topUserClickRateSql, ["limit" => $urlParamUserCount, "year" => $getYearFromQueryParam, "week" => $getWeekFromQueryParam - 1], 2);
            break;
        case "month":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getMonthFromQueryParam = explode('-', $urlParamQuery)[1];

            /**
             * Get the top users with highest open rate
             */
            $topUserOpenRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_views / eu.delivered ) * 100 as open_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(date(eu.created_at))=:year 
                            AND MONTH(date(eu.created_at))=:month
                            AND eu.type = 'month'
                            ORDER BY open_rate DESC
                            LIMIT :limit";
            $topUserOpenRate = $pdo->query($topUserOpenRateSql, ["limit" => $urlParamUserCount,"year" => $getYearFromQueryParam,"month" => $getMonthFromQueryParam], 2);
            /**
             * Get the top users with highest spam rate
             */
            $topUserSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.complaints / eu.delivered ) * 100 as spam_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(date(eu.created_at))=:year 
                            AND MONTH(date(eu.created_at))=:month
                            AND eu.type = 'month'
                            ORDER BY spam_rate DESC
                            LIMIT :limit";
            $topUserSpamRate = $pdo->query($topUserSpamRateSql, ["limit" => $urlParamUserCount,"year" => $getYearFromQueryParam,"month" => $getMonthFromQueryParam], 2);
            /**
             * Get the top users with highest hard bounce rate
             */
            $topUserHardBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.hard_bounces / eu.sent ) * 100 as hb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(date(eu.created_at))=:year 
                            AND MONTH(date(eu.created_at))=:month
                            AND eu.type = 'month'
                            ORDER BY hb_rate DESC
                            LIMIT :limit";
            $topUserHardBounceSpamRate = $pdo->query($topUserHardBounceSpamRateSql, ["limit" => $urlParamUserCount,"year" => $getYearFromQueryParam,"month" => $getMonthFromQueryParam], 2);
            /**
             * Get the top users with highest soft bounce rate
             */
            $topUserSoftBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.soft_bounces / eu.sent ) * 100 as sb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(date(eu.created_at))=:year 
                            AND MONTH(date(eu.created_at))=:month
                            AND eu.type = 'month'
                            ORDER BY sb_rate DESC
                            LIMIT :limit";
            $topUserSoftBounceSpamRate = $pdo->query($topUserSoftBounceSpamRateSql, ["limit" => $urlParamUserCount,"year" => $getYearFromQueryParam,"month" => $getMonthFromQueryParam], 2);
            /**
             * Get the top users with highest click rate
             */
            $topUserClickRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_clicks / eu.delivered ) * 100 as click_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE YEAR(date(eu.created_at))=:year 
                            AND MONTH(date(eu.created_at))=:month
                            AND eu.type = 'month'
                            ORDER BY click_rate DESC
                            LIMIT :limit";
            $topUserClickRate = $pdo->query($topUserClickRateSql, ["limit" => $urlParamUserCount,"year" => $getYearFromQueryParam,"month" => $getMonthFromQueryParam], 2);
            break;
        default:
            /**
             * Get the top users with highest open rate
             */
            $topUserOpenRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_views / eu.delivered ) * 100 as open_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE eu.type = 'total'
                            ORDER BY open_rate DESC
                            LIMIT :limit";
            $topUserOpenRate = $pdo->query($topUserOpenRateSql, ["limit" => $urlParamUserCount], 2);
            /**
             * Get the top users with highest spam rate
             */
            $topUserSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.complaints / eu.delivered ) * 100 as spam_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE eu.type = 'total'
                            ORDER BY spam_rate DESC
                            LIMIT :limit";
            $topUserSpamRate = $pdo->query($topUserSpamRateSql, ["limit" => $urlParamUserCount], 2);
            /**
             * Get the top users with highest hard bounce rate
             */
            $topUserHardBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.hard_bounces / eu.sent ) * 100 as hb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE eu.type = 'total'
                            ORDER BY hb_rate DESC
                            LIMIT :limit";
            $topUserHardBounceSpamRate = $pdo->query($topUserHardBounceSpamRateSql, ["limit" => $urlParamUserCount], 2);
            /**
             * Get the top users with highest soft bounce rate
             */
            $topUserSoftBounceSpamRateSql = "SELECT u.id, u.email, eu.sent, ( eu.soft_bounces / eu.sent ) * 100 as sb_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE eu.type = 'total'
                            ORDER BY sb_rate DESC
                            LIMIT :limit";
            $topUserSoftBounceSpamRate = $pdo->query($topUserSoftBounceSpamRateSql, ["limit" => $urlParamUserCount], 2);
            /**
             * Get the top users with highest click rate
             */
            $topUserClickRateSql = "SELECT u.id, u.email, eu.sent, ( eu.unique_clicks / eu.delivered ) * 100 as click_rate
                            FROM users AS u
                            LEFT JOIN mpz_email_usage AS eu ON u.id = eu.user_id
                            WHERE eu.type = 'total'
                            ORDER BY click_rate DESC
                            LIMIT :limit";
            $topUserClickRate = $pdo->query($topUserClickRateSql, ["limit" => $urlParamUserCount], 2);
            break;
    }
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
            <h2 class="font-weight-normal">User Stats</h2>
            <div class="row">
                <div class="col-xl-3 col-sm-3 mb-3 d-inline-flex">
                    <h3 class="pl-5 pr-5">Period</h3>
                    <div class="form-group">
                        <select class="form-control period-dropdown">
                            <option value="total">All Time</option>
                            <option value="day" <?= $urlParamPeriod == 'day' ? "selected" : ""?>>Daily</option>
                            <option value="week" <?= $urlParamPeriod == 'week' ? "selected" : ""?>>Weekly</option>
                            <option value="month" <?= $urlParamPeriod == 'month' ? "selected" : ""?>>Monthly</option>
                        </select>
                    </div>
                </div>
                <div class="col-xl-9 col-sm-9 mb-3">
                    <div id="calendar"></div>
                </div>
            </div>
            <div class="row">
                <div class="col-xl-3 col-sm-3 mb-3 d-inline-flex">
                    <h3 class="pl-5 pr-5">Top <span class="top-user-count"><?= $urlParamUserCount ?></span></h3>
                    <div class="form-group">
                        <select class="form-control top-user-count-dropdown">
                            <option value="10" <?= $urlParamUserCount == 10 ? "selected" : ""?>>10</option>
                            <option value="20" <?= $urlParamUserCount == 20 ? "selected" : ""?>>20</option>
                            <option value="50" <?= $urlParamUserCount == 50 ? "selected" : ""?>>50</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="ui tabular menu">
                        <div class="item" data-tab="open-rate">Open Rate</div>
                        <div class="item" data-tab="spam-rate">Spam Rate</div>
                        <div class="item" data-tab="hard-bounce-rate">Hard Bounce Rate</div>
                        <div class="item" data-tab="soft-bounce-rate">Soft Bounce Rate</div>
                        <div class="item" data-tab="click-rate">Click Rate</div>
                    </div>
                    <div class="ui tab" data-tab="open-rate">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Account email</th>
                                    <th># total emails sent in period</th>
                                    <th>Open rate</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($topUserOpenRate as $key => $user) { ?>
                                    <tr>
                                        <td><?= $key + 1 ?></td>
                                        <td><a href="editUser?id=<?= $user["id"] ?>"><?= $user["email"] ?></a></td>
                                        <td><?= $user["sent"] ?></td>
                                        <td><?= number_format($user["open_rate"], 2)?> %</td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="ui tab" data-tab="spam-rate">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Account email</th>
                                    <th># total emails sent in period</th>
                                    <th>Spam rate</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($topUserSpamRate as $key => $user) { ?>
                                    <tr>
                                        <td><?= $key + 1 ?></td>
                                        <td><a href="editUser?id=<?= $user["id"] ?>"><?= $user["email"] ?></a></td>
                                        <td><?= $user["sent"] ?></td>
                                        <td><?= number_format($user["spam_rate"], 2)?> %</td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="ui tab" data-tab="hard-bounce-rate">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Account email</th>
                                    <th># total emails sent in period</th>
                                    <th>Hard bounce rate</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($topUserHardBounceSpamRate as $key => $user) { ?>
                                    <tr>
                                        <td><?= $key + 1 ?></td>
                                        <td><a href="editUser?id=<?= $user["id"] ?>"><?= $user["email"] ?></a></td>
                                        <td><?= $user["sent"] ?></td>
                                        <td><?= number_format($user["hb_rate"], 2)?> %</td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="ui tab" data-tab="soft-bounce-rate">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Account email</th>
                                    <th># total emails sent in period</th>
                                    <th>Soft bounce rate</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($topUserSoftBounceSpamRate as $key => $user) { ?>
                                    <tr>
                                        <td><?= $key + 1 ?></td>
                                        <td><a href="editUser?id=<?= $user["id"] ?>"><?= $user["email"] ?></a></td>
                                        <td><?= $user["sent"] ?></td>
                                        <td><?= number_format($user["sb_rate"], 2)?> %</td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="ui tab" data-tab="click-rate">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Account email</th>
                                    <th># total emails sent in period</th>
                                    <th>Click rate</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($topUserClickRate as $key => $user) { ?>
                                    <tr>
                                        <td><?= $key + 1 ?></td>
                                        <td><a href="editUser?id=<?= $user["id"] ?>"><?= $user["email"] ?></a></td>
                                        <td><?= $user["sent"] ?></td>
                                        <td><?= number_format($user["click_rate"], 2)?> %</td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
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
    $(document).ready(function() {

        var url = new URL(window.location.href);
        var urlParams = url.searchParams;

        let urlPeriodParam = urlParams.get('p');
        let urlQueryParam = urlParams.get('q');
        let urlUserCountParam = urlParams.get('uc') ? urlParams.get('uc') : 20;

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

        $('.tabular.menu .item').tab();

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
                    window.location.href = "/admin/user-stats?uc=" + urlUserCountParam;
                    break;
            }
        });

        /**
         * On limit change
         */
        $('.top-user-count-dropdown').on('change', function () {

            var selectedValue = $(this).find('option:selected').val();
            var url = new URL(window.location.href);

            url.searchParams.set("uc", selectedValue);

            window.history.replaceState(null, null, url);
            window.location.reload();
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

                    window.location.href = "/admin/user-stats?uc="+ urlUserCountParam + "&p=day&q=" + encodeURIComponent(selectedDay);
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

                    window.location.href = "/admin/user-stats?uc="+ urlUserCountParam + "&p=month&q=" + encodeURIComponent(selectedDate);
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

            window.location.href = "/admin/user-stats?uc="+ urlUserCountParam + "&p=week&q=" + encodeURIComponent(selectedDate);
        });
    });
</script>
</body>
</html>

