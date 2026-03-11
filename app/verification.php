<?php
require_once "sender/middlewares/dashboardAuthenticated.php";

/**
 * Get user from session
 */
$user = $_SESSION['dashboardAuthenticatedUser'];

?>
<html class="page">
<head>
    <?php require_once "sender/partials/head.php" ?>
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
        <div class="message-alert">
            <div id="error-container" class="alert alert-warning hidden"></div>
            <div id="success-container" class="alert alert-success hidden"></div>
            <div class="flashMessage" id="topError"></div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div id="mk-dboard-camp-list">
                    <div id="mk-dboard-camp-list-sent" class="pane pane-default pane-no-padding">
                        <h2 class="no-margin-top">Sender Verification</h2>
                        <p>
                            We strongly recommend you to setup <strong>sender verification</strong>.<br>
                            This will verify that you are who you say you are in terms of your sender email and the sender domain. Sender<br>
                            verification helps you a GREAT DEAL with deliverability and can be the difference of your emails ending in the main<br>
                            folder (gmail tab) or promos (or even worse spam!)
                        </p>
                        <p>
                            To setup your sender verification you need to create the following DNS entries.DNS entries are setup in your DNS<br>
                            manager where you have registered your domain (your register e.g. Namecheap).
                        </p>
                        <p>
                            These settings must be done for each sender domain!
                        </p>
                        <div id="senders-table-container" class="table-responsive text-center">
                            <table class="table table-hover table-middle no-margin-bottom spacer-top-sm">
                                <thead>
                                <tr>
                                    <th class="td-w-s">DNS type</th>
                                    <th class="td-w-s">DNS key</th>
                                    <th class="td-w-xlg">DNS value</th>
                                </tr>
                                </thead>
                                <tbody id="mk-dboard-camp-sent">
                                <tr>
                                    <td>TXT</td>
                                    <td>mail._domainkey.<span class="yourdomain">{yourdomain.com}</span> or mail._domainkey</td>
                                    <td class="clipboard-data" title="Copy to clipboard">k=rsa;p=MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDeMVIzrCa3T14JsNY0IRv5/2V1/v2itlviLQBwXsa7shBD6TrBkswsFUToPyMRWC9tbR/5ey0nRBH0ZVxp+lsmTxid2Y2z+FApQ6ra2VsXfbJP3HE6wAO0YTVEJt1TmeczhEd2Jiz/fcabIISgXEdSpTYJhb0ct0VJRxcg4c8c7wIDAQAB</td>
                                </tr>
                                <tr>
                                    <td>TXT</td>
                                    <td>@</td>
                                    <td class="clipboard-data" title="Copy to clipboard">v=spf1 include:spf.sendinblue.com mx ~all</td>
                                </tr>
                                <tr>
                                    <td>TXT</td>
                                    <td>@</td>
                                    <td class="clipboard-data" title="Copy to clipboard">Sendinblue-code:d73792224a9ae774859cb4e9e487064d</td>
                                </tr>
                                <tr>
                                    <td>TXT</td>
                                    <td>_dmarc.<span class="yourdomain">{yourdomain.com}</span> or _dmarc</td>
                                    <td class="clipboard-data" title="Copy to clipboard">v=DMARC1; p=none; sp=none; rua=mailto:dmarc@mailinblue.com!10m; ruf=mailto:dmarc@mailinblue.com!10m; rf=afrf; pct=100; ri=86400</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                        <h3>
                            <strong>IMPORTANT</strong>
                        </h3>
                        <p class="instruction">1. Replace <strong>{yourdomain.com}</strong> with the value of your actual domain of your sender domain!</p>
                        <p>2. Not all DNS managers (e.g. Namecheap, GoDaddy etc) have the same standards. Sometimes you just need to fill out _dmarc as the DNS key, and sometimes _dmarc.<strong class="yourdomain">{yourdomain.com}</strong> (*the same for 'mail._domainkey'). It is ok to do both to be sure its correct. It won't do any harm to have both</p>
                        <p>3. Set TTL (Time-to-live) in your DNS manager as LOW as possible for fast processing.<br>
                            You have to wait AT LEAST the time of the TTL settings before you click the "Verify my domain" button below!</p>


                        <div class="row">
                            <div class="col-xl-12 col-sm-12 mb-3">
                                <div class="col-xl-4 col-sm-4 form-group">
                                    <select class="form-control senders-dropdown pre-scrollable">
                                        <option value="">Select sender domain</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <br>
                        <br>
                        <br>
                        <div class="row">
                            <div class="col-xl-6 col-sm-6 mb-3">
                                <div class="form-group">
                                    <button class="btn btn-lg btn-success verify-domain" disabled>
                                        Verify my domain!<br>
                                        I've set all entries now validate
                                    </button>
                                </div>
                            </div>
                            <div class="col-xl-6 col-sm-6 mb-3">
                                <div class="form-group">
                                    <a href="https://support.kyvio.com/portal/newticket" target="_blank" class="btn btn-lg btn-warning help-domain">
                                        I need help!<br>
                                        I am confused and not sure what to do?!
                                    </a>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
    $(document).ready(function () {
        var spinnerElement = $(".spinner-span").clone();
        var dropdownContainer = $(".senders-dropdown");
        var verifyButton = $('.verify-domain');
        var errorContainer = $("#error-container");
        var successContainer = $("#success-container");
        var yourDomainElements = $(".yourdomain");
        var instructionText = $(".instruction").html();

        /**
         *  Make an ajax call to get the senders for the user
         */
        getSenders();

        /**
         * Function to get the user's senders
         */
        function getSenders() {
            $.ajax({
                url: "/sender/actions/getSenders.php",
                type: "POST",
                data: {},
                dataType : "json",
                success: function (response) {
                    if (response.errors){
                        verifyButton.attr("disabled", true);
                        errorContainer.removeClass("hidden").text(response.errors);
                    }
                    else {
                        var selectOptions = "";
                        var domains = [];

                        if(response.senders.length > 0){

                            $.each(response.senders, function (i,v) {
                                var domain = v.domain;

                                if (domains.includes(domain) === false){
                                    domains.push(domain);
                                    if (v.verified){
                                        selectOptions += "<option value='"+domain+"' disabled>" + domain + " (Already verified)</option>";
                                    }
                                    else{
                                        selectOptions += "<option value='"+domain+"'>" + domain + "</option>";
                                    }
                                }
                            });

                            dropdownContainer.append(selectOptions);
                        }
                        else{
                            errorContainer.removeClass("hidden").text("You have not yet setup any sender - please do that first otherwise there is no domain to setup and verify.");
                        }
                    }
                },
                error: function () {
                    verifyButton.attr("disabled", true);
                    errorContainer.removeClass("hidden").text("The system failed to retrieve the account senders. Please contact support at support@kyvio.com");
                }
            })
        }

        /**
         * Replace all {yourdomain.com} texts in page with selected domain
         */
        dropdownContainer.on('change', function () {
            var selectedOption = $(this).find("option:selected");
            var selectedOptionValue = selectedOption.val();
            var instructionElement = $(".instruction");

            if (selectedOptionValue.length > 0){
                verifyButton.attr("disabled", false);
                yourDomainElements.text(selectedOptionValue);
                instructionElement.replaceWith($('<p class="instruction"><del>' + instructionText + '</del></p>'));
            }
            else {
                verifyButton.attr("disabled", true);
                yourDomainElements.text("{yourdomain.com}");
                instructionElement.replaceWith($('<p class="instruction">' + instructionText + '</p>'));
            }
        });

        /**
         * Verify sender domains selected in dropdown
         */
       verifyButton.on('click', function () {
            var verifyButton = $(this);
            var verifyButtonText = $(this).html();
            var selectedSenderDomain = dropdownContainer.find('option:selected').val();

            spinnerElement.removeClass("hidden");
            verifyButton.html(spinnerElement);
            verifyButton.attr("disabled", true);

            successContainer.addClass("hidden");
            errorContainer.addClass("hidden");

            $.ajax({
                url: "/sender/actions/verifyDomain",
                type: "POST",
                data: {
                    'domain' : selectedSenderDomain
                },
                dataType : "json",
                success: function (response) {
                    verifyButton.html(verifyButtonText);
                    verifyButton.attr("disabled", false);

                    if (response.errors){
                        errorContainer.removeClass("hidden").text(response.errors);
                    }
                    else {
                        successContainer.removeClass("hidden").html(response.success);

                        dropdownContainer.find('option:selected').attr("disabled", true);
                        dropdownContainer.find('option:selected').text(selectedSenderDomain + " (Already verified)");
                        dropdownContainer.find('option:selected').attr("selected", false);
                    }
                },
                error: function () {
                    verifyButton.html(verifyButtonText);
                    verifyButton.attr("disabled", false);
                    errorContainer.removeClass("hidden").text("The system failed to retrieve the account senders. Please contact support at support@kyvio.com");
                }
            })
        })
    })
</script>
</body>
</html>
