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

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get all email usage records from db based on query params (filters)
     */
    switch ($urlParamPeriod){
        case "day":
            /**
             * Get the email usage based on filters
             */
            $emailUsagesSql = "SELECT eu.sent, eu.delivered,eu.unique_views, eu.complaints, eu.soft_bounces, eu.hard_bounces, hip.pool_ip_id
                        FROM email_usage AS eu
                        RIGHT JOIN has_ip AS hip ON hip.user_id = eu.user_id
                        WHERE DATE(eu.created_at)=:date
                        AND eu.type = 'day'
                       ";
            $emailUsages = $pdo->query($emailUsagesSql, ['date' => $urlParamQuery], 2);
            break;
        case "week":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getWeekFromQueryParam = explode('-', $urlParamQuery)[1];
            /**
             * Get the email usage based on filters
             */
            $emailUsagesSql = "SELECT eu.sent, eu.delivered,eu.unique_views, eu.complaints, eu.soft_bounces, eu.hard_bounces, hip.pool_ip_id
                        FROM email_usage AS eu
                        RIGHT JOIN has_ip AS hip ON hip.user_id = eu.user_id
                        WHERE YEAR(DATE(eu.created_at)) = :year 
                        AND WEEK(DATE(eu.created_at)) = :week 
                        AND eu.type = 'week'
                       ";
            $emailUsages = $pdo->query($emailUsagesSql, ['year' => $getYearFromQueryParam, 'week' => $getWeekFromQueryParam - 1], 2);
            break;
        case "month":
            $getYearFromQueryParam = explode('-', $urlParamQuery)[0];
            $getMonthFromQueryParam = explode('-', $urlParamQuery)[1];
            /**
             * Get the email usage based on filters
             */
            $emailUsagesSql = "SELECT eu.sent, eu.delivered,eu.unique_views, eu.complaints, eu.soft_bounces, eu.hard_bounces, hip.pool_ip_id
                        FROM email_usage AS eu
                        RIGHT JOIN has_ip AS hip ON hip.user_id = eu.user_id
                        WHERE YEAR(date(eu.created_at))=:year 
                        AND MONTH(date(eu.created_at))=:month
                        AND eu.type = 'month'
                       ";
            $emailUsages = $pdo->query($emailUsagesSql, ['year' => $getYearFromQueryParam,'month' => $getMonthFromQueryParam], 2);
            break;
        default:
            /**
             * Get the email usage based on filters
             */
            $emailUsagesSql = "SELECT eu.sent, eu.delivered, eu.unique_views, eu.complaints, eu.soft_bounces, eu.hard_bounces, hip.pool_ip_id
                        FROM email_usage AS eu
                        RIGHT JOIN has_ip AS hip ON hip.user_id = eu.user_id
                        WHERE eu.type = 'total'
                       ";
            $emailUsages = $pdo->query($emailUsagesSql, [], 2);
            break;
    }

    $poolIpsSql = "SELECT * FROM pool_ips";
    $poolIps = $pdo->query($poolIpsSql, [], 2);

    /**
     * Set initial info in result stats array
     */
    $poolIpStats = [];
    $totalEmailsSent = 0;
    $totalEmailsDelivered = 0;

    foreach ($poolIps as $poolIp){
        $poolIpStats[$poolIp['id']] = $poolIp;
        $poolIpStats[$poolIp['id']]['sent'] = 0;
        $poolIpStats[$poolIp['id']]['delivered'] = 0;
        $poolIpStats[$poolIp['id']]['unique_views'] = 0;
        $poolIpStats[$poolIp['id']]['complaints'] = 0;
        $poolIpStats[$poolIp['id']]['soft_bounces'] = 0;
        $poolIpStats[$poolIp['id']]['hard_bounces'] = 0;
        $poolIpStats[$poolIp['id']]['users_count'] = 0;
        $poolIpStats[$poolIp['id']]['open_rate'] = 0;
        $poolIpStats[$poolIp['id']]['spam_rate'] = 0;
        $poolIpStats[$poolIp['id']]['hardbounce_rate'] = 0;
        $poolIpStats[$poolIp['id']]['softbounce_rate'] = 0;
    }

    /**
     * Loop over the email usage and calc total values
     */
    foreach ($emailUsages as $emailUsage){
        $poolIpStats[$emailUsage['pool_ip_id']]['users_count']++;
        $poolIpStats[$emailUsage['pool_ip_id']]['sent'] += $emailUsage['sent'];
        $poolIpStats[$emailUsage['pool_ip_id']]['delivered'] += $emailUsage['delivered'];
        $poolIpStats[$emailUsage['pool_ip_id']]['unique_views'] += $emailUsage['unique_views'];
        $poolIpStats[$emailUsage['pool_ip_id']]['complaints'] += $emailUsage['complaints'];
        $poolIpStats[$emailUsage['pool_ip_id']]['soft_bounces'] += $emailUsage['soft_bounces'];
        $poolIpStats[$emailUsage['pool_ip_id']]['hard_bounces'] += $emailUsage['hard_bounces'];

        $totalEmailsSent += $emailUsage['sent'];
        $totalEmailsDelivered += $emailUsage['delivered'];
    }

    /**
     * Loop over the generated pool ip stats and calc rates (Open rate, Spam rate, Hard bounce rate and Soft bounce rate)
     */
    foreach ($poolIpStats as &$poolIpStat){
        if ($poolIpStat["delivered"] > 0){
            $poolIpStat["open_rate"] = number_format(( $poolIpStat["unique_views"] / ( $poolIpStat["delivered"] )) * 100, 1);
            $poolIpStat["spam_rate"] = number_format(( $poolIpStat["complaints"] / $poolIpStat["delivered"] ) * 100, 1);
        }
        if ($poolIpStat["sent"] > 0){
            $poolIpStat["hardbounce_rate"] = number_format(( $poolIpStat["hard_bounces"] / $poolIpStat["sent"] ) * 100, 1);
            $poolIpStat["softbounce_rate"] = number_format(( $poolIpStat["soft_bounces"] / $poolIpStat["sent"] ) * 100, 1);
        }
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
            <h2 class="font-weight-normal">IP Management</h2>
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
            <div class="card mb-3">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="usersDataTable" width="100%" cellspacing="0">
                            <thead>
                            <tr>
                                <th>IP</th>
                                <th>Domain</th>
                                <th># of users</th>
                                <th># total emails sent</th>
                                <th># total emails delivered</th>
                                <th>Email stats</th>
                                <th>Sandbox</th>
                                <th>Status</th>
                                <th>Level</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($poolIpStats as $id => $poolIp) { ?>
                                <tr>
                                    <td><?= $poolIp['ip'] ?></td>
                                    <td><?= $poolIp['domain'] ?></td>
                                    <td>
                                        <?= $poolIp['users_count'] ?>
                                        ( <?= count($emailUsages) > 0
                                            ? number_format(( $poolIp['users_count'] * 100 ) / count($emailUsages) , 0)
                                            : 0
                                          ?>
                                        % )
                                    </td>
                                    <td>
                                        <?= $poolIp['sent'] ?>
                                        ( <?= $totalEmailsSent > 0
                                            ? number_format(( $poolIp['sent'] * 100 ) / $totalEmailsSent , 0)
                                            : 0
                                        ?>
                                        % )
                                    </td>
                                    <td>
                                        <?= $poolIp['delivered'] ?>
                                        ( <?= $totalEmailsDelivered > 0
                                            ? number_format(( $poolIp['delivered'] * 100 ) / $totalEmailsDelivered , 0)
                                            : 0
                                        ?>
                                        % )
                                    </td>
                                    <td>
                                        <span>
                                            OR: <?= $poolIp['open_rate'] ?> % |
                                        </span>
                                        <span>
                                            SR: <?= $poolIp['spam_rate'] ?> % |
                                        </span>
                                        <span>
                                            HBR: <?= $poolIp['hardbounce_rate'] ?> % |
                                        </span>
                                        <span>
                                            SBR: <?= $poolIp['softbounce_rate'] ?> %
                                        </span>
                                    </td>
                                    <td class="ui center aligned segment"><i class="<?= $poolIp['is_sandbox_ip'] == 1 ? "check circle outline icon green" : "ban icon red" ?>"></i></td>
                                    <td class="ui center aligned segment"><i class="<?= $poolIp['status'] == 1 ? "check circle outline icon green" : "ban icon red" ?>"></i></td>
                                    <td class="ui center aligned segment"><?= $poolIp['level'] ?></td>
                                    <td>
                                        <a href="/admin/ip-management?id=<?= $poolIp['id'] ?>">
                                            <i class="fa fa-lg fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php } ?>
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td><?= $totalEmailsSent ?></td>
                                    <td><?= $totalEmailsDelivered ?></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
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
                    window.location.href = "/admin/ip-stats";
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

                    window.location.href = "/admin/ip-stats?p=day&q=" + encodeURIComponent(selectedDay);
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

                    window.location.href = "/admin/ip-stats?p=month&q=" + encodeURIComponent(selectedDate);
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

            window.location.href = "/admin/ip-stats?p=week&q=" + encodeURIComponent(selectedDate);
        });
    });
</script>
</body>
</html>
