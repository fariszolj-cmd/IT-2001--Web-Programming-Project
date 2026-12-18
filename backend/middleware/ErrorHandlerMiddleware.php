<?php

require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/../core/Logger.php';
require_once __DIR__ . '/../services/ExternalApiException.php';

/**
 * Error handling: every exception thrown by middleware, routes, services or DAOs
 * ends here (registered with Flight::map('error')). It picks the HTTP status,
 * writes the error log and sends a JSON error. Internal details (SQL, file paths)
 * go only to error.log, never to the client.
 */
class ErrorHandlerMiddleware
{
    public static function handle(Throwable $e): void
    {
        [$status, $message, $extra] = self::classify($e);

        $request = Flight::request();
        $user = Flight::get('user');
        $context = [
            'status' => $status,
            'user_id' => is_array($user) ? (int) $user['user_id'] : null,
        ];

        if ($status >= 500) {
            Logger::error(sprintf('%s %s %s: %s', $request->method, $request->url, get_class($e), $e->getMessage()),
                $context + ['at' => basename($e->getFile()) . ':' . $e->getLine()]);
        } else {
            Logger::warning(sprintf('%s %s %s', $request->method, $request->url, $message), $context);
        }

        self::respond($status, $message, $extra);
    }

    public static function respond(int $status, string $message, array $extra = []): void
    {
        Flight::response()->clearBody();
        Flight::jsonHalt(['error' => $message] + $extra, $status);
    }

    private static function classify(Throwable $e): array
    {
        if ($e instanceof HttpException) {
            return [$e->getStatus(), $e->getMessage(), []];
        }
        if ($e instanceof InvalidArgumentException) {
            return [400, $e->getMessage(), []];
        }
        if ($e instanceof ExternalApiException) {
            return [$e->getHttpStatus(), $e->getMessage(), ['code' => $e->getErrorCode()]];
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return [409, 'This conflicts with an existing record or relationship (duplicate value, or the record is still in use).', []];
        }
        return [500, 'The server could not complete the request.', []];
    }
}
