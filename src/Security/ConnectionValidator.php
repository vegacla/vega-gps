<?php
namespace App\Security;

use IP2Location\Database;

class ConnectionValidator
{
    protected static $reader;

    public static function init(): void
    {
        self::$reader = new Database(__DIR__ . '/../Storage/IP2LOCATION-LITE-DB1.BIN', Database::FILE_IO);
    }

    public static function validate(string $ip): bool
    {
        // aceptar conexiones desde localhost
        if($ip === '127.0.0.1' || $ip === '::1') {
            logger('SECURITY')->warning("Conexión aceptada desde localhost: $ip");
            return true;
        }
        // ❌ Rechazar IPs privadas/reservadas
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            logger('SECURITY')->warning("Conexión rechazada: IP privada/reservada: $ip");
            return false;
        }
        try {
            $result = self::$reader->lookup($ip, Database::COUNTRY_CODE);
            if ($result !== 'CL') {
                logger('SECURITY')->warning("Conexión rechazada: IP $ip desde $result");
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            logger('SECURITY')->error("GeoIP falló para IP $ip", ['exception' => $e]);
            return false; // más seguro rechazar
        }
    }
}
