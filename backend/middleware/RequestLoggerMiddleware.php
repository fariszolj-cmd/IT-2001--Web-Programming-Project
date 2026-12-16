<?php

require_once __DIR__ . '/../core/Logger.php';

/**
 * Request logging: writes one line to info.log for every API request after the
 * response is finished, including requests that ended in an error:
 *   [2026-12-16 20:30:01] INFO GET /api/products 200 {"ms":4.1,"user_id":2,"ip":"127.0.0.1"}
 */
class RequestLoggerMiddleware
{
    private static bool $started = false;

    /** Registered on Flight's "start" event in index.php so it runs for every request. */
    public static function start(): void
    {
        if (self::$started) {
            return;
        }
        self::$started = true;
        $startedAt = microtime(true);

        register_shutdown_function(static function () use ($startedAt): void {
            $request = Flight::request();
            $user = Flight::get('user');
            Logger::info(sprintf('%s %s %d', $request->method, $request->url, http_response_code() ?: 200), [
                'ms' => round((microtime(true) - $startedAt) * 1000, 1),
                'user_id' => is_array($user) ? (int) $user['user_id'] : null,
                'ip' => $request->ip,
            ]);
        });
    }
}
