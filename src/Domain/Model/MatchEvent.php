<?php

declare(strict_types=1);

namespace App\Domain\Model;

class MatchEvent
{
    public function __construct(
        private readonly int $setNumber,
        private readonly int $homePoints,
        private readonly int $awayPoints,
        private readonly string $description
    ) {}

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'set' => $this->setNumber,
            'home_points' => $this->homePoints,
            'away_points' => $this->awayPoints,
            'description' => $this->description,
        ];
    }
}
