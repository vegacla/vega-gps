#!/usr/bin/env php
<?php
ini_set('display_errors', 'on');
ini_set('display_startup_errors', 'on');
ini_set('error_reporting', E_ALL ^ E_NOTICE);
ini_set('memory_limit', '1G');

require __DIR__ . '/../vendor/autoload.php';

use App\Error;
//use App\Container\Logger;
use App\Vega;
use Dotenv\Dotenv;

Dotenv::createUnsafeImmutable(__DIR__ . '/../', '.env')->load();
define("APP_DEBUG", env('APP_DEBUG'));

Error::register();
//Logger::instance()->useLoggingLoopDetection(false); // 协程专用

/**
 * 多进程默认开启了协程
 * 关闭协程只需关闭 `enable_coroutine` 配置并注释数据库的 `::enableCoroutine()` 即可退化为多进程同步模式
 */

$vega = Vega::new();
$host = '0.0.0.0';
$port = 8080;
$http = new Swoole\Http\Server($host, $port);

$http->on('Request', function ($request, $response) use ($vega) {
    $uri = $request->server['request_uri'] ?? '/';
    $publicDir = realpath(__DIR__ . '/../public');
    $frontendDir = realpath($publicDir . '/frontend');

    // Si es API, maneja normalmente
    if (str_starts_with($uri, '/api')) {
        $vega->handler()($request, $response);
        return;
    }

    // Normaliza la ruta para evitar problemas de rutas relativas
    $safeUri = preg_replace('#/+#', '/', $uri);
    $safeUri = strtok($safeUri, '?'); // quita query string

    // Si es un archivo estático existente en public/frontend
    $frontendFile = $frontendDir . $safeUri;
    if (is_file($frontendFile) && str_starts_with(realpath($frontendFile), $frontendDir)) {
        $response->sendfile($frontendFile);
        return;
    }
    // Si es un archivo estático existente en public
    $file = $publicDir . $safeUri;
    if (is_file($file) && str_starts_with(realpath($file), $publicDir)) {
        $response->sendfile($file);
        return;
    }

    // Si no, sirve el index.html de Vue
    $indexFile = $frontendDir . '/index.html';
    if (is_file($indexFile)) {
        $response->header('Content-Type', 'text/html');
        $response->sendfile($indexFile);
        return;
    }
    // Si no existe el index, 404
    $response->status(404);
    $response->end('Not Found');
});

$http->on('WorkerStart', function ($server, $workerId) {
    // swoole 协程不支持 set_exception_handler 需要手动捕获异常
    try {
        App\Container\DB::enableCoroutine();
        App\Container\RDS::enableCoroutine();
    } catch (\Throwable $ex) {
        Error::handle($ex);
    }
});
$http->set([
    'enable_coroutine' => true,
    'worker_num' => 4,
]);

echo <<<EOL
                              ____
 ______ ___ _____ ___   _____  / /_ _____
  / __ `__ \/ /\ \/ /__ / __ \/ __ \/ __ \
 / / / / / / / /\ \/ _ / /_/ / / / / /_/ /
/_/ /_/ /_/_/ /_/\_\  / .___/_/ /_/ .___/
                     /_/         /_/


EOL;
printf("System    Name:       %s\n", strtolower(PHP_OS));
printf("PHP       Version:    %s\n", PHP_VERSION);
printf("Swoole    Version:    %s\n", swoole_version());
printf("Listen    Addr:       http://%s:%d\n", $host, $port);
//Logger::instance()->info('Start swoole server');

$http->start();
