<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class PostgresMessageRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function findByCareerId(int $careerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, career_id, type, title, body, payload_json, is_read, created_at
             FROM career_messages
             WHERE career_id = :career_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['career_id' => $careerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndCareer(int $messageId, int $careerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, career_id, type, title, body, payload_json, is_read, created_at
             FROM career_messages
             WHERE id = :id AND career_id = :career_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $messageId,
            'career_id' => $careerId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    public function countUnreadByCareerId(int $careerId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM career_messages WHERE career_id = :career_id AND is_read = FALSE'
        );
        $stmt->execute(['career_id' => $careerId]);

        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed>|null $payload */
    public function create(int $careerId, string $type, string $title, string $body, ?array $payload = null): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO career_messages (career_id, type, title, body, payload_json, is_read)
             VALUES (:career_id, :type, :title, :body, :payload_json, FALSE)
             RETURNING id'
        );
        $stmt->execute([
            'career_id' => $careerId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'payload_json' => $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function markAsRead(int $messageId, int $careerId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE career_messages SET is_read = TRUE WHERE id = :id AND career_id = :career_id'
        );
        $stmt->execute([
            'id' => $messageId,
            'career_id' => $careerId,
        ]);
    }

    public function delete(int $messageId, int $careerId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM career_messages WHERE id = :id AND career_id = :career_id'
        );
        $stmt->execute([
            'id' => $messageId,
            'career_id' => $careerId,
        ]);
    }
}
