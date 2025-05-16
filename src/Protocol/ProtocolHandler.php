<?php
declare(strict_types=1);

namespace App\Protocol;

interface ProtocolHandler
{
    public function handle(string $payload, int $fd): string;
}
