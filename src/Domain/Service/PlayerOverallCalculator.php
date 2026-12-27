<?php

declare(strict_types=1);

namespace App\Domain\Service;

class PlayerOverallCalculator
{
    /**
     * Liczy ważony OVR (1-99) na podstawie pozycji i 6 statystyk.
     *
     * @param array<string, mixed> $row
     */
    public static function calculate(array $row): int
    {
        $position = strtoupper((string) ($row['position'] ?? 'OH'));
        $attack = (int) ($row['attack_stat'] ?? 50);
        $block = (int) ($row['block_stat'] ?? 50);
        $serve = (int) ($row['serve_stat'] ?? 50);
        $receive = (int) ($row['receive_stat'] ?? 50);
        $setting = (int) ($row['setting_stat'] ?? 50);
        $defense = (int) ($row['defense_stat'] ?? 50);

        $ovr = match ($position) {
            'OPP' => ($attack * 0.45) + ($block * 0.20) + ($serve * 0.25) + ($defense * 0.10),
            'OH'  => ($attack * 0.30) + ($block * 0.15) + ($serve * 0.15) + ($receive * 0.25) + ($defense * 0.15),
            'MB'  => ($attack * 0.30) + ($block * 0.45) + ($serve * 0.20) + ($defense * 0.05),
            'S'   => ($attack * 0.05) + ($block * 0.15) + ($serve * 0.15) + ($setting * 0.55) + ($defense * 0.10),
            'L'   => ($receive * 0.50) + ($setting * 0.05) + ($defense * 0.45),
            default => ($attack + $block + $serve + $receive + $setting + $defense) / 6,
        };

        return (int) max(1, min(99, round($ovr)));
    }
}
