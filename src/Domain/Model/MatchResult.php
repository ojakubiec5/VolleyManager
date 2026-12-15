<?php

declare(strict_types=1);

namespace App\Domain\Model;

class MatchResult
{
    /** @param MatchEvent[] $events */
    public function __construct(
        private readonly int $homeSets,
        private readonly int $awaySets,
        private readonly array $events
    ) {}

    public function getHomeSets(): int { return $this->homeSets; }
    public function getAwaySets(): int { return $this->awaySets; }

    /** @return MatchEvent[] */
    public function getEvents(): array { return $this->events; }

    public function getHomeLeaguePoints(): int
    {
        if ($this->homeSets === 3 && $this->awaySets <= 1) return 3;
        if ($this->homeSets === 3 && $this->awaySets === 2) return 2;
        if ($this->homeSets === 2 && $this->awaySets === 3) return 1;
        return 0;
    }

    public function getAwayLeaguePoints(): int
    {
        if ($this->awaySets === 3 && $this->homeSets <= 1) return 3;
        if ($this->awaySets === 3 && $this->homeSets === 2) return 2;
        if ($this->awaySets === 2 && $this->homeSets === 3) return 1;
        return 0;
    }
}
