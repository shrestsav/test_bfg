<div class="scroll-sidebar">
    <nav class="sidebar-nav">
        <ul id="side-menu">
            <li>
                <a
                    class="waves-effect"
                    href="javascript:void(0);"
                    aria-expanded="false"
                    onclick="gotoMailvioDashboard()"
                    id="page-dashboard"
                >
                    <i class="icon-screen-desktop fa-fw"></i>
                    <span class="hide-menu">Dashboard</span>
                </a>
            </li>
            <li class="one-column">
                <a
                    class="waves-effect"
                    href="javascript:void(0);"
                    aria-expanded="false"
                    id="pages-mass-broadcast"
                >
                    <!-- <i class="icon-docs fa-fw"></i> -->
                    <i class="icon-rocket fa-fw"></i>
                    <span class="hide-menu">Mass Broadcasting</span>
                </a>
                <ul
                    aria-expanded="false"
                    class="collapse"
                >
                    <li>
                        <a
                            id="page-request-account-approval"
                            href="<?= $config['mailvio_dashboard_domain'] ?>/request-account-approval"
                        >
                            Request for Account Approval
                        </a>
                    </li>
                    <li>
                        <a
                            id="page-create-and-send-campaign"
                            href="<?= $config['mailvio_dashboard_domain'] ?>/create-and-send-campaigns"
                        >
                            Create and Send Campaign
                        </a>
                    </li>
                    <li>
                        <a
                            id="page-create-and-send-campaign"
                            href="<?= $config['mailvio_dashboard_domain'] ?>/sent-campaign-stats"
                        >
                            Sent Campaign Stats
                        </a>
                    </li>
                </ul>
            </li>
            <li class="one-column">
                <a
                    class="waves-effect"
                    href="javascript:void(0);"
                    aria-expanded="false"
                    id="pages-mass-broadcast"
                >
                    <i class="icon-user fa-fw"></i>
                    <span class="hide-menu">Contacts</span>
                </a>
                <ul
                    aria-expanded="false"
                    class="collapse"
                >
                    <li>
                        <a
                            href="javascript:void(0);"
                            onclick="gotoTranspondPage('subscribers')"
                        >
                            All Contacts
                        </a>
                    </li>
                    <li>
                        <a
                            href="javascript:void(0);"
                            onclick="gotoTranspondPage('subscribers/groups')"
                        >
                            Groups
                        </a>
                    </li>
                    <li>
                        <a
                            href="javascript:void(0);"
                            onclick="gotoTranspondPage('subscribers/segments')"
                        >
                            Segments
                        </a>
                    </li>
                </ul>
            </li>
            <li class="one-column">
                <a
                    class="waves-effect"
                    href="javascript:void(0);"
                    onclick="gotoTranspondPage('campaigns')"
                    aria-expanded="false"
                >
                    <i class="icon-paper-plane fa-fw"></i>
                    <span class="hide-menu">Campaigns</span>
                </a>
            </li>
        </ul>
    </nav>
</div>
