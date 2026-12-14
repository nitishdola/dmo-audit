<?php

namespace App\Services;

use Twilio\Rest\Client;

class TwilioWhatsAppService
{
    protected $client;
    protected $from;
    protected $templateSid;

    public function __construct()
    {
        $this->client = new Client(
            config('services.twilio.sid'),
            config('services.twilio.token')
        );

        $this->from = config('services.twilio.whatsapp_from');
        $this->templateSid = config('services.twilio.template_sid');
    }

    public function sendOtp(string $mobile, string $otp)
    {
        return $this->client->messages->create(
            "whatsapp:+91{$mobile}",
            [
                "from" => $this->from,
                "contentSid" => $this->templateSid,
                "contentVariables" => json_encode([
                    "1" => $otp
                ])
            ]
        );
    }
}