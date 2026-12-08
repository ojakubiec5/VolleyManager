<?php

declare(strict_types=1);

namespace App\Repositories;

interface ClubRepositoryInterface
{
    /** @return array<int, array<string, mixed>> */
    public function findAllOrderByPoints(): array;

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array;
}