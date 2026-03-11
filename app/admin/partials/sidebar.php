<?php
    /**
     * Get the active tab based on the request uri
     */
    $currentPageUri = strtolower($_SERVER['REQUEST_URI']);

    $sidebarDashboardLinkActiveClass = "";
    $sidebarUsersLinkActiveClass = "";
    $sidebarUsersStatsLinkActiveClass = "";
    $sidebarStatsLinkActiveClass = "";

    if (strpos($currentPageUri, 'dashboard') !== false){
        $sidebarDashboardLinkActiveClass = "active";
    } else if (strpos($currentPageUri, 'users') !== false){
        $sidebarUsersLinkActiveClass = "active";
    } else if (strpos($currentPageUri, 'ip') !== false){
        $sidebarStatsLinkActiveClass = "active";
    } else if (strpos($currentPageUri, 'stats') !== false){
        $sidebarUsersStatsLinkActiveClass = "active";
    }else {
        $sidebarDashboardLinkActiveClass = "active";
    }
?>
<ul class="sidebar navbar-nav">
    <li class="nav-item <?= $sidebarDashboardLinkActiveClass ?>">
        <a class="nav-link" href="/admin/dashboard">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
    </li>
    <li class="nav-item <?= $sidebarUsersLinkActiveClass ?>">
        <a class="nav-link" href="/admin/users">
            <i class="fas fa-fw fa-folder"></i>
            <span>Users</span></a>
    </li>
    <li class="nav-item <?= $sidebarUsersStatsLinkActiveClass ?>">
        <a class="nav-link" href="/admin/user-stats">
            <i class="fas fa-fw fa-chart-bar"></i>
            <span>User Stats</span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="/admin/actions/adminLogout">
            <i class="fas fa-fw fa-sign-out-alt"></i>
            <span>Logout</span></a>
    </li>
</ul>