#!/usr/bin/env php
<?php
ini_set('display_errors', 'on');
ini_set('display_startup_errors', 'on');
ini_set('error_reporting', E_ALL ^ E_NOTICE);

require __DIR__ . '/../vendor/autoload.php';

use App\Error;
use Dotenv\Dotenv;
use Mix\Cli\Cli;

Dotenv::createUnsafeImmutable(__DIR__ . '/../', '.env')->load();
define("APP_DEBUG", env('APP_DEBUG'));

Error::register();

Cli::setName('app')->setVersion('0.0.0-alpha');
$cmds = [
    new Mix\Cli\Command([
        'name' => 'clearcache',
        'short' => 'Clear cache',
        'options' => [
            new Mix\Cli\Option([
                'names' => ['k', 'key'],
                'usage' => 'Key name'
            ]),
        ],
        'run' => function () {
            (new App\Command\ClearCache())->main();
        },
    ]),
    new Mix\Cli\Command([
        'name' => 'track:tcp',
        'short' => 'Start TCP TrackServer',
        'run' => function () {
            \App\Security\ConnectionValidator::init();       // ← Inicializa validador de IP
            (new App\Command\TrackServer())();               // ← Lanza servidor TCP de tracking
        },
    ]),
];
Cli::addCommand(...$cmds)->run();
