<div class="navbar-header">
    <a class="navbar-toggle font-20 hidden-sm hidden-md hidden-lg" href="javascript:void(0)" data-toggle="collapse" data-target=".navbar-collapse">
        <i class="fa fa-bars"></i>
    </a>
    <div class="top-left-part" style="width: 500px;">
        <a class="logo" href="javascript:void(0);">
            <b>
                <img src="https://<?= $config['app_domain'] ?>/kyvio_push/favicon.ico" alt="home" />
            </b>
            <span id="company-name"></span>
        </a>
    </div>
    <ul class="nav navbar-top-links navbar-left hidden-xs">

    </ul>
    <ul class="nav navbar-top-links navbar-right pull-right">
        <li class="dropdown">
            <a class="dropdown-toggle waves-effect waves-light font-20" data-toggle="dropdown" href="javascript:void(0);">
                <img src="./sender/assets/user.png" alt="user" class="profile-action img-circle" id="company-logo" />
            </a>
            <ul class="dropdown-menu dropdown-tasks">
                <li>
                    <a href="javascript:void(0);" onclick="gotoTranspondPage('company')">
                        <div>
                            <span>
                                <i class="icon-home fa-fw"></i>
                            </span>
                            <strong>Company Profile</strong>
                        </div>
                    </a>
                </li>
                <li class="divider"></li>
                <li>
                    <a href="../actions/dashboardLogout">
                        <div>
                            <span>
                                <i class="icon-logout fa-fw"></i>
                            </span>
                            <strong>Logout</strong>
                        </div>
                    </a>
                </li>
                <li class="divider"></li>
            </ul>
        </li>
    </ul>
</div>