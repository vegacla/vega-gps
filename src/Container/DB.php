<?php

namespace App\Container;

use App\Once;
use Mix\Database\Database;
use Dotenv\Dotenv; // Importar Dotenv

class DB
{

    /**
     * @var Database
     */
    private static $instance;

    /**
     * @var Once
     */
    private static $once;

    /**
     * @return void
     */
    public static function init(): void
    {
        // Cargar variables de entorno desde .env
        $dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
        $dotenv->load();

        self::$once = new Once();
    }

    /**
     * @return Database
     */
    public static function instance(): Database
    {
        if (!isset(self::$instance)) {
            static::$once->do(function () {
                $dsn = $_ENV['DATABASE_DSN'];
                $username = $_ENV['DATABASE_USERNAME'];
                $password = $_ENV['DATABASE_PASSWORD'];
                $db = new Database($dsn, $username, $password, [
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    // \PDO::ATTR_EMULATE_PREPARES => false
                ]);
                //$_ENV['APP_DEBUG'] and $db->setLogger(new DBLogger());
                self::$instance = $db;
            });
        }
        return self::$instance;
    }

    /**
     * @return void
     */
    public static function enableCoroutine(): void
    {
        $maxOpen = 30;        // Maximum number of open connections
        $maxIdle = 10;        // Maximum number of idle connections
        $maxLifetime = 3600;  // Maximum lifetime of a connection
        $waitTimeout = 0.0;   // Time to wait for a connection from the pool, 0 means wait indefinitely
        self::instance()->startPool($maxOpen, $maxIdle, $maxLifetime, $waitTimeout);
        \Swoole\Runtime::enableCoroutine(); // Must be placed at the end to prevent triggering coroutine scheduling causing exceptions
    }

}

DB::init();
