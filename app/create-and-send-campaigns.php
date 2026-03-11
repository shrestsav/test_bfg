<!DOCTYPE html>
<html lang="en">
    <head>
        <?php require_once "sender/partials/head-v2.php" ?>
        <script src="<?= $plugins ?>/components/ckeditor/ckeditor.js"></script>
        <script src="<?= $plugins ?>/components/ckeditor/init.js"></script>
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
                            <div class="col-lg-12 col-sm-12 col-xs-12">
                                <div class="white-box vtabs-white-box">
                                    <h3 class="box-title">
                                        Mass Broadcasting
                                        <small>
                                            (Send Mass Campaign from Authorized
                                            Accounts)
                                        </small>
                                        <div
                                            class="col-lg-3 col-sm-2 col-xs-12"
                                            style="float: right"
                                        >
                                            <button
                                                class="btn btn-block btn-success btn-rounded"
                                                v-if="selectedTab == 'select-campaign'"
                                                @click="selectTab('select-user')"
                                                :disabled="!campaignSelected"
                                            >
                                                <span>
                                                    SELECT USER ACCOUNTS
                                                </span>

                                                <i
                                                    class="ti-arrow-right m-l-15"
                                                ></i>
                                            </button>
                                            <button
                                                class="btn btn-block btn-success btn-rounded"
                                                v-if="selectedTab == 'select-user'"
                                                @click="selectTab('schedule-and-send')"
                                                :disabled="!campaignSelected || !usersSelected"
                                            >
                                                <span>SCHEDULE</span>
                                                <i
                                                    class="ti-arrow-right m-l-15"
                                                ></i>
                                            </button>
                                        </div>
                                    </h3>
                                    <div class="vtabs customvtab m-t-20">
                                        <ul class="nav tabs-vertical">
                                            <li
                                                class="tab"
                                                :class="selectedTab == 'select-campaign' ? 'active' : ''"
                                            >
                                                <a
                                                    data-toggle="tab"
                                                    href="#select-campaign"
                                                    :aria-expanded="selectedTab == 'select-campaign' ? true : false"
                                                    @click="selectTab('select-campaign')"
                                                    :class="completed ? 'disabled-tab' : ''"
                                                >
                                                    <span class="hidden-xs">
                                                        <small>Step 1</small>
                                                        - Select Campaign
                                                    </span>
                                                </a>
                                            </li>
                                            <li
                                                class="tab"
                                                :class="selectedTab == 'select-user' ? 'active' : ''"
                                            >
                                                <a
                                                    data-toggle="tab"
                                                    href="#select-user"
                                                    :aria-expanded="selectedTab == 'select-user' ? true : false"
                                                    @click="selectTab('select-user')"
                                                    :class="!campaignSelected || completed ? 'disabled-tab' : ''"
                                                >
                                                    <span class="hidden-xs">
                                                        <small>Step 2</small>
                                                        - Select Users
                                                    </span>
                                                </a>
                                            </li>
                                            <li
                                                class="tab"
                                                :class="selectedTab == 'schedule-and-send' ? 'active' : ''"
                                            >
                                                <a
                                                    :aria-expanded="selectedTab == 'schedule-and-send' ? true : false"
                                                    data-toggle="tab"
                                                    href="#schedule-and-send"
                                                    @click="selectTab('schedule-and-send')"
                                                    :class="(!campaignSelected || !usersSelected || completed) ? 'disabled-tab' : ''"
                                                >
                                                    <span class="hidden-xs">
                                                        <small>Step 3</small>
                                                        - Schedule & Send
                                                    </span>
                                                </a>
                                            </li>
                                            <li
                                                class="tab"
                                                :class="selectedTab == 'completed' ? 'active' : ''"
                                            >
                                                <a
                                                    :aria-expanded="selectedTab == 'completed' ? true : false"
                                                    data-toggle="tab"
                                                    href="#completed"
                                                    @click="selectTab('completed')"
                                                    :class="!completed ? 'disabled-tab' : ''"
                                                >
                                                    <span class="hidden-xs">
                                                        <small>Step 4</small>
                                                        - Completed
                                                    </span>
                                                </a>
                                            </li>
                                        </ul>
                                        <div class="tab-content">
                                            <div
                                                id="select-campaign"
                                                class="tab-pane"
                                                :class="selectedTab == 'select-campaign' ? 'active' : ''"
                                            >
                                                <div class="row">
                                                    <div
                                                        class="col-lg-12 col-md-12 col-sm-12 col-xs-12"
                                                    >
                                                        <div class="white-box">
                                                            <div
                                                                class="table-responsive table-campaigns-div"
                                                            >
                                                                <table
                                                                    id="table-campaigns"
                                                                    class="table table-hover"
                                                                >
                                                                    <thead>
                                                                        <tr>
                                                                            <th>
                                                                                #
                                                                            </th>
                                                                            <th>
                                                                                Name
                                                                            </th>
                                                                            <th>
                                                                                Status
                                                                            </th>
                                                                            <th>
                                                                                Date
                                                                                Added
                                                                            </th>
                                                                            <th>
                                                                                Action
                                                                            </th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <tr
                                                                            v-for="(campaign, index) in campaigns.Campaigns"
                                                                        >
                                                                            <td>
                                                                                {{
                                                                                    index +
                                                                                        1
                                                                                }}
                                                                            </td>
                                                                            <td>
                                                                                {{
                                                                                    campaign.campaignName
                                                                                }}
                                                                            </td>
                                                                            <td>
                                                                                {{
                                                                                    campaign.status
                                                                                }}
                                                                            </td>
                                                                            <td>
                                                                                {{
                                                                                    parseDate(
                                                                                        campaign.dateAdded
                                                                                    )
                                                                                }}
                                                                            </td>
                                                                            <td
                                                                                style="
                                                                                    width: 156px;
                                                                                "
                                                                            >
                                                                                <a
                                                                                    class="btn btn-info"
                                                                                    @click="selectCampaign(campaign)"
                                                                                    v-if="!campaignSelected"
                                                                                >
                                                                                    Select
                                                                                </a>
                                                                                <a
                                                                                    class="btn btn-success m-r-10"
                                                                                    v-else-if="selectedCampaign.id == campaign.id"
                                                                                    disabled
                                                                                >
                                                                                    Selected
                                                                                </a>
                                                                                <a
                                                                                    class="btn btn-custom collapseble"
                                                                                    v-if="selectedCampaign.id == campaign.id"
                                                                                    @click="unselectCampaign()"
                                                                                >
                                                                                    <i
                                                                                        class="ti-close"
                                                                                    ></i>
                                                                                </a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                            <div
                                                                class="preloader-campaigns"
                                                            >
                                                                <div
                                                                    class="cssload-speeding-wheel"
                                                                ></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="clearfix"></div>
                                            </div>
                                            <div
                                                id="select-user"
                                                class="tab-pane"
                                                :class="selectedTab == 'select-user' ? 'active' : ''"
                                            >
                                                <div class="row">
                                                    <div
                                                        class="col-lg-12 col-md-12 col-sm-12 col-xs-12"
                                                    >
                                                        <div class="white-box">
                                                            <div
                                                                class="table-responsive table-users-div"
                                                            >
                                                                <table
                                                                    id="table-users"
                                                                    class="table table-hover"
                                                                >
                                                                    <thead>
                                                                        <tr>
                                                                            <th>
                                                                                #
                                                                            </th>
                                                                            <th>
                                                                                Name
                                                                            </th>
                                                                            <th>
                                                                                Email
                                                                            </th>
                                                                            <th>
                                                                                Select
                                                                            </th>
                                                                            <th>
                                                                                Groups
                                                                            </th>
                                                                            <th></th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <tr
                                                                            v-for="(user, index) in authorizedUsers"
                                                                        >
                                                                            <td>
                                                                                {{
                                                                                    index +
                                                                                        1
                                                                                }}
                                                                            </td>
                                                                            <td>
                                                                                {{
                                                                                    user.first_name
                                                                                }}
                                                                                {{
                                                                                    user.last_name
                                                                                }}
                                                                            </td>
                                                                            <td>
                                                                                {{
                                                                                    user.email
                                                                                }}
                                                                            </td>
                                                                            <td>
                                                                                <input
                                                                                    type="checkbox"
                                                                                    id="checkbox"
                                                                                    @change="selectUserAccount($event, user, index)"
                                                                                />
                                                                            </td>
                                                                            <td>
                                                                                <a
                                                                                    v-if="user.groups && user.groups.length"
                                                                                    @click="selectGroups(user, index)"
                                                                                    class="btn btn-info"
                                                                                >
                                                                                    Select
                                                                                    Groups
                                                                                </a>
                                                                                <small
                                                                                    v-else-if="user.selectStatus == false && user.groups && user.groups.length == 0"
                                                                                    style="
                                                                                        color: red;
                                                                                    "
                                                                                >
                                                                                    User
                                                                                    has
                                                                                    0
                                                                                    groups
                                                                                </small>
                                                                            </td>
                                                                            <td>
                                                                                <a
                                                                                    v-if="user.groups && user.groups.length"
                                                                                    @click="editTemplate(user, index)"
                                                                                    style="
                                                                                        cursor: pointer;
                                                                                    "
                                                                                >
                                                                                    Edit
                                                                                    Template
                                                                                </a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                            <div
                                                                class="preloader-users"
                                                            >
                                                                <div
                                                                    class="cssload-speeding-wheel"
                                                                ></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="clearfix"></div>
                                            </div>
                                            <div
                                                id="schedule-and-send"
                                                class="tab-pane"
                                                :class="selectedTab == 'schedule-and-send' ? 'active' : ''"
                                            >
                                                <div class="row">
                                                    <div
                                                        class="col-lg-12 col-md-12 col-sm-12 col-xs-12"
                                                    >
                                                        <div class="white-box">
                                                            <h3
                                                                class="box-title"
                                                            >
                                                                Schedule
                                                            </h3>
                                                            <div class="row">
                                                                <div
                                                                    class="col-md-6"
                                                                >
                                                                    <form
                                                                        class="form-horizontal m-l-15"
                                                                    >
                                                                        <div
                                                                            class="form-group"
                                                                        >
                                                                            <label
                                                                                class="control-label"
                                                                            >
                                                                                Start
                                                                                Date
                                                                            </label>
                                                                            <input
                                                                                type="datetime-local"
                                                                                class="form-control"
                                                                                v-model="scheduledDateTime"
                                                                            />
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                                <div
                                                                    class="col-md-1"
                                                                ></div>
                                                                <div
                                                                    class="col-md-3"
                                                                >
                                                                    <button
                                                                        class="btn btn-block btn-success btn-rounded waves-effect waves-light m-t-25"
                                                                        @click="sendMassCampaign()"
                                                                        :disabled="!campaignSelected || !usersSelected || scheduledDateTime == ''"
                                                                    >
                                                                        <span>
                                                                            Send
                                                                            Campaign
                                                                        </span>
                                                                        <i
                                                                            class="ti-arrow-right m-l-15"
                                                                        ></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="clearfix"></div>
                                            </div>
                                            <div
                                                id="completed"
                                                class="tab-pane"
                                                :class="selectedTab == 'completed' ? 'active' : ''"
                                            >
                                                <div class="row">
                                                    <div
                                                        class="col-lg-12 col-md-12 col-sm-12 col-xs-12"
                                                    >
                                                        <div
                                                            class="white-box"
                                                            style="
                                                                text-align: center;
                                                            "
                                                        >
                                                            <h1
                                                                class="box-title"
                                                                style="
                                                                    font-size: 25px;
                                                                "
                                                            >
                                                                SUCCESSFUL
                                                            </h1>
                                                            <div
                                                                class="panel panel-default"
                                                            >
                                                                <div
                                                                    class="panel-wrapper collapse in"
                                                                >
                                                                    <div
                                                                        class="panel-body"
                                                                    >
                                                                        <p
                                                                            style="
                                                                                font-size: 25px;
                                                                            "
                                                                        >
                                                                            Campaign
                                                                            <b>
                                                                                {{
                                                                                    selectedCampaign.campaignName
                                                                                }}
                                                                            </b>
                                                                            has
                                                                            been
                                                                            scheduled
                                                                            for
                                                                            broadcasting
                                                                            from
                                                                            {{
                                                                                selectedUsers.length
                                                                            }}
                                                                            User
                                                                            Account
                                                                            successfully.
                                                                        </p>
                                                                    </div>
                                                                    <div
                                                                        class="panel-footer"
                                                                    >
                                                                        <a
                                                                            class="btn btn-info btn-outline btn-rounded m-t-10"
                                                                            @click="redirectUser()"
                                                                        >
                                                                            Send
                                                                            Next
                                                                            Mass
                                                                            Campaign
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="clearfix"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- MODALS -->
                            <div
                                id="view-user-groups-modal"
                                class="modal fade"
                                tabindex="-1"
                                role="dialog"
                                aria-labelledby="myModalLabel"
                                aria-hidden="true"
                                style="display: none"
                            >
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <div class="row">
                                                <div class="col-md-7">
                                                    <h4 class="modal-title">
                                                        Select Groups
                                                        <small>
                                                            (These groups will
                                                            be selected for the
                                                            campaign)
                                                        </small>
                                                    </h4>
                                                </div>
                                                <div class="col-md-4">
                                                    <select
                                                        @change="selectDomain($event, selectedUser.domains)"
                                                        class="form-control"
                                                    >
                                                        <option
                                                            disabled
                                                            selected
                                                        >
                                                            Domains
                                                        </option>
                                                        <option
                                                            v-for="(domain, index) in selectedUser.domains"
                                                            :value="index"
                                                            :selected="index == selectedUser.selectedDomainIndex"
                                                        >
                                                            {{
                                                                domain.domainName
                                                            }}
                                                        </option>
                                                    </select>
                                                </div>
                                                <div class="col-md-1">
                                                    <button
                                                        type="button"
                                                        data-dismiss="modal"
                                                        class="btn btn-success btn-circle btn-xs"
                                                        style="float: right"
                                                    >
                                                        <i
                                                            class="fa fa-check"
                                                        ></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label
                                                            class="control-label"
                                                        >
                                                            From Name
                                                        </label>
                                                        <input
                                                            disabled
                                                            type="text"
                                                            id="fromName"
                                                            class="form-control"
                                                            placeholder="From Name"
                                                            :value="selectedUser.fromName"
                                                        />
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label
                                                            class="control-label"
                                                        >
                                                            From Email
                                                        </label>
                                                        <input
                                                            disabled
                                                            type="text"
                                                            id="fromAddress"
                                                            class="form-control"
                                                            placeholder="From Email"
                                                            :value="selectedUser.fromAddress"
                                                        />
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label
                                                            class="control-label"
                                                        >
                                                            Reply Email
                                                        </label>
                                                        <input
                                                            disabled
                                                            :value="selectedUser.replyAddress"
                                                            type="text"
                                                            id="replyAddress"
                                                            class="form-control"
                                                            placeholder="Reply Email"
                                                        />
                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                class="white-box"
                                                style="margin-bottom: 0px"
                                            >
                                                <button
                                                    class="btn btn-outline btn-rounded btn-info btn-xs"
                                                    @click="selectUnselectAllGroups(true)"
                                                >
                                                    Select All
                                                </button>
                                                <button
                                                    class="btn btn-outline btn-rounded btn-warning btn-xs m-l-15"
                                                    @click="selectUnselectAllGroups(false)"
                                                >
                                                    Unselect All
                                                </button>

                                                <div
                                                    id="user-groups-table"
                                                    class="table-responsive"
                                                >
                                                    <table
                                                        class="table table-hover"
                                                    >
                                                        <thead>
                                                            <tr>
                                                                <th>#</th>
                                                                <th>
                                                                    Group Name
                                                                </th>
                                                                <th>
                                                                    Subscribers
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr
                                                                v-for="(group, index) in selectedUser.groups"
                                                            >
                                                                <td>
                                                                    <input
                                                                        :checked="group.checked"
                                                                        type="checkbox"
                                                                        id="checkbox"
                                                                        @change="checkGroup($event, group, selectedUser.index)"
                                                                    />
                                                                </td>
                                                                <td>
                                                                    {{
                                                                        group.groupName
                                                                    }}
                                                                </td>

                                                                <td>
                                                                    {{
                                                                        group.totalSubscribers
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

                            <div
                                id="modify-template-modal"
                                class="modal fade"
                                tabindex="-1"
                                role="dialog"
                                aria-labelledby="myModalLabel"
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
                                                EDIT TEMPLATE
                                            </h4>
                                        </div>
                                        <div
                                            class="modal-body"
                                            style="padding: unset"
                                        >
                                            <div id="editor"></div>
                                        </div>
                                        <div class="modal-footer">
                                            <button
                                                type="button"
                                                class="btn btn-danger waves-effect text-left"
                                                data-dismiss="modal"
                                            >
                                                Cancel
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-info waves-effect text-left"
                                                @click="saveTemplate()"
                                            >
                                                Save
                                            </button>
                                        </div>
                                    </div>
                                    <!-- /.modal-content -->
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
            .vtabs .tabs-vertical {
                width: 200px;
            }

            .vtabs {
                width: 100%;
            }

            .vtabs .tab-content {
                display: table-cell;
                padding: 0px 20px;
                vertical-align: top;
            }

            .disabled-tab {
                pointer-events: none;
            }

            input[type='checkbox'] {
                height: 20px;
                width: 20px;
            }

            .blockUI .transparent-white h4 {
                color: white;
            }
        </style>
        <!-- ===== Plugin CSS ===== -->
        <link
            href="<?= $plugins ?>/components/icheck/skins/all.css"
            rel="stylesheet"
        />
        <script src="<?= $plugins ?>/components/datatables/jquery.dataTables.min.js"></script>
        <!--BlockUI Script -->
        <script src="<?= $plugins ?>/components/blockUI/jquery.blockUI.js"></script>
        <script src="<?= $plugins ?>/components/icheck/icheck.min.js"></script>
        <script src="<?= $plugins ?>/components/icheck/icheck.init.js"></script>
        <script src="<?= $js ?>/moment.js"></script>
        <!--slimscroll JavaScript -->
        <script src="<?= $js ?>/jquery.slimscroll.js"></script>

        <script>
            const { createApp } = Vue

            createApp({
                data() {
                    return {
                        successMessage: '',
                        errorMessage: '',
                        campaigns: {},
                        selectedCampaign: {},
                        selectedUser: {},
                        authorizedUsers: [],
                        checked: '',
                        scheduledDateTime: '',
                        selectedTab: 'select-campaign', // select-campaign | select-user | schedule-and-send
                        completed: false,
                        htmlContents: {
                            beforeBody: '',
                        },
                    }
                },
                mounted() {
                    this.getCampaigns()
                    this.getAuthorizedAccounts()

                    $('#user-groups-table').slimScroll({
                        height: '250px',
                    })

                    $('#view-user-groups-modal').on('hidden.bs.modal', () => {
                        this.resetSelectedUser()
                    })

                    $(document).ready(function () {
                        // Initialize ckeditor with configs
                        initSample()
                        CKEDITOR.config.allowedContent = true
                        CKEDITOR.config.height = 500
                        CKEDITOR.config.width = 'auto'
                        
                        /**
                         * Dirty hack to enable ckeditor edit link modal input to work on bootstrap modal
                         */
                        $.fn.modal.Constructor.prototype.enforceFocus =
                            function () {
                                var $modalElement = this.$element
                                $(document).on('focusin.modal', function (e) {
                                    if (
                                        $modalElement.length > 0 &&
                                        $modalElement[0] !== e.target &&
                                        !$modalElement.has(e.target).length &&
                                        $(e.target).parentsUntil(
                                            '*[role="dialog"]'
                                        ).length === 0
                                    ) {
                                        $modalElement.focus()
                                    }
                                })
                            }
                    })
                },
                methods: {
                    /**
                     * Method to edit HTML template of campaign for selected User
                     * @param {object} user User object
                     * @param {integer} index index of user selected from authorized users list
                     */
                    editTemplate(user, index) {
                        this.selectedUser = user
                        this.selectedUser.index = index

                        // Select the Default template Html from selected campaign
                        let templateHtml = this.selectedCampaign.Template
                            ? this.selectedCampaign.Template.templateHTML
                            : ''

                        // If user has already edited the template, load that data
                        if (user.templateHtml && user.templateHtml != '') {
                            templateHtml = user.templateHtml
                        }

                        if (templateHtml == '') {
                            alert('Template not selected')
                            return
                        }

                        // Seperate html contents before <body> and store it so as to append after editing is done from ckeditor
                        // This is done to store style elements created from transpond template editor
                        let startHtml = ''
                        let headEnd = '<body>'
                        let beforeBody = templateHtml.substring(
                            templateHtml.indexOf(startHtml) + startHtml.length,
                            templateHtml.indexOf(headEnd)
                        )
                        this.htmlContents.beforeBody = beforeBody

                        // Seperate the contents between <body> and </body> and pass it to ckeditor
                        let body = '<body>'
                        let bodyEnd = '</body>'
                        let strippedHTML = templateHtml.substring(
                            templateHtml.indexOf(body) + body.length,
                            templateHtml.indexOf(bodyEnd)
                        )

                        CKEDITOR.instances.editor.setData(strippedHTML) // Set template on ckeditor

                        // Display popup modal with ckeditor
                        $('#modify-template-modal').modal(
                            {
                                backdrop: 'static',
                                keyboard: false,
                            },
                            'show'
                        )
                    },
                    /**
                     * Method to save template for selected user
                     */
                    saveTemplate() {
                        // Get the edited contents from ckeditor and attach required html tags
                        let updatedTemplateHTML =
                            CKEDITOR.instances.editor.getData()
                        let htmlContent = this.htmlContents.beforeBody

                        htmlContent += '<body>'
                        htmlContent += updatedTemplateHTML
                        htmlContent += '</body></html>'

                        this.selectedUser.templateHtml = htmlContent

                        $('#modify-template-modal').modal('hide')
                    },
                    /**
                     * Method to format datetime
                     * @param {string} date Datetime string
                     * @returns {string} Formatted Datetime
                     */
                    parseDate(date) {
                        return moment(date).format('YYYY-MM-DD HH:mm')
                    },
                    /**
                     * Get 50 recent campaings of logged in user from transpond API
                     */
                    getCampaigns() {
                        axios
                            .get(
                                'https://apiv2.mailvio.com/campaign?sortColumn=startDate&sortOrder=desc&startRecord=0&recordLimit=50',
                                {
                                    headers,
                                }
                            )
                            .then(({ data }) => {
                                this.campaigns = data
                                setTimeout(() => {
                                    $('#table-campaigns').DataTable()
                                }, 100)
                                $('.preloader-campaigns').fadeOut() // Close Spinner Animation
                            })
                            .catch(({ response }) => {
                                // if user has already logged out from transpond side, forward them to login page of mailvio as well
                                if (response.status == 401) {
                                    window.location =
                                        "<?= $config['mailvio_dashboard_domain'] ?>/login"
                                }
                            })
                    },
                    /**
                     * Method to set selectedTab with selected tab string
                     */
                    selectTab(tab) {
                        this.selectedTab = tab
                    },
                    /**
                     * Method to set get data related with selectedCampaign
                     */
                    selectCampaign(campaign) {
                        this.blockUI(
                            'div.table-campaigns-div',
                            'Please wait...'
                        )

                        axios
                            .get(
                                'https://apiv2.mailvio.com/campaign/' +
                                    campaign.id,
                                {
                                    headers,
                                }
                            )
                            .then(({ data }) => {
                                this.selectedCampaign = data.Campaign
                                this.selectedTab = 'select-user'
                                this.unblockUI('div.table-campaigns-div')
                            })
                            .catch(({ response }) => {
                                // if user has already logged out from transpond side, forward them to login page of mailvio as well
                                if (response.status == 401) {
                                    window.location =
                                        "<?= $config['mailvio_dashboard_domain'] ?>/login"
                                }
                            })
                    },
                    /**
                     * Method to set selectedCampaign to empty object
                     */
                    unselectCampaign() {
                        this.selectedCampaign = {}

                        // Reset Modified Templates for all selected Users
                        this.selectedUsers.forEach((user) => {
                            user.templateHtml = ''
                        })
                    },
                    /**
                     * Method to get groups of selected user when user is selected
                     */
                    selectUserAccount(event, user, index) {
                        this.$nextTick(() => {
                            if (event.target.checked) {
                                this.blockUI(
                                    'div.table-users-div',
                                    'Please wait... Fetching User Groups'
                                )
                                axios
                                    .get(
                                        '/sender/actions/mass-broadcast/getUserGroup.php?user-id=' +
                                            user.user_id
                                    )
                                    .then(({ data }) => {
                                        data = data.data

                                        user.groups = data.groups
                                        user.fromName =
                                            data.campaignDetails.fromName
                                        user.replyAddress = user.fromAddress =
                                            data.domains[0].originalEmailAddress
                                        user.domains = data.domains
                                        user.selectedDomainIndex = 0 // Always set first domain as the selected domain

                                        // If selected user has groups with subscribers, select user else unselect
                                        if (user.groups.length > 0) {
                                            user.selected = true
                                        }
                                        else {
                                            user.selectStatus = false
                                            event.target.checked = false
                                        }
                                        this.unblockUI('div.table-users-div')
                                    })
                                    .catch(({ response }) => {
                                        alert(response.data.message)
                                    })
                            }
                            else {
                                user.groups = []
                                user.selected = false
                            }
                        })
                    },
                    /**
                     * Method to select domain
                     */
                    selectDomain(event, domains) {
                        // Match the selected index with domains index
                        let selectedIndex = event.target.value
                        let selectedDomain = domains[selectedIndex]

                        this.selectedUser.selectedDomainIndex = selectedIndex
                        this.selectedUser.replyAddress =
                            this.selectedUser.fromAddress =
                                selectedDomain.originalEmailAddress
                    },
                    /**
                     * Method to set selectedUser, user.fromName, user.fromAddress, user.replyAddress when user clicks on select group button
                     */
                    selectGroups(user, index) {
                        $('#view-user-groups-modal').modal()
                        this.selectedUser = user
                        this.selectedUser.index = index

                        setTimeout(() => {
                            $('#table-user-groups').DataTable()
                        }, 100)
                    },
                    /**
                     * Method to unselect all selected groups
                     */
                    selectUnselectAllGroups(type) {
                        this.selectedUser.groups.forEach((group) => {
                            group.checked = type
                        })
                    },
                    /**
                     * Method to select all groups
                     */
                    resetSelectedUser() {
                        this.selectedUser = {}
                    },
                    /**
                     * Method which is triggered when group is checked / unchecked
                     */
                    checkGroup(event, group, index) {
                        this.$nextTick(() => {
                            // Change checked flag on group to true
                            if (event.target.checked) {
                                group.checked = true
                            }
                            // Change checked flag on group to false
                            else {
                                group.checked = false
                            }
                        })
                    },
                    /**
                     * Method to send Mass campaign with transpond API when every thing is set
                     */
                    sendMassCampaign() {
                        this.blockUI(
                            'div#schedule-and-send',
                            'Please wait... Sending mass campaign on behalf of ' +
                                this.selectedUsers.length +
                                ' Users'
                        )
                        let campaign = this.selectedCampaign

                        // Cleanup campaign with required data
                        let campaignData = {
                            campaignID: campaign.id,
                            campaignName: campaign.campaignName,
                            subject: campaign.subject,
                            type: campaign.type,
                            startDate: this.scheduledDateTimeInUTC,
                            templateHtml: campaign.Template
                                ? campaign.Template.templateHTML
                                : campaign.templateHTML,
                            notes: campaign.notes,
                        }

                        // Prepare post data
                        let postData = {
                            campaignData,
                            selectedUsers: this.selectedUsers,
                        }

                        // Send Campaign
                        axios
                            .post(
                                '/sender/actions/mass-broadcast/sendMassCampaign.php',
                                postData
                            )
                            .then(({ data }) => {
                                if (data.success) {
                                    this.unblockUI('div#schedule-and-send')
                                    this.completed = true
                                    this.selectTab('completed')
                                }
                            })
                            .catch(({ response }) => {
                                console.log(response.data)
                            })
                    },
                    /**
                     * Method to get user accounts which have given access to logged in user to send Mass campaign on behalf of their account
                     */
                    getAuthorizedAccounts() {
                        axios
                            .get(
                                '/sender/actions/mass-broadcast/requestedAccounts.php?requested_accounts=1&approved=1'
                            )
                            .then(({ data }) => {
                                this.authorizedUsers =
                                    data.data.requested_accounts
                                setTimeout(() => {
                                    $('#table-users').DataTable()
                                }, 100)
                                $('.preloader-users').fadeOut() // Close Spinner Animation
                            })
                            .catch(({ response }) => {
                                console.log(response.data)
                            })
                    },
                    /**
                     * Method to reset successMessage and errorMessage to ''
                     */
                    resetMessages() {
                        this.successMessage = ''
                        this.errorMessage = ''
                    },
                    /**
                     * Method to trigger blockUI jquery plugin
                     */
                    blockUI(div, message) {
                        $(div).block({
                            message:
                                '<div class="transparent-white"><div class="processing-preloader"><div class="cssload-speeding-wheel"></div></div><br><h4>' +
                                message +
                                '</h4></div>',
                            css: {
                                border: 'unset',
                                width: 'auto',
                                padding: '20px 50px',
                                'border-radius': '40px',
                                'background-color': 'rgb(244 248 249 / 0%)',
                            },
                        })
                    },
                    /**
                     * Method to untrigger blockUI jquery plugin
                     */
                    unblockUI(div) {
                        $(div).unblock()
                    },
                    /**
                     * Method to reload browser tab
                     */
                    redirectUser() {
                        window.location.reload()
                    },
                },
                computed: {
                    /**
                     * Filters and returns selected users
                     * @returns {array} Filtered selected users array
                     */
                    selectedUsers() {
                        return this.authorizedUsers.filter(
                            (user) => user.selected
                        )
                    },
                    /**
                     * Flag if campaign is selected
                     * @returns {bool} true OR false
                     */
                    campaignSelected() {
                        return !Object.keys(this.selectedCampaign).length == 0
                    },
                    /**
                     * Flag if user is selected
                     * @returns {bool} true OR false
                     */
                    usersSelected() {
                        return this.selectedUsers.length > 0 ? true : false
                    },
                    /**
                     * Converts selected schedule time in UTC time
                     * @returns {string} UTC datetime
                     */
                    scheduledDateTimeInUTC() {
                        let scheduledDateTimeInUTC = ''
                        if (this.scheduledDateTime != '')
                            scheduledDateTimeInUTC = new Date(
                                this.scheduledDateTime
                            ).toISOString()
                        return scheduledDateTimeInUTC
                    },
                },
            }).mount('#app')
        </script>
    </body>
</html>
