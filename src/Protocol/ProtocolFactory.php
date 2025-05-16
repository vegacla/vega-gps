<?php
namespace App\Protocol;
use RuntimeException;
use App\Protocol\DigitalMatterHandler;
use App\Tracking\ConnectionContext;

class ProtocolFactory
{
    public static function fromPayload(string $payload, ConnectionContext $ctx): ProtocolHandler
    {
        // Teltonika: JSON (puede comenzar con `{` y contener "imei")
        if (str_starts_with($payload, '{') && strpos($payload, '"imei"') !== false) {
            return new TeltonikaHandler($ctx);
        }

        // DMT: empieza con 0x02 0x55
        if (strlen($payload) >= 2 && $payload[0] === "\x02" && $payload[1] === "\x55") {
            return new DigitalMatterHandler($ctx);
        }

        // H02: empieza con 0x24 ('$')
        if (strlen($payload) >= 1 && $payload[0] === "\x24") {
            return new H02Handler($ctx);
        }

        throw new RuntimeException('Unknown or unsupported protocol.');
    }
}
