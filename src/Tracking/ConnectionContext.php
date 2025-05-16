<?php
namespace App\Tracking;

class ConnectionContext
{
    public string $protocol;
    public mixed $handler;
    public bool $imeiValidated = false;
    public bool $assetAssociated = false;
    public bool $gpsDataInserted = false;
    public $digitalMatterStates = [
        "HELLO_SENT" => false,
        "CANNED1_SENT" => false,
        "CANNED2_SENT" => false,
        "COMMIT_SENT" => false
    ];
    public $teltonikaStates = ["WAITING_IMEI" => true, "WAITING_JSON" => false];
    public bool $done = false;
}
