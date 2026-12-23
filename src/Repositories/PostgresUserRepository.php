<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\Model\User;
use PDO;

class PostgresUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, email, password_hash, role, avatar_path FROM users WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return new User(
            id: (int) $row['id'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            role: (string) $row['role'],
            avatarPath: $row['avatar_path'] !== null ? (string) $row['avatar_path'] : null
        );
    }

    public function create(string $email, string $passwordHash, string $role = 'USER'): User
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, role) VALUES (:email, :password_hash, :role) RETURNING id'
        );
        $stmt->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
        ]);
        $id = (int) $stmt->fetchColumn();

        return new User($id, $email, $passwordHash, $role);
    }

        public function updateAvatarPath(int $userId, string $avatarPath): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET avatar_path = :avatar_path WHERE id = :id');
        $stmt->execute([
            'avatar_path' => $avatarPath,
            'id' => $userId,
        ]);
    }
    
    public function assignClub(int $userId, int $clubId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET club_id = :club_id WHERE id = :id');
        $stmt->execute([
            'club_id' => $clubId,
            'id' => $userId,
        ]);
    }

}