<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class PostgresClubRepository implements ClubRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function findAllOrderByPoints(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, budget, points, sets_won, sets_lost 
             FROM clubs 
             ORDER BY points DESC, (sets_won - sets_lost) DESC, name ASC'
        );

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, budget, points, sets_won, sets_lost FROM clubs WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $club = $stmt->fetch();

        return $club === false ? null : $club;
    }
}