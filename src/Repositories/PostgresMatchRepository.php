<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\Model\MatchResult;
use PDO;
use Throwable;

class PostgresMatchRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function findAllWithClubNames(): array
    {
        $stmt = $this->pdo->query(
            'SELECT m.id, m.round, m.home_club_id, m.away_club_id, m.home_sets, m.away_sets, m.is_played, m.played_at,
                    hc.name AS home_club_name, ac.name AS away_club_name
             FROM matches m
             JOIN clubs hc ON hc.id = m.home_club_id
             JOIN clubs ac ON ac.id = m.away_club_id
             ORDER BY m.round ASC, m.id ASC'
        );

        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findByIdWithClubNames(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.id, m.round, m.home_club_id, m.away_club_id, m.home_sets, m.away_sets, m.is_played, m.played_at,
                    hc.name AS home_club_name, ac.name AS away_club_name
             FROM matches m
             JOIN clubs hc ON hc.id = m.home_club_id
             JOIN clubs ac ON ac.id = m.away_club_id
             WHERE m.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<int, array<string, mixed>> */
    public function findEventsByMatchId(int $matchId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT set_number AS set, home_points, away_points, description
             FROM match_events
             WHERE match_id = :match_id
             ORDER BY id ASC'
        );
        $stmt->execute(['match_id' => $matchId]);

        return $stmt->fetchAll();
    }

    public function saveMatchSimulationResult(int $matchId, int $homeClubId, int $awayClubId, MatchResult $result): void
    {
        $this->pdo->beginTransaction();

        try {
            $updateMatch = $this->pdo->prepare(
                'UPDATE matches
                 SET home_sets = :home_sets, away_sets = :away_sets, is_played = TRUE, played_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $updateMatch->execute([
                'home_sets' => $result->getHomeSets(),
                'away_sets' => $result->getAwaySets(),
                'id' => $matchId,
            ]);

            $insertEvent = $this->pdo->prepare(
                'INSERT INTO match_events (match_id, set_number, home_points, away_points, description)
                 VALUES (:match_id, :set_number, :home_points, :away_points, :description)'
            );

            foreach ($result->getEvents() as $event) {
                $data = $event->toArray();
                $insertEvent->execute([
                    'match_id' => $matchId,
                    'set_number' => $data['set'],
                    'home_points' => $data['home_points'],
                    'away_points' => $data['away_points'],
                    'description' => $data['description'],
                ]);
            }

            $updateClub = $this->pdo->prepare(
                'UPDATE clubs
                 SET points = points + :points, sets_won = sets_won + :won, sets_lost = sets_lost + :lost
                 WHERE id = :id'
            );

            $updateClub->execute([
                'points' => $result->getHomeLeaguePoints(),
                'won' => $result->getHomeSets(),
                'lost' => $result->getAwaySets(),
                'id' => $homeClubId,
            ]);

            $updateClub->execute([
                'points' => $result->getAwayLeaguePoints(),
                'won' => $result->getAwaySets(),
                'lost' => $result->getHomeSets(),
                'id' => $awayClubId,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
