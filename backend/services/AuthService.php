<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/../core/Logger.php';
require_once __DIR__ . '/UserService.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService
{
    private const ALGORITHM = 'HS256';

    private PDO $pdo;
    private UserDao $users;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->users = new UserDao($pdo);
    }

    /** Self-registration always creates a regular "user"; only admins can create admins. */
    public function register(array $data): array
    {
        $allowed = array_intersect_key($data, array_flip(['name', 'email', 'password']));
        foreach (['name', 'email', 'password'] as $field) {
            if (!isset($allowed[$field]) || $allowed[$field] === '') {
                throw new InvalidArgumentException('Name, email and password are required.');
            }
        }
        $allowed['role'] = 'user';

        $email = strtolower(trim((string) $allowed['email']));
        if ($this->users->findByEmailWithPassword($email) !== null) {
            throw new HttpException(409, 'An account with this email already exists.');
        }

        $user = (new UserService($this->pdo))->create($allowed);
        Logger::info('User registered', ['user_id' => $user['user_id'], 'email' => $user['email']]);

        return $this->issueToken($user);
    }

    public function login(array $data): array
    {
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        if ($email === '' || $password === '') {
            throw new InvalidArgumentException('Email and password are required.');
        }

        $row = $this->users->findByEmailWithPassword($email);
        if ($row === null || !password_verify($password, $row['password_hash'])) {
            Logger::warning('Failed login', ['email' => $email]);
            throw new HttpException(401, 'Invalid email or password.');
        }

        unset($row['password_hash']);
        Logger::info('User logged in', ['user_id' => $row['user_id'], 'role' => $row['role']]);

        return $this->issueToken($row);
    }

    /** Verifies a JWT and returns the current user row from the database. */
    public function userFromToken(string $token): array
    {
        try {
            $claims = JWT::decode($token, new Key(self::secret(), self::ALGORITHM));
        } catch (Throwable $e) {
            throw new HttpException(401, 'Your session is invalid or has expired. Please log in again.');
        }

        $user = $this->users->findById((int) ($claims->sub ?? 0));
        if ($user === null) {
            throw new HttpException(401, 'This account no longer exists.');
        }
        return $user;
    }

    private function issueToken(array $user): array
    {
        $now = time();
        $ttl = (int) (Database::getConfig()['jwt_ttl_seconds'] ?? 86400);
        $claims = [
            'iss' => 'fariscommerce',
            'sub' => (int) $user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        return [
            'token' => JWT::encode($claims, self::secret(), self::ALGORITHM),
            'expires_in' => $ttl,
            'user' => $user,
        ];
    }

    private static function secret(): string
    {
        $secret = (string) (Database::getConfig()['jwt_secret'] ?? '');
        if (strlen($secret) < 32) {
            throw new RuntimeException('jwt_secret in config.local.php must be at least 32 characters.');
        }
        return $secret;
    }
}
