<?php

/**
 * This is a class with implementation of Mailvio Transactional email sending and getting reports
 *
 * Class Mailvio
 * https://www.mailvio.com
 *
 */
class Mailvio
{
    private $apiKey;
    private $baseApiUrl = 'https://api.mailvio.com/v3/';

    /**
     * Mailvio constructor.
     * @param $apiKey
     */
    public function __construct($apiKey)
    {
        $this->apiKey = $apiKey;
    }

    /**
     * Send a transaction email
     * Do NOT use this for promotional emails / broadcasts or auto responder sequences!
     *
     * @param $senderEmail
     * @param $senderName
     * @param $to
     * @param $subject
     * @param $htmlContent
     * @param $textContent
     *
     * @return array
     */
    public function sendTransactionalEmail($senderEmail, $senderName, $to, $subject, $htmlContent, $textContent)
    {
        $attributes['sender'] = [
            'email' => $senderEmail,
            'name' => $senderName
        ];
        $attributes['to'] = $to;
        $attributes['subject'] = $subject;
        $attributes['htmlContent'] = $htmlContent;
        $attributes['textContent'] = $textContent;
        $attributes['replyTo'] = ['email' => $senderEmail];

        $response = $this->request($this->baseApiUrl . "smtp/email", 'POST', $attributes);

        return $response;
    }

    /**
     * Function to get smtp reports per day/period
     *
     * @param null $startDate Mandatory if endDate is used. Starting date of the report (YYYY-MM-DD)
     * @param null $endDate Mandatory if startDate is used. Ending date of the report (YYYY-MM-DD)
     * @param null $days Number of days in the past including today (positive integer). Not compatible with 'startDate' and 'endDate'
     * @param null $tags Tag of the emails
     * @return array
     * @throws Exception
     */
    public function getSmtpReports($startDate = null, $endDate = null, $days = null , $tags = null){

        $attributes = [];

        // if startData is passed , but endData is not passed throw error
        if (!is_null($startDate) && is_null($endDate)){
            throw new Exception("endDate is required if startData is passed");
        }

        // if endData is passed , but startData is not passed throw error
        if (!is_null($endDate) && is_null($startDate)){
            throw new Exception("startData is required if startData is passed");
        }

        // if days is passed set the startData and endDate to null as they are not needed when days is passed
        if (!is_null($days)){
            $startDate = null;
            $endDate = null;
        }

        // genreate the query params for request
        $startDate ? $attributes['startDate'] = $startDate : false;
        $endDate ? $attributes['endDate'] = $endDate : false;
        $days ? $attributes['days'] = $days : false;
        $tags ? $attributes['tags'] = $tags : false;

        $response = $this->request($this->baseApiUrl . "smtp/statistics/reports", 'GET', $attributes);

        return $response;

    }

    /**
     * Function for making requests
     *
     * @param string $url api url
     * @param string $method one of the value ['GET', 'DELETE', 'PUT', 'POST']
     * @param array $params array have parameter
     *
     * @returns array
     **/
    public function request($url, $method, $params = [])
    {
        $curl = curl_init();

        $header = [
            'api-key:'.$this->apiKey
        ];

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $header,
            CURLOPT_POSTFIELDS => $params
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return ['success' => false, 'message' => $err];
        } else {
            return ['success' => true, 'data' => json_decode($response , true)];
        }
    }
}
