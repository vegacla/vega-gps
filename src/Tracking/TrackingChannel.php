<?php
namespace App\Tracking;

use Swoole\Coroutine\Channel;

class TrackingChannel
{
    public static Channel $channel;

    public static function init(int $capacity = 10000): void
    {
        self::$channel = new Channel($capacity);
    }

    public static function push(array $data): void
    {
        self::$channel->push($data);
    }

    public static function pop(float $timeout = 1.0): array|false
    {
        return self::$channel->pop($timeout);
    }
}
