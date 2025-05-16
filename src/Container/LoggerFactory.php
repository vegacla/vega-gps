<?php
namespace App\Container;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

class LoggerFactory
{
    private static array $instances = [];

    public static function get(string $channel): Logger
    {
        if (!isset(self::$instances[$channel])) {
            $logger = new Logger($channel);

            $formatter = new LineFormatter("[%datetime%] %channel%.%level_name%: %message% %context%\n", 'Y-m-d H:i:s.u', true, true);

            // Archivo rotativo por canal
            $logPath = sprintf(__DIR__ . '/../../runtime/logs/%s.log', strtolower($channel));
            $fileHandler = new RotatingFileHandler($logPath, 7);
            $fileHandler->setFormatter($formatter);
            $logger->pushHandler($fileHandler);

            // Salida a consola
            $stdoutHandler = new StreamHandler('php://stdout', $_ENV['APP_DEBUG'] ? Logger::DEBUG : Logger::INFO);
            $stdoutHandler->setFormatter($formatter);
            $logger->pushHandler($stdoutHandler);

            self::$instances[$channel] = $logger;
        }

        return self::$instances[$channel];
    }
}
