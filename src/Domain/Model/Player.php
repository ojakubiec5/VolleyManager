<?php

declare(strict_types=1);

namespace App\Domain\Model;

class Player
{
    public function __construct(
        private readonly int $id,
        private readonly int $clubId,
        private readonly string $firstName,
        private readonly string $lastName,
        private readonly Position $position,
        private readonly int $attackStat,
        private readonly int $blockStat,
        private readonly int $serveStat,
        private readonly int $receiveStat,
        private readonly int $salary
    ) {}

    public function getId(): int { return $this->id; }
    public function getClubId(): int { return $this->clubId; }
    public function getFullName(): string { return $this->firstName . ' ' . $this->lastName; }
    public function getLastName(): string { return $this->lastName; }
    public function getPosition(): Position { return $this->position; }
    public function getAttackStat(): int { return $this->attackStat; }
    public function getBlockStat(): int { return $this->blockStat; }
    public function getServeStat(): int { return $this->serveStat; }
    public function getReceiveStat(): int { return $this->receiveStat; }
    public function getSalary(): int { return $this->salary; }

    public function getOverallRating(): int
    {
        return (int) round(($this->attackStat + $this->blockStat + $this->serveStat + $this->receiveStat) / 4);
    }
}
