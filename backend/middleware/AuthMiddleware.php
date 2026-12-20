<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/../services/AuthService.php';

/**
 * Authentication: requires "Authorization: Bearer <JWT>" on protected routes.
 * Verifies the token signature and expiry, loads the user from the database and
 * stores it with Flight::set('user', ...) for the next middleware and the route.
 */
class AuthMiddlewarehash
{
    public function before(array $params): void
    {
        $header = trim((string) (Flight::request()->getHeader('Authorization')
            ?: ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''))); // some Apache hosts use this name
        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            Flight::response()->header('WWW-Authenticate', 'Bearer');
            throw new HttpException(401, 'Please log in to continue.');
        }

        $user = (new AuthService(Database::getConnection()))->userFromToken($matches[1]);
        Flight::set('user', $user);
    }

    /** The authenticated user for the current request. */
    public static function user(): array
    {
        $user = Flight::get('user');
        if (!is_array($user)) {
            throw new HttpException(401, 'Please log in to continue.');
        }
        return $user;
    }
}
