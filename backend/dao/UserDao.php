<?php

require_once __DIR__ . '/BaseDao.php';

class UserDao extends BaseDao
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'users', 'user_id', ['name', 'email', 'password_hash', 'role'], ['password_hash']);
    }

    /** Includes password_hash: only for login checks, never send this row to a client. */
    public function findByEmailWithPassword(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }
}
