<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Domain\Model\MatchEvent;
use App\Domain\Model\MatchResult;
use App\Domain\Model\Player;
use App\Domain\Model\Position;
use InvalidArgumentException;

class MatchEngineService
{
    /**
     * @param Player[] $homeRoster
     * @param Player[] $awayRoster
     */
    public function simulateMatch(
        string $homeTeamName,
        array $homeRoster,
        string $awayTeamName,
        array $awayRoster
    ): MatchResult {
        if (empty($homeRoster) || empty($awayRoster)) {
            throw new InvalidArgumentException('Obie drużyny muszą posiadać zawodników do rozegrania meczu.');
        }

        $homeSets = 0;
        $awaySets = 0;
        $setNumber = 1;
        $events = [];

        while ($homeSets < 3 && $awaySets < 3) {
            $targetPoints = ($setNumber === 5) ? 15 : 25;
            $homePoints = 0;
            $awayPoints = 0;

            while (!$this->isSetFinished($homePoints, $awayPoints, $targetPoints)) {
                $homeWinsRally = $this->simulateSingleRally($homeRoster, $awayRoster);

                if ($homeWinsRally) {
                    $homePoints++;
                    $scorer = $this->pickRandomScorer($homeRoster);
                    $desc = sprintf(
                        '[%s] %s kończy akcję mocnym atakiem! (%d:%d)',
                        $homeTeamName,
                        $scorer->getLastName(),
                        $homePoints,
                        $awayPoints
                    );
                } else {
                    $awayPoints++;
                    $scorer = $this->pickRandomScorer($awayRoster);
                    $desc = sprintf(
                        '[%s] %s punktuje blokiem lub z kontry! (%d:%d)',
                        $awayTeamName,
                        $scorer->getLastName(),
                        $homePoints,
                        $awayPoints
                    );
                }

                $events[] = new MatchEvent($setNumber, $homePoints, $awayPoints, $desc);
            }

            if ($homePoints > $awayPoints) {
                $homeSets++;
            } else {
                $awaySets++;
            }

            $setNumber++;
        }

        return new MatchResult($homeSets, $awaySets, $events);
    }

    /**
     * Wybiera zdobywcę punktu z wykluczeniem pozycji Libero (zgodnie z przepisami FIVB).
     * @param Player[] $roster
     */
    private function pickRandomScorer(array $roster): Player
    {
        $eligible = array_values(array_filter(
            $roster,
            static fn(Player $player): bool => $player->getPosition() !== Position::LIBERO
        ));

        $pool = !empty($eligible) ? $eligible : $roster;

        return $pool[array_rand($pool)];
    }

    private function isSetFinished(int $homePoints, int $awayPoints, int $target): bool
    {
        $maxPoints = max($homePoints, $awayPoints);
        $diff = abs($homePoints - $awayPoints);

        return $maxPoints >= $target && $diff >= 2;
    }

    /**
     * @param Player[] $homeRoster
     * @param Player[] $awayRoster
     */
    private function simulateSingleRally(array $homeRoster, array $awayRoster): bool
    {
        $homePower = $this->calculateTeamPower($homeRoster) + random_int(-15, 15);
        $awayPower = $this->calculateTeamPower($awayRoster) + random_int(-15, 15);

        return $homePower >= $awayPower;
    }

    /** @param Player[] $roster */
    private function calculateTeamPower(array $roster): float
    {
        $sum = 0;
        foreach ($roster as $player) {
            $sum += $player->getOverallRating();
        }
        return $sum / count($roster);
    }
}
