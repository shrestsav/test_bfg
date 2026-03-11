<!-- ===== jQuery ===== -->
<script src="<?= $plugins ?>/components/jquery/dist/jquery.min.js"></script>
<!-- ===== Bootstrap JavaScript ===== -->
<script src="<?= $bootstrap ?>/dist/js/bootstrap.min.js"></script>

<script>
    /**
     * Transpond Header required to make API calls
     */
    const headers = {
        'x-access-token': getCookie('MT'),
        'Content-Type': 'application/json',
    }

    $(document).ready(function () {
        /**
         * Turn off animation
         */
        $('.preloader').fadeOut()

        /**
         * Set Menu Active
         */
        let urlPath = window.location.pathname
        switch (urlPath) {
            case '/dashboard-v2':
                $('#page-dashboard').addClass('active')
                break
            case '/request-account-approval':
                $('#pages-mass-broadcast').addClass('active')
                $('#page-request-account-approval').addClass('active')
                break
            case '/create-and-send-campaigns':
                $('#pages-mass-broadcast').addClass('active')
                $('#page-create-and-send-campaign').addClass('active')
                break
            default:
                break
        }

        /**
         * Get Company Details from Transpond
         */
        $.ajax({
            headers: headers,
            url: 'https://apiv2.mailvio.com/accountMaster',
            type: 'GET',
            data: {},
            success: function (response) {
                $('#company-logo').attr(
                    'src',
                    'https://cdn1.ourmailsender.com/' +
                        response.AccountMaster.companyLogo
                )
                $('#company-name').html(response.AccountMaster.accountName)
            },
            error: function () {},
        })
    })

    /**
     * Function to goto transpond url for selected page
     */
    function gotoTranspondPage(page) {
        window.open('https://new.mailvio.com?redirect=/cp/' + page + '&usertoken=' + getCookie('MT'), '_blank');
        return;
    }

    /**
     * Function to redirect to mailvio dashboard
     */
    function gotoMailvioDashboard() {
        window.location = '<?= $config['mailvio_dashboard_domain'] ?>/dashboard-v2';
        return;
    }

    /**
     * Function to get cookie
     */
    function getCookie(name) {
        // Split cookie string and get all individual name=value pairs in an array
        var cookieArr = document.cookie.split(";");

        // Loop through the array elements
        for (var i = 0; i < cookieArr.length; i++) {
            var cookiePair = cookieArr[i].split("=");

            /* Removing whitespace at the beginning of the cookie name
            and compare it with the given string */
            if (name == cookiePair[0].trim()) {
                // Decode the cookie value and return
                return decodeURIComponent(cookiePair[1]);
            }
        }

        // Return null if not found
        return null;
    }
</script>
