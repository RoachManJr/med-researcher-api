<?php

declare(strict_types=1);

namespace App\Models;

class UserModel extends BaseModel
{
    public const REGISTER_FIELDS = [
        'first_name' => ['type' => 'string', 'max' => 100, 'required' => true],
        'last_name'  => ['type' => 'string', 'max' => 100, 'required' => true],
        'email'      => ['type' => 'email', 'max' => 190, 'required' => true],
        'password'   => ['type' => 'string', 'min_length' => 8, 'max' => 72, 'required' => true],
    ];

    public const LOGIN_FIELDS = [
        'email'    => ['type' => 'email', 'max' => 190, 'required' => true],
        'password' => ['type' => 'string', 'max' => 72, 'required' => true],
    ];

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(string $firstName, string $lastName, string $email, string $password): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (first_name, last_name, email, password_hash)
             VALUES (:first_name, :last_name, :email, :password_hash)'
        );
        $stmt->execute([
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return (int) $this->db->lastInsertId();
    }
}
