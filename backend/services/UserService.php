<?php

require_once __DIR__ . '/EntityService.php';
require_once __DIR__ . '/../dao/UserDao.php';


/** adding new users  */
class UserService extends EntityService
{
    public const ROLES = ['admin', 'user'];

    public function __construct(PDO $pdo)
    {
        parent::__construct(
            new UserDao($pdo),
            ['name', 'email', 'password', 'role'],
            ['name', 'email', 'password']
        );
    }

    public function create(array $data): array
    {
        $data['role'] = $data['role'] ?? 'user';
        return parent::create($data);
    }

    protected function validateField(string $field, $value)
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must be a string.');
        }

        //** HASH password */
        if ($field === 'password') {
            if (strlen($value) < 8 || strlen($value) > 72) {
                throw new InvalidArgumentException('Password must be between 8 and 72 characters.');
            }
            return password_hash($value, PASSWORD_BCRYPT);
        }

        $value = trim($value);
        if ($field === 'name' && ($value === '' || mb_strlen($value) > 120)) {
            throw new InvalidArgumentException('Name must be between 1 and 120 characters.');
        }
        if ($field === 'email') {
            if (strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('A valid email address of at most 190 characters is required.');
            }
            return strtolower($value);
        }
        if ($field === 'role' && !in_array($value, self::ROLES, true)) {
            throw new InvalidArgumentException('Role must be admin or user.');
        }

        return $value;
    }

    /** The API field "password" is stored as a bcrypt hash in "password_hash". */
    protected function toColumns(array $data): array
    {
        if (array_key_exists('password', $data)) {
            $data['password_hash'] = $data['password'];
            unset($data['password']);
        }
        return $data;
    }
}
