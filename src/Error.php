<?php

namespace App;

use function logger;

/**
 * Class Error
 * @package App
 */
class Error
{
    /**
     * @var Error
     */
    private static $instance;

    public static function register(): void
    {
        if (!isset(self::$instance)) {
            self::$instance = new Error();
            set_error_handler([self::$instance, 'error']);
            set_exception_handler([self::$instance, 'exception']); // Swoole 协程 no soporta set_exception_handler
            register_shutdown_function([self::$instance, 'shutdown']);
        }
    }

    public function error($errno, $errstr, $errfile = '', $errline = 0): void
    {
        if (error_reporting() & $errno) {
            $this->exception(new \Error(sprintf('%s in %s on line %d', $errstr, $errfile, $errline), $errno));
        }
    }

    public function shutdown(): void
    {
        $isFatal = fn($errno) => in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_CORE_WARNING, E_COMPILE_ERROR, E_COMPILE_WARNING]);
        if (!is_null($error = error_get_last()) && $isFatal($error['type'])) {
            $this->exception(new \Error(sprintf('%s in %s on line %d', $error['message'], $error['file'], $error['line']), $error['type']));
        }
    }

    public function exception(\Throwable $ex): void
    {
        $message = sprintf('%s in %s on line %d', $ex->getMessage(), $ex->getFile(), $ex->getLine());
        $log = logger('ERROR');

        switch ($ex->getCode()) {
            case E_NOTICE:
            case E_USER_NOTICE:
                $log->notice($message);
                break;
            case E_WARNING:
            case E_CORE_WARNING:
            case E_COMPILE_WARNING:
            case E_USER_WARNING:
                $log->warning($message);
                break;
            default:
                $log->error($message);
        }
    }

    public static function handle(\Throwable $ex): void
    {
        self::$instance->exception($ex);
    }
}
