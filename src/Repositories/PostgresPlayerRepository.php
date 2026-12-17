<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\Model\Player;
use App\Domain\Model\Position;
use PDO;

class PostgresPlayerRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /** @return Player[] */
    public function findByClubId(int $clubId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, club_id, first_name, last_name, position, attack_stat, block_stat, serve_stat, receive_stat, salary
             FROM players
             WHERE club_id = :club_id
             ORDER BY position ASC, last_name ASC'
        );
        $stmt->execute(['club_id' => $clubId]);
        $rows = $stmt->fetchAll();

        return array_map(
            static fn(array $row): Player => new Player(
                id: (int) $row['id'],
                clubId: (int) $row['club_id'],
                firstName: (string) $row['first_name'],
                lastName: (string) $row['last_name'],
                position: Position::from((string) $row['position']),
                attackStat: (int) $row['attack_stat'],
                blockStat: (int) $row['block_stat'],
                serveStat: (int) $row['serve_stat'],
                receiveStat: (int) $row['receive_stat'],
                salary: (int) $row['salary']
            ),
            $rows
        );
    }
}
