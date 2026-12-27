<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class PostgresTransferRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * Pobiera zawodników z innych klubów w ramach danej kariery.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAvailablePlayers(int $careerId, int $myClubId, ?string $position = null): array
    {
        $sql = 'SELECT p.id, p.first_name, p.last_name, p.position,
                       p.attack_stat, p.block_stat, p.serve_stat, p.receive_stat,
                       p.setting_stat, p.defense_stat, p.technique_stars,
                       cpc.club_id, cpc.salary,
                       cl.name AS club_name,
                       COALESCE(ccb.reputation, cl.reputation) AS club_reputation
                FROM career_player_clubs cpc
                INNER JOIN players p ON p.id = cpc.player_id
                INNER JOIN clubs cl ON cl.id = cpc.club_id
                LEFT JOIN career_club_budgets ccb
                  ON ccb.career_id = cpc.career_id AND ccb.club_id = cpc.club_id
                WHERE cpc.career_id = :career_id
                  AND cpc.club_id != :my_club_id';

        $params = [
            'career_id' => $careerId,
            'my_club_id' => $myClubId,
        ];

        if ($position !== null && $position !== '' && $position !== 'ALL') {
            $sql .= ' AND p.position = :position';
            $params['position'] = $position;
        }

        $sql .= ' ORDER BY p.last_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    public function findPlayerInCareer(int $careerId, int $playerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.first_name, p.last_name, p.position,
                    p.attack_stat, p.block_stat, p.serve_stat, p.receive_stat,
                    p.setting_stat, p.defense_stat, p.technique_stars,
                    cpc.club_id, cpc.salary,
                    cl.name AS club_name,
                    COALESCE(ccb.reputation, cl.reputation) AS club_reputation
             FROM career_player_clubs cpc
             INNER JOIN players p ON p.id = cpc.player_id
             INNER JOIN clubs cl ON cl.id = cpc.club_id
             LEFT JOIN career_club_budgets ccb
               ON ccb.career_id = cpc.career_id AND ccb.club_id = cpc.club_id
             WHERE cpc.career_id = :career_id AND cpc.player_id = :player_id
             LIMIT 1'
        );
        $stmt->execute([
            'career_id' => $careerId,
            'player_id' => $playerId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /** @return array{budget: int, reputation: int}|null */
    public function getClubState(int $careerId, int $clubId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT budget, reputation FROM career_club_budgets
             WHERE career_id = :career_id AND club_id = :club_id
             LIMIT 1'
        );
        $stmt->execute([
            'career_id' => $careerId,
            'club_id' => $clubId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return [
            'budget' => (int) $row['budget'],
            'reputation' => (int) $row['reputation'],
        ];
    }

    public function executeTransfer(
        int $careerId,
        int $playerId,
        int $buyerClubId,
        int $sellerClubId,
        int $transferFee,
        int $newSalary
    ): void {
        $this->pdo->beginTransaction();

        try {
            $deduct = $this->pdo->prepare(
                'UPDATE career_club_budgets
                 SET budget = budget - :fee
                 WHERE career_id = :career_id AND club_id = :club_id AND budget >= :fee'
            );
            $deduct->execute([
                'fee' => $transferFee,
                'career_id' => $careerId,
                'club_id' => $buyerClubId,
            ]);

            if ($deduct->rowCount() === 0) {
                throw new \RuntimeException('Niewystarczający budżet klubu.');
            }

            $credit = $this->pdo->prepare(
                'UPDATE career_club_budgets
                 SET budget = budget + :fee
                 WHERE career_id = :career_id AND club_id = :club_id'
            );
            $credit->execute([
                'fee' => $transferFee,
                'career_id' => $careerId,
                'club_id' => $sellerClubId,
            ]);

            $move = $this->pdo->prepare(
                'UPDATE career_player_clubs
                 SET club_id = :buyer_club_id, salary = :new_salary
                 WHERE career_id = :career_id AND player_id = :player_id'
            );
            $move->execute([
                'buyer_club_id' => $buyerClubId,
                'new_salary' => $newSalary,
                'career_id' => $careerId,
                'player_id' => $playerId,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
