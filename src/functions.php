<?php
use App\Container\LoggerFactory;

if (!function_exists('env')) {
    /**
     * @param string $key
     * @param null $default
     * @return array|bool|string|null
     */
    function env(string $key, $default = null)
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }

        if (($valueLength = strlen($value)) > 1 && $value[0] === '"' && $value[$valueLength - 1] === '"') {
            return substr($value, 1, -1);
        }

        return $value;
    }
}

/**
 * Helper global para obtener un logger por canal
 *
 * @param string $channel
 * @return \Monolog\Logger
 */
function logger(string $channel): \Monolog\Logger
{
    return LoggerFactory::get($channel);
}

/**
 * Helper global para estimar la carga de la bateria a partir de los milivolts
 *
 * @param string $millivolts
 */
function estimateBatteryPercentage($millivolts) {
    if ($millivolts >= 4200) return 100;
    if ($millivolts >= 4150) return 95;
    if ($millivolts >= 4100) return 90;
    if ($millivolts >= 4050) return 85;
    if ($millivolts >= 4000) return 80;
    if ($millivolts >= 3950) return 75;
    if ($millivolts >= 3900) return 70;
    if ($millivolts >= 3850) return 65;
    if ($millivolts >= 3800) return 60;
    if ($millivolts >= 3750) return 55;
    if ($millivolts >= 3700) return 50;
    if ($millivolts >= 3650) return 40;
    if ($millivolts >= 3600) return 30;
    if ($millivolts >= 3550) return 20;
    if ($millivolts >= 3500) return 15;
    if ($millivolts >= 3450) return 10;
    if ($millivolts >= 3400) return 5;
    if ($millivolts >= 3300) return 3;
    if ($millivolts >= 3200) return 1;
    return 0;
}