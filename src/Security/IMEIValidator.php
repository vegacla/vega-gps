<?php
namespace App\Security;

use App\Container\RDS;

class IMEIValidator
{
    public static function isValid(string $imei): bool
    {
        logger('IMEI')->info("Validating IMEI: {$imei}");
        // Validar el IMEI utilizando un conjunto en Redis
        return RDS::instance()->sIsMember('valid_imeis', $imei);
    }
}
