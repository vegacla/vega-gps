<?php
namespace App\Tracking;

class ConnectionManager
{
    private static array $contexts = [];

    public static function set(int $fd, ConnectionContext $ctx): void
    {
        self::$contexts[$fd] = $ctx;
    }

    public static function get(int $fd): ?ConnectionContext
    {
        return self::$contexts[$fd] ?? null;
    }

    public static function forget(int $fd): void
    {
        unset(self::$contexts[$fd]);
    }
}
