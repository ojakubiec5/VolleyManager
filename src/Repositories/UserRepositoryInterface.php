<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\Model\User;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;
    public function create(string $email, string $passwordHash, string $role = 'USER'): User;
    public function updateAvatarPath(int $userId, string $avatarPath): void;
    public function assignClub(int $userId, int $clubId): void;
}