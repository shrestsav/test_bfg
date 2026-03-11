<meta http-equiv="content-type" content="text/html; charset=UTF-8" />
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="robots" content="noindex">
<title>Mailvio Control Center</title>

<link rel="preload" href="https://fonts.googleapis.com/css?family=Open+Sans:400,600,700" as="font" />
<link rel="stylesheet" href="https://mailvio.com/public/theme/version4/assets/styles/flag-icon.css" />
<link rel="stylesheet" href="sender/assets/css/main.css">
<link rel="stylesheet" href="sender/assets/css/sidebar.css">
<link rel="stylesheet" href="sender/assets/css/page.css">
<link rel="stylesheet" href="sender/assets/css/header.css">
<link rel="stylesheet" href="sender/assets/css/icon.css">
<!-- For Patter library table/campaign list type component -->
<link rel="stylesheet" href="sender/assets/css/menu.css">
<link rel="stylesheet" href="https://mailvio.com/public/theme/version4/assets/styles/style.css?v=1574751225" />
<link rel="stylesheet" href="https://mailvio.com/public/theme/version4/cal/css/smoothness_with_button/jquery-ui-1.8.9.custom.css?v=1574751225" media="all" />
<style>
    .topnav_primary .topnav__control, .topnav_secondary button.topnav__control{
        color:#0A1128 !important;
    }
    .topnav_primary .topnav__control:hover, .topnav_secondary button.topnav__control:hover{
        color:#0A1128 !important;
        background:#E2EDED !important;
    }
    .topnav_primary .topnav__control .topnav__control_active{
        background:#E2EDED !important;
        color:#0A1128 !important;
    }
    .topnav_primary .topnav__control, .topnav_secondary button.topnav__control{
        background:#ffffff !important;
    }
    .verify-domain{
        width: 70%;
        height: 100%;
    }
    .help-domain{
        width: 70%;
        height: 100%;
    }
    td{
        word-break: break-all;
        white-space: normal;
    }
</style>

<script src="sender/assets/js/collapseable.js"></script>
<script type="text/javascript" src="https://mailvio.com/public/theme/version4/assets/js/dependencies/jquery-plugins-merged.js?v=1574751224"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script>
    $(document).ready(function () {
        /**
         * On nav items click get the sso for logged account and open the href with given sso token
         */
        $(document).on('click', '.sso-link' , function (e) {
            var link = $(this);

            e.preventDefault();

            $.ajax({
                url: "/sender/actions/getUserSsoToken",
                type: "POST",
                data: {},
                success: function (response) {
                    try {
                        var responseData = JSON.parse(response);
                        if (responseData.token === null){
                            window.open(link.data('base-href'));
                        }
                        window.open(link.data('base-href') + "login/sso?token=" + responseData.token + "&" + "target=" +link.data('target-value') );
                    } catch (e) {
                        window.open(link.data('base-href'));
                    }
                },
                error: function () {
                    window.open(link.attr('base-href'));
                }
            })
        })

        /**
         *  Function to copy to clipboard
         */
        $(".clipboard-data").on("click", function () {
            var successContainer = $("#success-container");
            var text = $(this).text();
            var $temp = $("<input>");

            $("body").append($temp);
            $temp.val(text.replace(/(<([^>]+)>)/ig,"")).select();
            document.execCommand("copy");
            $temp.remove();

            successContainer.removeClass("hidden").html("DNS value was copied to clipboard");
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            setTimeout(function () {
                successContainer.addClass("hidden").html("");
            }, 1500)
        });
    })

</script>
