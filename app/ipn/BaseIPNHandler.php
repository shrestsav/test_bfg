<?php

namespace app\ipn;

use app\config\Database;

require_once '../includes/Database.php';
require_once '../includes/helpers.php';
require_once '../integrations/Sendgrid.php';

/**
 * Class BaseIPNHandler for common functions of child ipn handler classes
 * @package app\ipn
 * @author Davit Okhikyan <davit@kvsocial.com>
 */
class BaseIPNHandler
{
    /**
     * @var Database
     */
    protected $pdo;
    /**
     * @var array
     */
    protected $config;

    public function __construct($pdo = null)
    {
        $this->config = config();

        if (is_null($pdo)){
            $this->pdo = new Database();
            $this->pdo->getConnection();
        }
        else{
            $this->pdo = $pdo;
        }
    }


    /**
     * Generate password to apply on user's SIB account
     *
     * @param int $length
     * @param bool $add_dashes
     * @param string $available_sets
     * @return bool|string
     */
    public function generateStrongPassword($length = 10, $add_dashes = false, $available_sets = 'luds'){
        $sets = array();
        if(strpos($available_sets, 'l') !== false)
            $sets[] = 'abcdefghjkmnpqrstuvwxyz';
        if(strpos($available_sets, 'u') !== false)
            $sets[] = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        if(strpos($available_sets, 'd') !== false)
            $sets[] = '23456789';
        if(strpos($available_sets, 's') !== false)
            $sets[] = '!@#$%&*?';

        $all = '';
        $password = '';
        foreach($sets as $set)
        {
        $password .= $set[array_rand(str_split($set))];
        $all .= $set;
        }

        $all = str_split($all);
        for($i = 0; $i < $length - count($sets); $i++)
            $password .= $all[array_rand($all)];

        $password = str_shuffle($password);

        if(!$add_dashes)
            return $password;

        $dash_len = floor(sqrt($length));
        $dash_str = '';
        while(strlen($password) > $dash_len)
        {
            $dash_str .= substr($password, 0, $dash_len) . '-';
            $password = substr($password, $dash_len);
        }
        $dash_str .= $password;
        return $dash_str;
    }

    /**
     * Method to check if transaction is already processed
     * to make sure we are not received double IPN's. It creates a hash of the whole IPN data and check if this hash
     * already exists in db
     *
     * @param array $ipnData
     * @return boolean true if transaction exists, false if not.
     */
    public function checkIfTransactionExists($ipnData){
        $hash = sha1(json_encode($ipnData));

        $sql = "SELECT id FROM transactions WHERE trans_hash = :hash";
        $params = array(":hash" => $hash);
        $checkIfTransactionExists = $this->pdo->query($sql, $params, 1);

        if(is_array($checkIfTransactionExists) && is_numeric($checkIfTransactionExists['id']) ){
            //means already processed so send response this one is already done.
            return true;
        }
        return false;
    }

    /**
     * Method to generate registration link for Mailvio
     *
     * @param array $transactiondata
     * @return string registration link
     */
    public function generateEncryptedRegistrationLink($transactiondata){
        $prepareDataToEncrypt = json_encode([
            'email'      => $transactiondata['email'],
            'first_name' => $transactiondata['first_name'],
            'last_name'  => $transactiondata['last_name'],
            'datetime'   => date("Y-m-d H:i:s"),
            'txn_id'     => $transactiondata['txn_id']
        ]);

        $encryptedData = crypt_data($prepareDataToEncrypt);
        return "https://app.".$this->config['app_domain'] . "/registration?data={$encryptedData}";
    }


    /**
     * Send Welcome email to newly created user
     *
     * @param $email
     * @param $firstName
     * @param $password
     * @return bool
     */
    function newCustomerWelcomeEmail($email, $firstName, $password){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/registration_welcome_new.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/registration_welcome_new_plain');

        $contentData = [
            ':first_name' => $firstName,
            ':buyer_email' => $email,
            ':password' => $password,
            ':mailvio_control_center' => "https://app.".config('app_domain')."/login",
            ':support_base_url' => config('support_base_url')
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Welcome new Mailvian!", $email, $contentHtml, $contentPlain);

        return $r;
    }


    /**
     * Send Welcome email to newly created user which has unlimited product subscription
     *
     * @param $email
     * @param $firstName
     * @param $password
     * @return bool
     */
    public function newUnlimitedCustomerWelcomeEmail($email, $firstName, $password){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/registration_welcome_new_unlimited.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/registration_welcome_new_unlimited_plain');

        $contentData = [
            ':first_name' => $firstName,
            ':buyer_email' => $email,
            ':password' => $password,
            ':mailvio_control_center' => "https://app.".config('app_domain')."/login"
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Welcome new Mailvian!", $email, $contentHtml, $contentPlain);

        return $r;
    }

    /**
     * Send Welcome email to newly created user which has unlimited contacts product subscription
     *
     * @param $email
     * @param $firstName
     * @param $password
     * @return bool
     */
    public function newUnlimitedContactsCustomerWelcomeEmail($email, $firstName, $password){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/registration_welcome_new_unlimited_contacts.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/registration_welcome_new_unlimited_contacts_plain');

        $contentData = [
            ':first_name' => $firstName,
            ':buyer_email' => $email,
            ':password' => $password,
            ':mailvio_control_center' => "https://app.".config('app_domain')."/login",
            ':pwresetlink' => "https://app.".config('app_domain')."/forgot-password"
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Welcome new Mailvian!", $email, $contentHtml, $contentPlain);

        return $r;
    }

    /**
     * Send purchase email to Mailvio 25K contacts product to customer
     *
     * @param $email
     * @param $firstName
     * @return bool
     */
    public function mailvio25kcontactsCustomerPurchaseEmail($email, $firstName){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/mailvio_25k_contact_upsell.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/mailvio_25k_contact_upsell_plain');

        $contentData = [
            ':first_name' => $firstName,
            ':mailvio_control_center' => "https://app.".config('app_domain')."/login",
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("25K extra contacts in your pocket!", $email, $contentHtml, $contentPlain);

        return $r;
    }

    /**
     * Send purchase email to Mailvio 25K contacts product to customer
     *
     * @param $email
     * @param $firstName
     * @param $smsCredits
     * @return bool
     */
    public function mailvioSmsCreditsPackCustomerPurchaseEmail($email, $firstName, $smsCredits){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/mailvio_sms_credit_pack.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/mailvio_sms_credit_pack_plain');

        $contentData = [
            ':first_name' => $firstName,
            ':sms_credits' => $smsCredits,
            ':mailvio_control_center' => "https://app.".config('app_domain')."/login",
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("You added Mailvio SMS credits to your account!", $email, $contentHtml, $contentPlain);

        return $r;
    }

    /**
     * Send product purchase confirmation email to customer
     *
     * @param array $transactionData
     * @param string $productname
     * @param string $registration_link
     * @return array SIB api response
     */
    public function newCustomerPurchaseEmail($transactionData, $productname, $registration_link){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/purchase_confirmation.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/purchase_confirmation_plain');

        $contentData = [
            ':register_link' => $registration_link,
            ':login_link' => "https://".config('app_domain')."/login",
            ':first_name' => $transactionData['first_name'],
            ':product_name' => $productname,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Mailvio purchase confirmation", $transactionData['email'], $contentHtml, $contentPlain);
        $sendgrid->send("Mailvio purchase ".$transactionData['email'], 'support@kyvio.com', $contentHtml, $contentPlain);

        return $r;
    }

    /**
     * Send product purchase confirmation email to existing customer
     *
     * @param array $transactionData all trans data
     * @param string $productname
     * @return array SIB api response
     */
    public function existingCustomerPurchaseEmail($transactionData, $productname){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/existing_cust_purchase_confirmation.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/existing_cust_purchase_confirmation_plain');

        $contentData = [
            ':login_link' => "https://".config('app_domain')."/login",
            ':first_name' => $transactionData['first_name'],
            ':product_name' => $productname,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Mailvio purchase confirmation", $transactionData['email'], $contentHtml, $contentPlain);

        return $r;
    }


    /**
     * Send refund confirmation email to customer
     *
     * @param string $productname
     * @param array $transaction
     * @return array SIB api response
     */
    public function sendRefundConfirmationMail($productname, $transaction){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/refund_confirmation.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/refund_confirmation_plain');

        $contentData = [
            ':first_name' => $transaction['first_name'],
            ':product_name' => $productname,
            ':amount' => $transaction['amount'],
            ':currency' => $transaction['currency'],
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Mailvio refund processed", $transaction['email'], $contentHtml, $contentPlain);

        return $r;
    }

    /**
     * Send recurring payment email to customer
     *
     * @param array $customer
     * @param int $credits
     */
    public function sendRecurringPaymentMail($customer, $credits){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/recurring_payment.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/recurring_payment_plain');

        $contentData = [
            ':first_name' => $customer['first_name'],
            ':nr_of_credits' => $credits,
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);
        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("Mailvio account renewal", $customer['email'], $contentHtml, $contentPlain);

    }

    /**
     * Send cancel subscription confirmation email to customer
     * this email is sent if the user does NOT have any active subscriptions left
     *
     * @param array $transactiondata array with all data
     */
    public function sendCancelSubscriptionConfirmationMail($transactiondata){
        $contentHtml = file_get_contents(__DIR__ . '/../mail/cancel_subscription_confirmation.html');
        $contentPlain = file_get_contents(__DIR__ . '/../mail/cancel_subscription_confirmation_plain');

        $contentData = [
            ':first_name' => $transactiondata['first_name']
        ];

        $contentHtml = put_values_into_string($contentData, $contentHtml);
        $contentPlain = put_values_into_string($contentData, $contentPlain);

        $sendgrid = new \app\integrations\Sendgrid();
        $r = $sendgrid->send("important - Leaving Mailvio?? ", $transactiondata['email'], $contentHtml, $contentPlain);

        return $r;
    }
}