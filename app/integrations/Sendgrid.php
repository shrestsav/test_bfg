<?php

namespace app\integrations;

require_once __DIR__. '/../vendor/autoload.php';
require_once __DIR__. '/../includes/config.php';

/**
 * Class Sendgrid
 * @package app\integrations
 */
class Sendgrid
{
    private $fromEmail;
    private $fromName;
    private $key;

    /**
     * Sendgrid constructor.
     */
    public function __construct()
    {
        $config = getConfigs();

        $this->key = $config['sendgrid'];
        $this->fromEmail = $config['email'];
        $this->fromName = $config['name'];
    }

    /**
     * Send an email
     *
     * @param $subject
     * @param $to
     * @param $contentHtml
     * @param $contentPlain
     */
    public function send($subject, $to, $contentHtml, $contentPlain){
        $email = new \SendGrid\Mail\Mail();
        $email->setFrom($this->fromEmail, $this->fromName);
        $email->setSubject($subject);
        $email->addTo($to);
        $email->addContent("text/plain", $contentPlain);
        $email->addContent("text/html", $contentHtml);

        $sendgrid = new \SendGrid($this->key);

        try {
            $sendgrid->send($email);
            return true;
        }
        catch (\Exception $exception) {
            logError("Error: sendgrid email sending issue to: $to subject: $subject (key: ".$this->key.") ", __FILE__, __LINE__,$exception );
        }
        return false;
    }
}
