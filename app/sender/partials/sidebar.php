<?php
    /**
     * Get the active tab based on the request uri
     */
    $currentPageUri = strtolower($_SERVER['REQUEST_URI']);

    $sidebarDashboardLinkActiveClass = "";
    $sidebarSendersLinkActiveClass = "";
    $sidebarVerificationLinkActiveClass = "";
    $sidebarApiLinkActiveClass = "";

    if (strpos($currentPageUri, 'dashboard') !== false){
        $sidebarDashboardLinkActiveClass = "sidenav__control_active";
    } else if (strpos($currentPageUri, 'senders') !== false){
        $sidebarSendersLinkActiveClass = "sidenav__control_active";
    } else if (strpos($currentPageUri, 'verification') !== false){
        $sidebarVerificationLinkActiveClass = "sidenav__control_active";
    } else if (strpos($currentPageUri, 'api-details') !== false){
        $sidebarApiLinkActiveClass = "sidenav__control_active";
    } else {
        $sidebarDashboardLinkActiveClass = "sidenav__control_active";
    }
?>
<aside class="sidebar page__sidebar collapsible__content"  id="sidebar">
    <nav class="sidebar__section">
        <a href="/dashboard" class="sidenav__control <?= $sidebarDashboardLinkActiveClass ?>">
            <?php require __DIR__ . "/../assets/svg/dashboard.svg" ?>
            Dashboard
        </a>
        <a href="/senders" class="sidenav__control <?= $sidebarSendersLinkActiveClass ?>">
            <?php require __DIR__ . "/../assets/svg/user.svg" ?>
            Sender Manager
        </a>
        <a href="/verification" class="sidenav__control <?= $sidebarVerificationLinkActiveClass ?>">
            <?php require __DIR__ . "/../assets/svg/setting.svg" ?>
            Sender Verification
        </a>
        <a href="/api-details" class="sidenav__control <?= $sidebarApiLinkActiveClass ?>">
            <i class="fa fa-plug" aria-hidden="true"></i>
            API Details
        </a>
        <a href="https://support.kyvio.com/portal/kb/kyvio/mailvio" target="_blank" class="sidenav__control">
            <?php require __DIR__ . "/../assets/svg/logout.svg" ?>
            Mailvio Support
        </a>
    </nav>
</aside>
