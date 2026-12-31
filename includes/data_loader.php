<?php
declare(strict_types=1);

/**
 * Ładuje wszystkich zawodników ze wszystkich plików *.json w folderze /data.
 * Każdy plik to osobna liga (np. tauron_liga.json, tauron_1_liga.json).
 *
 * @return array<int, array<string, mixed>>
 */
function loadAllPlayers(?string $dataDir = null): array
{
    $dir = $dataDir ?? dirname(__DIR__) . '/data';
    if (!is_dir($dir)) {
        return [];
    }

    $files = glob($dir . '/*.json') ?: [];
    sort($files);

    $players = [];
    $seenIds = [];

    foreach ($files as $file) {
        $raw = file_get_contents($file);
        if ($raw === false) {
            continue;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            error_log("Błąd parsowania JSON w pliku: {$file} (" . json_last_error_msg() . ")");
            continue;
        }

        foreach ($decoded as $player) {
            if (!is_array($player) || !isset($player['id'], $player['name'], $player['club'])) {
                continue;
            }

            $id = (int) $player['id'];
            if (isset($seenIds[$id])) {
                error_log("Zduplikowane ID zawodnika: {$id} ({$player['name']}) w {$file}");
                continue;
            }
            $seenIds[$id] = true;

            // Normalizacja typów liczbowych (część pól w JSON jest jako string)
            $player['id'] = $id;
            $player['age'] = (int) ($player['age'] ?? 0);
            $player['overall'] = (int) ($player['overall'] ?? 60);
            $player['marketValue'] = (int) ($player['marketValue'] ?? 50000);
            $player['wage'] = (int) ($player['wage'] ?? 6000);
            $player['contractEnd'] = (int) ($player['contractEnd'] ?? 2027);
            $player['number'] = (int) ($player['number'] ?? 0);
            $player['heightCm'] = (int) ($player['heightCm'] ?? 0);
            $player['weightKg'] = (int) ($player['weightKg'] ?? 0);
            $player['attackReachCm'] = (int) ($player['attackReachCm'] ?? 0);
            $player['seasons'] = (int) ($player['seasons'] ?? 0);
            $player['matches'] = (int) ($player['matches'] ?? 0);
            $player['careerAces'] = (int) ($player['careerAces'] ?? 0);
            $player['careerBlocks'] = (int) ($player['careerBlocks'] ?? 0);

            if (!isset($player['attributes']) || !is_array($player['attributes'])) {
                $player['attributes'] = [
                    'attack' => $player['overall'],
                    'block' => $player['overall'],
                    'serve' => $player['overall'],
                    'reception' => $player['overall'],
                    'setting' => $player['overall'],
                    'defense' => $player['overall'],
                ];
            } else {
                foreach (['attack', 'block', 'serve', 'reception', 'setting', 'defense'] as $stat) {
                    $player['attributes'][$stat] = (int) ($player['attributes'][$stat] ?? $player['overall']);
                }
            }

            $players[] = $player;
        }
    }

    return $players;
}

/**
 * Zwraca zawodników przypisanych do konkretnego klubu, posortowanych po overall (malejąco).
 */
function getPlayersByClub(array $players, string $clubName): array
{
    $filtered = array_filter(
        $players,
        static fn(array $p): bool => ($p['club'] ?? '') === $clubName
    );

    usort($filtered, static fn(array $a, array $b): int => $b['overall'] <=> $a['overall']);
    return array_values($filtered);
}

/**
 * Zwraca listę unikalnych klubów wraz z ligą i średnim overall kadry.
 */
function getClubsSummary(array $players): array
{
    $clubs = [];

    foreach ($players as $p) {
        $clubName = (string) ($p['club'] ?? '');
        if ($clubName === '') {
            continue;
        }

        if (!isset($clubs[$clubName])) {
            $clubs[$clubName] = [
                'name' => $clubName,
                'league' => (string) ($p['league'] ?? 'Inna'),
                'playerCount' => 0,
                'ovrSum' => 0,
                'squadValue' => 0,
                'monthlyWages' => 0,
            ];
        }

        $clubs[$clubName]['playerCount']++;
        $clubs[$clubName]['ovrSum'] += (int) $p['overall'];
        $clubs[$clubName]['squadValue'] += (int) $p['marketValue'];
        $clubs[$clubName]['monthlyWages'] += (int) $p['wage'];
    }

    foreach ($clubs as &$club) {
        $club['avgOverall'] = $club['playerCount'] > 0
            ? round($club['ovrSum'] / $club['playerCount'], 1)
            : 0.0;
        unset($club['ovrSum']);
    }
    unset($club);

    uasort($clubs, static fn(array $a, array $b): int => $b['avgOverall'] <=> $a['avgOverall']);
    return array_values($clubs);
}

/**
 * Zwraca pojedynczego zawodnika po ID lub null.
 */
function findPlayerById(array $players, int $playerId): ?array
{
    foreach ($players as $p) {
        if ((int) ($p['id'] ?? 0) === $playerId) {
            return $p;
        }
    }
    return null;
}

/**
 * Formatowanie kwot w PLN (np. 1 575 000 zł).
 */
function formatMoney(int $amount): string
{
    return number_format($amount, 0, ',', ' ') . ' zł';
}
