<?php

declare(strict_types=1);

namespace App\Domain\Service;

class ScheduleGeneratorService
{
    /**
     * Generuje terminarz systemem każdy z każdym (mecz i rewanż).
     *
     * @param int[] $clubIds
     * @return array<int, array{round: int, home_club_id: int, away_club_id: int}>
     */
    public function generateDoubleRoundRobin(array $clubIds): array
    {
        $clubs = array_values($clubIds);
        if (count($clubs) < 2) {
            return [];
        }

        if (count($clubs) % 2 !== 0) {
            $clubs[] = 0; // Pauza (bye) dla nieparzystej liczby drużyn
        }

        $totalTeams = count($clubs);
        $roundsPerLeg = $totalTeams - 1;
        $matchesPerRound = (int) ($totalTeams / 2);
        $schedule = [];

        // Runda pierwsza
        for ($round = 0; $round < $roundsPerLeg; $round++) {
            for ($match = 0; $match < $matchesPerRound; $match++) {
                $home = $clubs[$match];
                $away = $clubs[$totalTeams - 1 - $match];

                if ($home === 0 || $away === 0) {
                    continue;
                }

                $schedule[] = [
                    'round' => $round + 1,
                    'home_club_id' => $home,
                    'away_club_id' => $away,
                ];
            }

            // Rotacja drużyn (pierwsza zostaje na miejscu)
            $fixed = $clubs[0];
            $rotating = array_slice($clubs, 1);
            $last = array_pop($rotating);
            array_unshift($rotating, $last);
            $clubs = array_merge([$fixed], $rotating);
        }

        // Runda rewanżowa (zamiana gospodarza z gościem)
        $firstLegMatches = $schedule;
        foreach ($firstLegMatches as $fixture) {
            $schedule[] = [
                'round' => $fixture['round'] + $roundsPerLeg,
                'home_club_id' => $fixture['away_club_id'],
                'away_club_id' => $fixture['home_club_id'],
            ];
        }

        return $schedule;
    }
}
