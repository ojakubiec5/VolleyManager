<?php

declare(strict_types=1);

namespace App\Domain\Model;

class User
{
    public function __construct(
        private readonly int $id,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly string $role,
        private readonly ?string $avatarPath = null
    ) {}

    public function getId(): int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getRole(): string { return $this->role; }
    public function getAvatarPath(): ?string { return $this->avatarPath; }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }
}