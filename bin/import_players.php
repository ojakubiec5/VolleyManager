<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Database\DatabaseConnection;

/**
 * Mapowanie polskich nazw pozycji z tauron_liga.json na kody CHECK w tabeli players.
 */
function mapPosition(string $position): string
{
    $normalized = mb_strtolower(trim($position), 'UTF-8');

    return match (true) {
        str_contains($normalized, 'przyjmuj') || $normalized === 'oh' => 'OH',
        str_contains($normalized, 'środkow') || str_contains($normalized, 'srodkow') || $normalized === 'mb' => 'MB',
        str_contains($normalized, 'atakuj') || $normalized === 'opp' => 'OPP',
        str_contains($normalized, 'rozgrywaj') || $normalized === 's' => 'S',
        str_contains($normalized, 'libero') || $normalized === 'l' => 'L',
        default => 'OH',
    };
}

/**
 * Ogranicza statystykę do zakresu 1..99 (zgodnie z CHECK w PostgreSQL).
 */
function clampStat(mixed $value, int $fallback = 65): int
{
    $intVal = is_numeric($value) ? (int) $value : $fallback;
    return max(1, min(99, $intVal));
}

/**
 * Rozbija pełne imię i nazwisko z JSON na first_name oraz last_name.
 *
 * @return array{0: string, 1: string}
 */
function splitName(string $fullName): array
{
    $trimmed = trim(preg_replace('/\s+/', ' ', $fullName) ?? $fullName);
    $parts = explode(' ', $trimmed, 2);

    $firstName = $parts[0] ?? 'Nieznany';
    $lastName = $parts[1] ?? '-';

    return [$firstName, $lastName];
}

$jsonPath = dirname(__DIR__) . '/data/tauron_liga.json';

if (!is_file($jsonPath)) {
    fwrite(STDERR, "Nie znaleziono pliku: {$jsonPath}\n");
    exit(1);
}

$raw = file_get_contents($jsonPath);
if ($raw === false) {
    fwrite(STDERR, "Nie udało się odczytać pliku: {$jsonPath}\n");
    exit(1);
}

$players = json_decode($raw, true);
if (!is_array($players)) {
    fwrite(STDERR, 'Błąd parsowania JSON: ' . json_last_error_msg() . "\n");
    exit(1);
}

$pdo = DatabaseConnection::getConnection();

// Cache istniejących klubów (nazwa -> id)
$clubCache = [];
$stmtClubs = $pdo->query('SELECT id, name FROM clubs');
foreach ($stmtClubs->fetchAll() as $row) {
    $clubCache[mb_strtolower(trim((string) $row['name']), 'UTF-8')] = (int) $row['id'];
}

$insertClubStmt = $pdo->prepare(
    'INSERT INTO clubs (name, budget, points, sets_won, sets_lost) VALUES (:name, :budget, 0, 0, 0) RETURNING id'
);

$findPlayerStmt = $pdo->prepare(
    'SELECT id FROM players WHERE club_id = :club_id AND first_name = :first_name AND last_name = :last_name LIMIT 1'
);

$insertPlayerStmt = $pdo->prepare(
    'INSERT INTO players (
        club_id, first_name, last_name, position,
        attack_stat, block_stat, serve_stat, receive_stat, salary
    ) VALUES (
        :club_id, :first_name, :last_name, :position,
        :attack_stat, :block_stat, :serve_stat, :receive_stat, :salary
    )'
);

$updatePlayerStmt = $pdo->prepare(
    'UPDATE players SET
        position = :position,
        attack_stat = :attack_stat,
        block_stat = :block_stat,
        serve_stat = :serve_stat,
        receive_stat = :receive_stat,
        salary = :salary
    WHERE id = :id'
);

// Wyliczenie startowego budżetu klubów na podstawie sumy wartości kadr w JSON
$clubValues = [];
foreach ($players as $p) {
    if (!is_array($p) || empty($p['club'])) {
        continue;
    }
    $clubKey = mb_strtolower(trim((string) $p['club']), 'UTF-8');
    $clubValues[$clubKey] = ($clubValues[$clubKey] ?? 0) + (int) ($p['marketValue'] ?? 50000);
}

$createdClubs = 0;
$insertedPlayers = 0;
$updatedPlayers = 0;
$skipped = 0;

$pdo->beginTransaction();

try {
    foreach ($players as $p) {
        if (!is_array($p) || empty($p['name']) || empty($p['club'])) {
            $skipped++;
            continue;
        }

        $clubName = trim((string) $p['club']);
        $clubKey = mb_strtolower($clubName, 'UTF-8');

        if (!isset($clubCache[$clubKey])) {
            $squadValue = $clubValues[$clubKey] ?? 2_000_000;
            $startBudget = max(500_000, (int) (round(($squadValue * 0.20) / 50_000) * 50_000));

            $insertClubStmt->execute([
                'name' => $clubName,
                'budget' => $startBudget,
            ]);
            $clubCache[$clubKey] = (int) $insertClubStmt->fetchColumn();
            $createdClubs++;
        }

        $clubId = $clubCache[$clubKey];
        [$firstName, $lastName] = splitName((string) $p['name']);
        $position = mapPosition((string) ($p['position'] ?? 'OH'));

        $fallbackOvr = clampStat($p['overall'] ?? 65);
        $attrs = is_array($p['attributes'] ?? null) ? $p['attributes'] : [];

        $attackStat = clampStat($attrs['attack'] ?? null, $fallbackOvr);
        $blockStat = clampStat($attrs['block'] ?? null, $fallbackOvr);
        $serveStat = clampStat($attrs['serve'] ?? null, $fallbackOvr);
        $receiveStat = clampStat($attrs['reception'] ?? null, $fallbackOvr);
        $salary = max(1000, (int) ($p['wage'] ?? 15000));

        $findPlayerStmt->execute([
            'club_id' => $clubId,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);
        $existingId = $findPlayerStmt->fetchColumn();

        if ($existingId !== false) {
            $updatePlayerStmt->execute([
                'id' => (int) $existingId,
                'position' => $position,
                'attack_stat' => $attackStat,
                'block_stat' => $blockStat,
                'serve_stat' => $serveStat,
                'receive_stat' => $receiveStat,
                'salary' => $salary,
            ]);
            $updatedPlayers++;
        } else {
            $insertPlayerStmt->execute([
                'club_id' => $clubId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'position' => $position,
                'attack_stat' => $attackStat,
                'block_stat' => $blockStat,
                'serve_stat' => $serveStat,
                'receive_stat' => $receiveStat,
                'salary' => $salary,
            ]);
            $insertedPlayers++;
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Błąd importu (wykonano rollback): ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Import zakończony pomyślnie.\n";
echo "Nowe kluby: {$createdClubs}\n";
echo "Dodani zawodnicy: {$insertedPlayers}\n";
echo "Zaktualizowani zawodnicy: {$updatedPlayers}\n";
echo "Pominięte rekordy: {$skipped}\n";
