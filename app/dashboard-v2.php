<!DOCTYPE html>
<html lang="en">
    <head>
        <?php require_once "sender/partials/head-v2.php" ?>
        <style>
            .preloader-dashboard {
                width: 100%;
                height: 100%;
                top: 0;
                position: fixed;
                z-index: 99999;
                background: #fff;
            }

            .preloader-dashboard .cssload-speeding-wheel {
                position: absolute;
                top: calc(50% - 3.5px);
                left: calc(50% - 3.5px);
            }
        </style>
    </head>

    <body class="fix-header">
        <!-- ===== Main-Wrapper ===== -->
        <div id="app">
            <div id="wrapper">
                <div class="preloader-dashboard">
                    <div class="cssload-speeding-wheel"></div>
                </div>
                <!-- ===== Top-Navigation ===== -->
                <nav class="navbar navbar-default navbar-static-top m-b-0">
                    <?php require_once "sender/partials/navbar-v2.php" ?>
                </nav>
                <!-- ===== Top-Navigation-End ===== -->
                <!-- ===== Left-Sidebar ===== -->
                <aside class="sidebar">
                    <?php require_once "sender/partials/sidebar-v2.php" ?>
                </aside>
                <!-- ===== Left-Sidebar-End ===== -->
                <!-- ===== Page-Content ===== -->
                <div class="page-wrapper">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="white-box ecom-stat-widget">
                                    <div class="row">
                                        <div class="col-xs-6">
                                            <span class="text-blue font-light">
                                                {{ totalCampaignsCount }}
                                                <!-- <i
                                                    class="icon-arrow-up-circle text-success"
                                                ></i> -->
                                            </span>
                                            <p class="font-12">Campaigns</p>
                                        </div>
                                        <div class="col-xs-6">
                                            <span
                                                class="icoleaf bg-primary text-white"
                                            >
                                                <i class="icon-layers"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="white-box ecom-stat-widget">
                                    <div class="row">
                                        <div class="col-xs-6">
                                            <span class="text-blue font-light">
                                                {{ totalGroupsCount }}
                                                <!-- <i
                                                    class="icon-arrow-down-circle text-danger"
                                                ></i> -->
                                            </span>
                                            <p class="font-12">Total Groups</p>
                                        </div>
                                        <div class="col-xs-6">
                                            <span
                                                class="icoleaf bg-success text-white"
                                            >
                                                <i class="icon-people"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="white-box ecom-stat-widget">
                                    <div class="row">
                                        <div class="col-xs-6">
                                            <span class="text-blue font-light">
                                                {{ totalSubscribersCount }}
                                            </span>
                                            <p class="font-12">
                                                Total Contacts
                                            </p>
                                        </div>
                                        <div class="col-xs-6">
                                            <span
                                                class="icoleaf bg-danger text-white"
                                            >
                                                <i
                                                    class="icon-user-following"
                                                ></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Welcome Modal -->
                        <div
                            class="modal fade mass-campaign-welcome-modal"
                            tabindex="-1"
                            role="dialog"
                            aria-labelledby="myLargeModalLabel"
                            aria-hidden="true"
                            style="display: none"
                            data-backdrop="static"
                            data-keyboard="false"
                        >
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-body">
                                        <div class="carousel-widget">
                                            <div class="image-overlay"></div>
                                            <div
                                                id="myCarousel"
                                                class="carousel slide"
                                                data-ride="carousel"
                                            >
                                                <div class="carousel-inner">
                                                    <div class="item active">
                                                        <div class="a-img">
                                                            <p
                                                                class="m-t-15 m-b-40"
                                                            >
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    class="font-semibold text-white"
                                                                    style="
                                                                        font-size: 26px;
                                                                        color: #484848 !important;
                                                                    "
                                                                >
                                                                    WELCOME TO
                                                                    MAILVIO MASS
                                                                    BROADCASTING
                                                                    DASHBOARD
                                                                </a>
                                                            </p>
                                                        </div>
                                                        <div
                                                            class="q-text m-t-40 m-b-40"
                                                        >
                                                            <p
                                                                class="font-light font-20"
                                                                style="
                                                                    color: #484848;
                                                                "
                                                            >
                                                                Send mass
                                                                campaigns from
                                                                multiple
                                                                verified mailvio
                                                                accounts, all at
                                                                once.
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row m-t-40">
                                                <div class="col-md-6 col-sm-6">
                                                    <button
                                                        class="btn btn-success btn-rounded waves-effect waves-light custom-button"
                                                        type="button"
                                                        data-dismiss="modal"
                                                    >
                                                        <span class="btn-label">
                                                            <i
                                                                class="icon-rocket"
                                                            ></i>
                                                        </span>
                                                        CONTINUE TO DASHBOARD
                                                    </button>
                                                </div>
                                                <div class="col-md-6 col-sm-6">
                                                    <button
                                                        class="btn btn-success btn-rounded waves-effect waves-light custom-button"
                                                        type="button"
                                                        onclick="gotoTranspondPage('home')"
                                                    >
                                                        <span class="btn-label">
                                                            <i
                                                                class="icon-arrow-right-circle"
                                                            ></i>
                                                        </span>
                                                        Agency Account and
                                                        Personal Account
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="row"
                            v-if="recentCampaigns.length > 0"
                        >
                            <div class="col-md-12">
                                <div class="white-box campaigns-table">
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <h4 class="box-title">
                                                Recent Campaigns
                                            </h4>
                                        </div>
                                        <div class="col-sm-6">
                                            <button
                                                onclick="gotoTranspondPage('campaigns')"
                                                class="btn btn-outline btn-rounded btn-success"
                                                style="float: right"
                                            >
                                                View all Campaigns
                                            </button>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Campaign Name</th>
                                                    <th>Status</th>
                                                    <th>Opened</th>
                                                    <th>Clicked</th>
                                                    <th>Hard Bounces</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="(row, index) in recentCampaigns"
                                                >
                                                    <td>
                                                        <a
                                                            href="javascript:void(0);"
                                                            @click="openCampaignDetailsPage(row.id)"
                                                        >
                                                            {{
                                                                row.campaignName
                                                            }}
                                                        </a>
                                                    </td>
                                                    <td>{{ row.status }}</td>
                                                    <td
                                                        v-html="getCampaignStats(row, 'opened')"
                                                    ></td>
                                                    <td
                                                        v-html="getCampaignStats(row, 'clicked')"
                                                    ></td>
                                                    <td
                                                        v-html="getCampaignStats(row, 'hardBounced')"
                                                    ></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===== Page-Container-End ===== -->
                    <footer class="footer t-a-c">© 2022 Mailvio</footer>
                </div>
                <!-- ===== Page-Content-End ===== -->
            </div>
        </div>

        <style>
            .custom-button {
                background: linear-gradient(to right, #325800 1%, #a8d966 100%);
                border: 2px solid #2d995b;
            }

            .mass-campaign-welcome-modal .modal-content {
                border-radius: 50px;
            }

            .mass-campaign-welcome-modal .modal-body {
                padding: unset;
                border: 8px solid rgb(134 171 85);
                border-radius: 50px;
            }

            .mass-campaign-welcome-modal .image-overlay {
                background: #c3ff76;
                border-radius: 40px;
            }

            .modal-backdrop.in {
                opacity: 0.8;
            }
        </style>
        <!-- ===== Main-Wrapper-End ===== -->
        <!-- ===== Required JS Files===== -->
        <?php require_once "sender/partials/assets-v2.php" ?>

        <script src="<?= $plugins ?>/components/datatables/jquery.dataTables.min.js"></script>
        <!-- start - This is for export functionality only -->
        <script src="https://cdn.datatables.net/buttons/1.2.2/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.flash.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.html5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.print.min.js"></script>
        <script>
            const { createApp } = Vue
            const MAILVIO_API_URL = 'https://apiv2.mailvio.com'
            createApp({
                data() {
                    return {
                        recentCampaigns: [],
                        totalCampaignsCount: 0,
                        totalGroupsCount: 0,
                        totalSubscribersCount: 0,
                    }
                },
                mounted() {
                    this.getRecentCampaigns()
                    this.getGroupsCount()
                    this.getSubscribersCount()
                    this.showWelcomeModal()
                },
                methods: {
                    /**
                     * Get recent campaings of logged in user from transpond API
                     */
                    getRecentCampaigns() {
                        axios
                            .get(
                                `${MAILVIO_API_URL}/campaign?sortColumn=startDate&sortOrder=desc&startRecord=0&recordLimit=5&dontCount=true&status=2&status=3&status=4&status=5&status=6&status=7&status=8&status=9]&returnUser=true&returnMaster=true`,
                                {
                                    headers,
                                }
                            )
                            .then(({ data }) => {
                                if (Object.keys(data).length != 0) {
                                    this.recentCampaigns = data.Campaigns
                                    this.totalCampaignsCount = data.countTotal
                                    $('.preloader-dashboard').fadeOut()
                                }
                            })
                            .catch((error) => {
                                // if user has already logged out from transpond side, forward them to login page of mailvio as well
                                if (error.response.status == 401) {
                                    window.location =
                                        "<?= $config['mailvio_dashboard_domain'] ?>/login"
                                }
                            })
                    },
                    /**
                     * Processes Campaign Status according to types
                     * @param {object} campaign Object containing Campaign Data
                     * @param {string} Type of stats to be processed
                     * @returns {string} Returns string to be displayed on table
                     */
                    getCampaignStats(campaign, type) {
                        let numerator = 0

                        switch (type) {
                            case 'opened':
                                numerator = campaign.stats['Unique Opens']
                                break
                            case 'clicked':
                                numerator = campaign.stats['Total Clicks']
                                break
                            case 'hardBounced':
                                numerator = campaign.stats['Hard Bounces']
                                break
                            default:
                            // code block
                        }
                        numerator = Number(numerator)
                        let totalSent = Number(campaign.stats['Total Sent'])
                        let percentage =
                            totalSent > 0 ? (numerator / totalSent) * 100 : 0
                        percentage =
                            Math.round((percentage + Number.EPSILON) * 100) /
                            100 // 2 places decimal
                        return `${numerator}/${totalSent} <small>(${percentage}%)</small>`
                    },
                    /**
                     * Get total groups count for logged in user
                     */
                    getGroupsCount() {
                        axios
                            .get(`${MAILVIO_API_URL}/group/count`, {
                                headers,
                            })
                            .then(({ data }) => {
                                if (Object.keys(data).length != 0) {
                                    this.totalGroupsCount = data.Count
                                }
                            })
                            .catch((error) => {
                                // if user has already logged out from transpond side, forward them to login page of mailvio as well
                                if (error.response.status == 401) {
                                    window.location =
                                        "<?= $config['mailvio_dashboard_domain'] ?>/login"
                                }
                            })
                    },
                    /**
                     * Get total subscribers / contants count for logged in user
                     */
                    getSubscribersCount() {
                        axios
                            .get(`${MAILVIO_API_URL}/subscriber/count`, {
                                headers,
                            })
                            .then(({ data }) => {
                                if (Object.keys(data).length != 0) {
                                    this.totalSubscribersCount = data.Count
                                }
                            })
                            .catch((error) => {
                                // if user has already logged out from transpond side, forward them to login page of mailvio as well
                                if (error.response.status == 401) {
                                    window.location =
                                        "<?= $config['mailvio_dashboard_domain'] ?>/login"
                                }
                            })
                    },
                    /**
                     * Method to redirect to campaigns details page of transpond
                     * @param {string} campaignID ID of campaign
                     */
                    openCampaignDetailsPage(campaignID) {
                        gotoTranspondPage('campaigns/view/' + campaignID)
                    },
                    /**
                     * Method to show welcome modal if just logged in
                     */
                    showWelcomeModal() {
                        let welcomeModalShown = getCookie('WM')

                        // Show welcome modal only if it's the first time after login
                        // Note: this cookie will be cleared on /login.php page
                        if (welcomeModalShown != 1) {
                            $('.mass-campaign-welcome-modal').modal('show')
                            $('.mass-campaign-welcome-modal').modal({
                                backdrop: 'static',
                                keyboard: false,
                            })
                            document.cookie = `WM=1; max-age=` + 24 * 60 * 60 // Set token cookie for 1 day
                        }
                    },
                },
            }).mount('#app')
        </script>
    </body>
</html>
