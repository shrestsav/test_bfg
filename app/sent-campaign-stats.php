<!DOCTYPE html>
<html lang="en">
    <head>
        <?php require_once "sender/partials/head-v2.php" ?>
    </head>

    <body class="fix-header">
        <!-- ===== Main-Wrapper ===== -->
        <div id="app">
            <div id="wrapper">
                <div class="preloader">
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
                            <div class="col-md-12">
                                <div class="white-box campaigns-table">
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <h4 class="box-title">
                                                Sent Mass Campaign Stats
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table
                                            id="table-campaigns"
                                            class="table table-hover"
                                        >
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Name</th>
                                                    <th>Sent From</th>
                                                    <th>Total Email Sent</th>
                                                    <th>Opens</th>
                                                    <th>Clicks</th>
                                                    <th>Hard Bounces</th>
                                                    <th>Junk Reports</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="(campaign, index) in sentMassCampaigns"
                                                >
                                                    <td>{{ index + 1 }}</td>
                                                    <td>
                                                        {{
                                                            campaign.campaign_name
                                                        }}
                                                    </td>
                                                    <td
                                                        :title="campaign.from_addresses.join(', ')"
                                                    >
                                                        {{
                                                            campaign
                                                                .from_addresses
                                                                .length
                                                        }}
                                                        User Accounts
                                                    </td>
                                                    <td
                                                        :title="'Sent to ' + campaign.total_sent + ' Emails'"
                                                    >
                                                        {{
                                                            campaign.total_sent
                                                        }}
                                                    </td>
                                                    <td>
                                                        {{
                                                            campaign.total_opens
                                                        }}
                                                    </td>
                                                    <td>
                                                        {{
                                                            campaign.total_clicks
                                                        }}
                                                    </td>
                                                    <td>
                                                        {{
                                                            campaign.hard_bounces
                                                        }}
                                                    </td>
                                                    <td>
                                                        {{
                                                            campaign.total_junk_reports
                                                        }}
                                                    </td>
                                                    <td>
                                                        <button
                                                            @click="getCampaignIndepthStats(campaign)"
                                                            class="btn btn-outline btn-rounded btn-success"
                                                        >
                                                            View More
                                                        </button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- MODALS -->
                        <div
                            id="campaign-details-modal"
                            class="modal fade"
                            tabindex="-1"
                            role="dialog"
                            aria-hidden="true"
                            style="display: none"
                        >
                            <div
                                class="modal-dialog modal-lg"
                                style="width: 1200px"
                            >
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button
                                            type="button"
                                            class="close"
                                            data-dismiss="modal"
                                            aria-hidden="true"
                                        >
                                            ×
                                        </button>
                                        <h4 class="modal-title">
                                            {{
                                                selectedMassCampaign.campaign_name
                                            }}
                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <div
                                            class="white-box"
                                            style="margin-bottom: 0px"
                                        >
                                            <div
                                                id="user-groups-table"
                                                class="table-responsive"
                                                v-if="indepthCampaignStats.length > 0"
                                            >
                                                <table
                                                    class="table table-hover"
                                                >
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>From Name</th>
                                                            <th>From Email</th>
                                                            <th>Status</th>
                                                            <th>Total Sent</th>
                                                            <th>Total Opens</th>
                                                            <th>
                                                                Total Clicks
                                                            </th>
                                                            <th>
                                                                Hard Bounces
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr
                                                            v-for="(campaign, index) in indepthCampaignStats"
                                                        >
                                                            <td>
                                                                {{ index + 1 }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.from_name
                                                                }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.from_address
                                                                }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.transpond_status
                                                                }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.total_sent
                                                                }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.total_opens
                                                                }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.total_clicks
                                                                }}
                                                            </td>
                                                            <td>
                                                                {{
                                                                    campaign.hard_bounces
                                                                }}
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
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

        <!-- ===== Main-Wrapper-End ===== -->
        <!-- ===== Required JS Files===== -->
        <?php require_once "sender/partials/assets-v2.php" ?>

        <style>
            tr:hover {
                cursor: pointer;
            }
        </style>

        <script>
            const { createApp } = Vue

            createApp({
                data() {
                    return {
                        sentMassCampaigns: [],
                        indepthCampaignStats: [],
                        selectedMassCampaign: {},
                    }
                },
                mounted() {
                    this.getSentMassCampaigns()
                    $('#campaign-details-modal').on('hidden.bs.modal', () => {
                        this.resetSelectedCampaign()
                    })
                },
                methods: {
                    /**
                     * Method to get list of sent mass campaigns
                     */
                    getSentMassCampaigns() {
                        axios
                            .get(
                                `/sender/actions/mass-broadcast/sentMassCampaignStats`
                            )
                            .then(({ data }) => {
                                this.sentMassCampaigns = data.data
                            })
                            .catch(({ response }) => {
                                alert(response.data.message)
                            })
                    },
                    /**
                     * Method to get indepth campaign stats
                     * @param {object} campaign Campaign Data
                     */
                    getCampaignIndepthStats(campaign) {
                        this.selectedMassCampaign = campaign
                        axios
                            .get(
                                `/sender/actions/mass-broadcast/sentMassCampaignStats?parent_campaign_id=${campaign.parent_campaign_id}`
                            )
                            .then(({ data }) => {
                                console.log(data.data)
                                this.indepthCampaignStats = data.data
                            })
                            .catch(({ response }) => {
                                alert(response.data.message)
                            })
                            .finally((a) => {
                                $('#campaign-details-modal').modal()
                            })
                    },
                    /**
                     * Method to reset selectedMassCampaign and indepthCampaignStats data
                     */
                    resetSelectedCampaign() {
                        this.selectedMassCampaign = {}
                        this.indepthCampaignStats = []
                    },
                },
                computed: {},
            }).mount('#app')
        </script>
    </body>
</html>
