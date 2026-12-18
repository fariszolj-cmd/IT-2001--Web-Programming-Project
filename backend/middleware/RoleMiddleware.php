<?php

require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/AuthMiddleware.php';

/**
 * Authorization: reusable role check. Put it after AuthMiddleware, e.g.
 *   [new AuthMiddleware(), new RoleMiddleware('admin')]
 *   [new AuthMiddleware(), new RoleMiddleware('admin', 'user')]
 */
class RoleMiddleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    public function before(array $params): void
    {
        $user = AuthMiddleware::user();
        if (!in_array($user['role'], $this->roles, true)) {
            throw new HttpException(403, 'You do not have permission to do this.');
        }
    }
}
