<?php
    require_once "sender/middlewares/dashboardAuthenticated.php";
    require_once 'includes/Database.php';
    $config = getConfigs();
    if($config['sib_enabled'] != 'true') {
        header('Location: /v1-or-v2');
    }
    $pdo = new \app\config\Database();
    $pdo->getConnection();

    /**
     * Get user from session
     */
    $user = $_SESSION['dashboardAuthenticatedUser'];
    /**
     * Get user's subscriptions with products
     */
    $getUserSubscriptionsSql = "SELECT s.id,p.name,p.price
                                    FROM subscriptions as s
                                    LEFT JOIN products as p ON s.product_id = p.id
                                    WHERE user_id=:userId";

    $userSubscriptions = $pdo->query($getUserSubscriptionsSql, [':userId' => $user['id']], 2);

    /**
     * Get user's credits
     */
    $getUserCreditsSql = "SELECT uc.daily_limit, uc.email_credits, uc.email_ot_credits, uc.sms_credits, uc.sms_ot_credits, uc.max_contacts
                            FROM users as u
                            LEFT JOIN user_credits as uc ON uc.user_id = u.id
                            WHERE u.id=:userId";

    $userCredits = $pdo->query($getUserCreditsSql, [':userId' => $user['id']], 1);

    /**
     * Get user's email usage
     */
    $getUserEmailUsage = "SELECT sent,delivered,complaints,unique_views,hard_bounces + soft_bounces as bounces
                        FROM email_usage
                        WHERE user_id=:userId
                        AND type = 'total'";


    $userEmailUsage = $pdo->query($getUserEmailUsage, [':userId' => $user['id']], 1);
    /**
     * Get user's email usage last month
     */
    $firstDayOfLastMonth = date('Y-m-d',strtotime("first day of last month"));
    $firstDayOfCurrentMonth = date('Y-m-d',strtotime("first day of this month"));
    $getUserEmailUsageLastMonth = "SELECT sent,delivered,complaints,unique_views,hard_bounces + soft_bounces as bounces
                        FROM email_usage
                        WHERE user_id=:userId
                        AND type = 'month'
                        AND created_at < '".$firstDayOfCurrentMonth."'
                        AND created_at > '".$firstDayOfLastMonth."'
                        ORDER BY created_at DESC LIMIT 1";
    $userEmailUsageLastMonth = $pdo->query($getUserEmailUsageLastMonth, [':userId' => $user['id']], 1);
    /**
     * Get user's email usage current month
     */
    $getUserEmailUsageCurrentMonth = "SELECT sent,delivered,complaints,unique_views,hard_bounces + soft_bounces as bounces
                        FROM email_usage
                        WHERE user_id=:userId
                        AND type = 'month'
                        AND created_at > '".$firstDayOfCurrentMonth."'
                        ORDER BY created_at DESC LIMIT 1";
    $userEmailUsageCurrentMonth = $pdo->query($getUserEmailUsageCurrentMonth, [':userId' => $user['id']], 1);

    /**
     * Calculate user's open,spam and bounce rates in %
     */
    list($userOpenRate, $userSpamRate, $userBounceRate) = findAvgRates($userEmailUsage);
    list($userOpenRateLastMonth, $userSpamRateLastMonth, $userBounceRateLastMonth) = findAvgRates($userEmailUsageLastMonth);
    list($userOpenRateCurrentMonth, $userSpamRateCurrentMonth, $userBounceRateCurrentMonth) = findAvgRates($userEmailUsageCurrentMonth);
    function findAvgRates($userEmailUsage) {
        $userOpenRate = 0;$userSpamRate = 0;$userBounceRate = 0;
        if ($userEmailUsage){
            if ($userEmailUsage['delivered'] > 0){
                $userOpenRate = number_format( ($userEmailUsage['unique_views'] / $userEmailUsage['delivered']) * 100, 1);
                $userSpamRate = number_format( ($userEmailUsage['complaints'] / $userEmailUsage['delivered']) * 100, 3);
            }

            if ($userEmailUsage['sent'] > 0){
                $userBounceRate = number_format( ($userEmailUsage['bounces'] / $userEmailUsage['sent']) * 100, 2);
            }
        }
        return [$userOpenRate, $userSpamRate, $userBounceRate];
    }
?>

<html class="page">
<head>
    <?php require_once "sender/partials/head.php" ?>
    <script type="text/javascript">
        $(document).ready(function(){
          $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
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
            <!-- if user not registred in mailvio2 -->
            <?php if (empty($user['mpz_username']) || empty($user['mpz_pw']) ) { ?>
                <!-- begin #mailvio2-registration bar -->
                <?php require_once "sender/partials/mailvio2registrationbar.php" ?>
                <!-- end #mailvio2-registration bar -->
            <?php } ?>
            <div class="message-alert">
                <div class="alert alert-warning hidden" id="browserMsg">It is recommended to use latest version of Chrome/Firefox Browser for the best viewing experience. Click <a href='https://www.google.com/chrome' target='_blank'>here</a> to download Chrome Browser.</div>
                <div class="flashMessage" id="topError"></div>
            </div>
            <div class="row spacer-top-md dboard-block flex-box">
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Onboarding status</span>
                        </h2>
                        <h1 class="no-margin <?= $user["onboarding_period"] == 1 ? "text-error" : "text-success" ?>"><?= $user["onboarding_period"] == 1 ? "Active" : "Inactive" ?></h1>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Open rate review</span>
                        </h2>
                        <h1 class="no-margin <?= $user["open_rate_review"] != 1 ? "text-success" : "text-error" ?>"><?= $user["open_rate_review"] != 0 ? "Active" : "Inactive" ?></h1>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Spam rate review</span>
                        </h2>
                        <h1 class="no-margin <?= $user["spam_review"] != 1 ? "text-success" : "text-error" ?>"><?= $user["spam_review"] != 0 ? "Active" : "Inactive" ?></h1>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="col-md-6">
                        <h2>Your Mailvio products</h2>
                        <ul>
                            <?php foreach ($userSubscriptions as $subscription) { ?>
                                <li><b><?= $subscription['name'] ?></b></li>
                            <?php } ?>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h2>Your credits & limits</h2>
                        <?php
                            $emailcredits = $userCredits['email_credits'] ?? 0;
                            if($emailcredits >= 9999999) $emailcredits = "unlimited";

                            $maxcontacts = $userCredits['max_contacts'] ?? 0;
                            if($maxcontacts >= 9999999) $maxcontacts = "unlimited";
                         ?>

                        <?php
                        if ($user['onboarding_period'] == 1 || $emailcredits == "unlimited") {
                        ?>
                            <span><b>Daily limit credits:</b> <?= $userCredits['daily_limit'] ?></span><br><br>
                        <?php
                        }
                        ?>
                        <span><b>Total Email credits:</b> <?= $emailcredits ?></span><br>
                        <span><b>Onetime email credits:</b> <?= $userCredits['email_ot_credits'] ?? 0 ?></span><br><br />
                        <span><b>Sms credits:</b> <?= $userCredits['sms_credits'] ?? 0 ?></span><br>
                        <span><b>Onetime sms credits:</b> <?= $userCredits['sms_ot_credits'] ?? 0 ?></span><br><br />
                        <span><b>Max contacts:</b> <?= $maxcontacts ?></span><br>
                        <?php if($maxcontacts != 'unlimited') { ?>
                            <span><b>Contacts used<strong data-toggle="tooltip" title="number of contacts during last check. Note this value is not live and has some delay in being updated. We update this on a random interval various time a day."> (?) </strong>:</b> <?= $user['used_contacts'] ?></span><br>
                        <?php } ?>
                        <br />
                    </div>

                </div>
                <div class="col-md-6">
                        <!-- Video comes here //-->
                        <div style="padding:56.25% 0 0 0;margin: 30px;position:relative;">
                            <iframe src="https://player.vimeo.com/video/410809017" style="position:absolute;top:0;left:0;width:100%;height:100%;" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>
                        </div><script src="https://player.vimeo.com/api/player.js"></script>
                </div>
            </div>
            <div class="row spacer-top-md dboard-block flex-box margin-bottom-xl">
                <div class="col-md-12">
                    <h2>Account reputation</h2>
                </div>
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Sender score</span>
                        </h2>
                        <h1 class="no-margin <?= $user["sender_score"] > 90 ? "text-success" : ( $user["sender_score"] > 75 && $user["sender_score"] < 90 ? "text-warning" : "text-error" ) ?>"><?= $user["sender_score"] ?></h1>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Avg Open Rate</span>
                        </h2>
                        <h1 class="no-margin <?= $userOpenRate > 15 ? "text-success" : ( $userOpenRate > 5 && $userOpenRate < 15 ? "text-warning" : "text-error" ) ?>"><?= $userOpenRate ?>%</h1>
                        <h5 class="no-margin <?= $userOpenRateCurrentMonth > 15 ? "text-success" : ( $userOpenRateCurrentMonth > 5 && $userOpenRateCurrentMonth < 15 ? "text-warning" : "text-error" ) ?>">Current month : <?= $userOpenRateCurrentMonth ?>%</h5>
                        <h5 class="no-margin <?= $userOpenRateLastMonth > 15 ? "text-success" : ( $userOpenRateLastMonth > 5 && $userOpenRateLastMonth < 15 ? "text-warning" : "text-error" ) ?>">Last month : <?= $userOpenRateLastMonth ?>%</h5>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Avg Bounce Rate</span>
                        </h2>
                        <h1 class="no-margin <?= $userBounceRate < 2 ? "text-success" : ( $userBounceRate > 2 && $userBounceRate < 5 ? "text-warning" : "text-error" ) ?>"><?= $userBounceRate ?>%</h1>
                        <h5 class="no-margin <?= $userBounceRateCurrentMonth < 2 ? "text-success" : ( $userBounceRateCurrentMonth > 2 && $userBounceRateCurrentMonth < 5 ? "text-warning" : "text-error" ) ?>">Current month : <?= $userBounceRateCurrentMonth ?>%</h5>
                        <h5 class="no-margin <?= $userBounceRateLastMonth < 2 ? "text-success" : ( $userBounceRateLastMonth > 2 && $userBounceRateLastMonth < 5 ? "text-warning" : "text-error" ) ?>">Last month : <?= $userBounceRateLastMonth ?>%</h5>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 text-center box">
                    <div class="pane pane-default text-center cursor-default box-border-all">
                        <h2 class="no-margin">
                            <span id="mk-dboard-total-contacts">Avg Spam Rate</span>
                        </h2>
                        <h1 class="no-margin <?= $userSpamRate < 0.1 ? "text-success" : ( $userSpamRate > 0.5 && $userSpamRate < 0.1 ? "text-warning" : "text-error" ) ?>"><?= $userSpamRate ?>%</h1>
                        <h5 class="no-margin <?= $userSpamRateCurrentMonth < 0.1 ? "text-success" : ( $userSpamRateCurrentMonth > 0.5 && $userSpamRateCurrentMonth < 0.1 ? "text-warning" : "text-error" ) ?>">Current month : <?= $userSpamRateCurrentMonth ?>%</h5>
                        <h5 class="no-margin <?= $userSpamRateLastMonth < 0.1 ? "text-success" : ( $userSpamRateLastMonth > 0.5 && $userSpamRateLastMonth < 0.1 ? "text-warning" : "text-error" ) ?>">Last month : <?= $userSpamRateLastMonth ?>%</h5>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
