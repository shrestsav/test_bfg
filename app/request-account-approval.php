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
                <!-- ===== Notification Panel ===== -->
                <div
                    class="myadmin-alert myadmin-alert-img myadmin-alert-click myadmin-alert-top notification-panel"
                    :class="notification.color"
                >
                    <a
                        href="#"
                        class="closed"
                    >
                        &times;
                    </a>
                    <h4>{{ notification.type }}</h4>
                    {{ notification.message }}
                    <a
                        href="#"
                        class="closed"
                    >
                        &times;
                    </a>
                </div>
                <!-- ===== Left-Sidebar-End ===== -->
                <!-- ===== Page-Content ===== -->
                <div class="page-wrapper">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-lg-7 col-md-7 col-sm-7 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title m-b-0">
                                        Access Requested Accounts
                                    </h3>
                                    <p class="text-muted m-b-30">
                                        You have access to these accounts for
                                        Mass Broadcasting Campaigns
                                    </p>
                                    <div class="table-responsive">
                                        <table
                                            id="requested-accounts-table"
                                            class="table table-striped"
                                        >
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Status</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="(account, index) in requestedAccounts"
                                                >
                                                    <td>{{ index + 1 }}</td>
                                                    <td>
                                                        {{ account.first_name }}
                                                        {{ account.last_name }}
                                                    </td>
                                                    <td>{{ account.email }}</td>
                                                    <td>
                                                        <span
                                                            class="label label-success"
                                                            v-if="account.status == 1"
                                                        >
                                                            Approved
                                                        </span>
                                                        <span
                                                            class="label label-warning"
                                                            v-else
                                                        >
                                                            Pending
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button
                                                            type="button"
                                                            class="btn btn-danger btn-circle"
                                                            title="Delete"
                                                            @click="deleteAuthorizedRecord('requested-accounts', account, index)"
                                                            style="
                                                                margin-right: 10px;
                                                            "
                                                        >
                                                            <i
                                                                class="fa fa-times"
                                                            ></i>
                                                        </button>
                                                        <button
                                                            v-if="account.status != 1"
                                                            type="button"
                                                            class="btn btn-info btn-xs"
                                                            title="Resend email requesting approval"
                                                            @click="resendAccountAccessRequest(account.email)"
                                                        >
                                                            Remind
                                                        </button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-5 col-md-5 col-sm-5 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title m-b-0">
                                        Request for Account Approval
                                    </h3>
                                    <p class="text-muted m-b-30 font-13">
                                        Send Account Approval Link to Another
                                        Mailvio User
                                    </p>
                                    <div class="row">
                                        <div class="col-sm-12 col-xs-12">
                                            <form>
                                                <div
                                                    class="form-group"
                                                    :class="successMessage ? 'has-success' : errorMessage ? 'has-error' : ''"
                                                >
                                                    <div
                                                        class="input-group m-t-10"
                                                    >
                                                        <input
                                                            type="email"
                                                            id="request-email"
                                                            v-model="approverEmail"
                                                            name="example-input2-group2"
                                                            class="form-control"
                                                            placeholder="Email"
                                                        />

                                                        <span
                                                            class="input-group-btn"
                                                        >
                                                            <button
                                                                type="button"
                                                                @click="requestAccountAccess()"
                                                                :disabled="approverEmail == ''"
                                                                class="btn waves-effect waves-light btn-info"
                                                            >
                                                                Request Approval
                                                            </button>
                                                        </span>
                                                    </div>
                                                    <span
                                                        v-if="successMessage"
                                                        style="color: green"
                                                    >
                                                        {{ successMessage }}
                                                    </span>
                                                    <span
                                                        v-if="errorMessage"
                                                        class="help-block"
                                                    >
                                                        {{ errorMessage }}
                                                    </span>
                                                </div>
                                                <!-- form-group -->
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-7 col-md-7 col-sm-7 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title m-b-0">
                                        Users who have your account access
                                    </h3>
                                    <p class="text-muted m-b-30">
                                        You have given access to these accounts,
                                        they can send campaigns from your
                                        account.
                                    </p>
                                    <div class="table-responsive">
                                        <table
                                            id="self-approved-accounts-table"
                                            class="table table-striped"
                                        >
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Status</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="(account, index) in selfApprovedAccounts"
                                                >
                                                    <td>{{ index + 1 }}</td>
                                                    <td>
                                                        {{ account.first_name }}
                                                        {{ account.last_name }}
                                                    </td>
                                                    <td>{{ account.email }}</td>
                                                    <td>
                                                        <span
                                                            class="label label-success"
                                                            v-if="account.status == 1"
                                                        >
                                                            Approved
                                                        </span>
                                                        <span
                                                            class="label label-warning"
                                                            v-else
                                                        >
                                                            Pending
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button
                                                            type="button"
                                                            class="btn btn-danger btn-circle"
                                                            title="Delete"
                                                            @click="deleteAuthorizedRecord('self-approved-accounts', account, index)"
                                                        >
                                                            <i
                                                                class="fa fa-times"
                                                            ></i>
                                                        </button>
                                                    </td>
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

        <!-- ===== Main-Wrapper-End ===== -->
        <!-- ===== Required JS Files===== -->
        <?php require_once "sender/partials/assets-v2.php" ?>

        <script src="<?= $plugins ?>/components/datatables/jquery.dataTables.min.js"></script>
        <script>
            const { createApp } = Vue

            createApp({
                data() {
                    return {
                        approverEmail: '',
                        successMessage: '',
                        errorMessage: '',
                        requestedAccounts: [],
                        selfApprovedAccounts: [],
                        notification: {
                            color: '',
                            type: '',
                            message: '',
                        },
                    }
                },
                mounted() {
                    this.getRequestedAccounts()
                },
                methods: {
                    notify(type, message) {
                        switch (type) {
                            case 'success':
                                this.notification.color = 'alert-info'
                                this.notification.type = 'Successful!'
                                break
                            case 'error':
                                this.notification.color = 'alert-danger'
                                this.notification.type = 'Error!'
                                break
                            default:
                                this.notification.color = 'alert-info'
                                this.notification.type = ''
                        }
                        this.notification.message = message

                        $('.notification-panel').fadeToggle(350)
                        setTimeout(() => {
                            $('.notification-panel').fadeToggle(350)
                        }, 5000)
                    },
                    /**
                     * Method to request account access
                     */
                    requestAccountAccess() {
                        var data = new FormData()
                        data.append('approver-email', this.approverEmail)
                        data.append('type', 'new-request')
                        this.resetMessages()
                        axios
                            .post(
                                '/sender/actions/mass-broadcast/requestAccountAccess.php',
                                data
                            )
                            .then(({ data }) => {
                                this.successMessage = data.message
                                this.requestedAccounts = [data.data].concat(
                                    this.requestedAccounts
                                )
                                this.approverEmail = ''
                            })
                            .catch(({ response }) => {
                                this.errorMessage = response.data.message
                            })
                    },
                    /**
                     * Method to resend account access request
                     */
                    resendAccountAccessRequest(email) {
                        var data = new FormData()
                        data.append('approver-email', email)
                        data.append('type', 'resend-request')
                        axios
                            .post(
                                '/sender/actions/mass-broadcast/requestAccountAccess.php',
                                data
                            )
                            .then(({ data }) => {
                                if (data.success) {
                                    this.notify(
                                        'success',
                                        `Account access email has been resent to ${email}.`
                                    )
                                }
                            })
                            .catch(({ response }) => {
                                if (!response.data.success) {
                                    this.notify('error', response.data.message)
                                }
                                else {
                                    console.log(response.data)
                                }
                            })
                    },
                    /**
                     * Method to get list of already requested accounts with their status
                     */
                    getRequestedAccounts() {
                        axios
                            .get(
                                '/sender/actions/mass-broadcast/requestedAccounts.php?requested_accounts=1&self_approved_accounts=1'
                            )
                            .then(({ data }) => {
                                this.requestedAccounts =
                                    data.data.requested_accounts
                                this.selfApprovedAccounts =
                                    data.data.self_approved_accounts
                                setTimeout(() => {
                                    $('#requested-accounts-table').DataTable()
                                    $(
                                        '#self-approved-accounts-table'
                                    ).DataTable()
                                }, 100)
                            })
                    },
                    /**
                     * Method to send request for deleting account acess
                     * @param {string} type requested-accounts | self-approved-accounts
                     * @returns {object} user User data
                     */
                    deleteAuthorizedRecord(type, user, index) {
                        axios
                            .get(
                                `/sender/actions/mass-broadcast/accountAccessActions.php?authorization_id=${user.authorization_id}&type=${type}`
                            )
                            .then(({ data }) => {
                                if (data.success) {
                                    if (type == 'requested-accounts') {
                                        this.requestedAccounts.splice(index, 1)
                                        setTimeout(() => {
                                            $(
                                                '#requested-accounts-table'
                                            ).DataTable()
                                        }, 100)
                                    }
                                    else if (
                                        type == 'self-approved-accounts'
                                    ) {
                                        this.selfApprovedAccounts.splice(
                                            index,
                                            1
                                        )
                                        setTimeout(() => {
                                            $(
                                                '#self-approved-accounts-table'
                                            ).DataTable()
                                        }, 100)
                                    }
                                }
                            })
                            .catch(({ response }) => {
                                alert(response.data.message)
                            })
                    },
                    /**
                     * Method to reset successMessage and errorMessage to ''
                     */
                    resetMessages() {
                        this.successMessage = ''
                        this.errorMessage = ''
                    },
                },
            }).mount('#app')
        </script>
    </body>
</html>
