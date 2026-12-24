<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class PostgresCareerRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.user_id, c.club_id, c.name, c.current_round, c.created_at, c.updated_at,
                    cl.name AS club_name, cl.budget AS club_budget
             FROM careers c
             INNER JOIN clubs cl ON cl.id = c.club_id
             WHERE c.user_id = :user_id
             ORDER BY c.updated_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndUser(int $careerId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.user_id, c.club_id, c.name, c.current_round, c.created_at, c.updated_at,
                    cl.name AS club_name, cl.budget AS club_budget
             FROM careers c
             INNER JOIN clubs cl ON cl.id = c.club_id
             WHERE c.id = :id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $careerId,
            'user_id' => $userId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    public function countByUserId(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM careers WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<int, array{round: int, home_club_id: int, away_club_id: int}> $fixtures
     */
    public function createCareerWithSchedule(int $userId, int $clubId, string $name, array $fixtures): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO careers (user_id, club_id, name, current_round)
                 VALUES (:user_id, :club_id, :name, 1)
                 RETURNING id'
            );
            $stmt->execute([
                'user_id' => $userId,
                'club_id' => $clubId,
                'name' => $name,
            ]);
            $careerId = (int) $stmt->fetchColumn();

            $matchStmt = $this->pdo->prepare(
                'INSERT INTO matches (career_id, home_club_id, away_club_id, round, home_sets, away_sets, is_played)
                 VALUES (:career_id, :home_club_id, :away_club_id, :round, 0, 0, FALSE)'
            );

            foreach ($fixtures as $fixture) {
                $matchStmt->execute([
                    'career_id' => $careerId,
                    'home_club_id' => $fixture['home_club_id'],
                    'away_club_id' => $fixture['away_club_id'],
                    'round' => $fixture['round'],
                ]);
            }

            $this->pdo->commit();
            return $careerId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function deleteByIdAndUser(int $careerId, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM careers WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $careerId,
            'user_id' => $userId,
        ]);
    }
}
