<div id="page-loader" class="fade"><span class="spinner-icon"></span></div>
<span class="fa fa-spin fa-spinner fa-3x hidden spinner-span"></span>
<nav class="header page__header " style="background:#ffffff;" >
    <a class="topnav__control header__organization" style="background:#ffffff;" rel="home" href="https://mailvio.com/">
        <img style="width:auto; max-height:30px;" alt="Mailvio" src="https://mailvio.com/public/upload/public/upload/2218342/images/icon/3427272231557707844.png" />							</a>
    <div class="topnav_secondary">
        <div class="collapsible hidden" id="loading-bar-spinner"><i class="fa fa-circle-o-notch fa-spin fa-lg"></i></div>
        <div class="collapsible" id="navbar-account" style="max-width: 30ch; min-width: 0;">
            <button type="button" class="topnav__control collapsible__trigger" aria-expanded="false" >
                <span class="topnav__label"><?= $user['first_name'] ?> <?= $user['last_name'] ?></span>
            </button>
            <nav class="topnav_nested menu collapsible__content collapsible__content_touchy">
                <span class="menu__control">
                     <a class="menu__control">
                        <?php require_once __DIR__ . "/../assets/svg/email.svg" ?>
                        <?= $user['email'] ?>
                    </a>
                </span>
                <hr class="menu__divider">
                <a class="menu__control" href="../actions/dashboardLogout">
                    <?php require_once __DIR__ . "/../assets/svg/logout.svg" ?>
                    Logout
                </a>
            </nav>
        </div>
    </div>
    <div class="topnav_primary">
        <a class="topnav__control sso-link" data-base-href="https://mailvio.com/" data-target-value="https://mailvio.com/camp/lists/email">Campaigns</a>
        <a class="topnav__control sso-link" data-base-href="https://mailvio.com/" data-target-value="https://automation.mailvio.com">Automation</a>
        <a class="topnav__control sso-link" data-base-href="https://mailvio.com/" data-target-value="https://smtp.mailvio.com">Transactional</a>
        <a class="topnav__control sso-link" data-base-href="https://mailvio.com/" data-target-value="https://mailvio.com/users/list">Contacts</a>
    </div>
</nav>
