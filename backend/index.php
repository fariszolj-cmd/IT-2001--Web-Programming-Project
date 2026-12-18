<?php

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestedFile = __DIR__ . (string) $requestPath;
    if ($requestPath !== '/' && (is_file($requestedFile) || is_dir($requestedFile))) {
        return false;
    }
}

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/middleware/CorsMiddleware.php';
require_once __DIR__ . '/middleware/RequestLoggerMiddleware.php';

date_default_timezone_set(Database::getConfig()['timezone'] ?? 'Europe/Sarajevo');
header('Content-Type: application/json; charset=utf-8');

// Global middleware that runs for every request, before routing.
Flight::before('start', static function (): void {
    CorsMiddleware::handle();            // CORS headers + answer preflight requests
    RequestLoggerMiddleware::start();    // info.log line when the response is finished
});

require __DIR__ . '/routes/api.php';

Flight::start();
