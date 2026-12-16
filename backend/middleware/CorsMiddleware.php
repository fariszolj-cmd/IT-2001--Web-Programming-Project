<?php

require_once __DIR__ . '/../config/Database.php';

/**
 * CORS: lets the frontend (served from another origin, e.g. port 5500) call the API
 * with the Authorization header. Only origins listed in cors_allowed_origins are allowed.
 * Answers browser preflight (OPTIONS) requests directly.
 */
class CorsMiddleware
{
    public static function handle(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowed = Database::getConfig()['cors_allowed_origins'] ?? [];

        if ($origin !== '' && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, Content-Type');
            header('Access-Control-Max-Age: 600');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
