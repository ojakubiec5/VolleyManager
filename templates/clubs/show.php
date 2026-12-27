<?php
/** @var array<string, mixed> $club */
/** @var array<int, mixed> $players */
?>
<section class="card">
    <div class="card-header club-header">
        <div>
            <h1><?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="subtitle">
                Budżet: <strong><?= number_format((int) $club['budget'], 0, ',', ' ') ?> PLN</strong>
                | Sety: <strong><?= (int) ($club['sets_won'] ?? 0) ?> : <?= (int) ($club['sets_lost'] ?? 0) ?></strong>
                | Punkty: <span class="badge-points"><?= (int) ($club['points'] ?? 0) ?></span>
            </p>
        </div>
        <a href="/standings" class="btn-secondary btn-sm">← Powrót do tabeli</a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Zawodnik</th>
                    <th scope="col">Pozycja</th>
                    <th scope="col">Atak</th>
                    <th scope="col">Blok</th>
                    <th scope="col">Zagrywka</th>
                    <th scope="col">Przyjęcie</th>
                    <th scope="col">OVR</th>
                    <th scope="col">Pensja</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($players)): ?>
                    <tr>
                        <td colspan="8">Brak zawodników w kadrze tego klubu.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($players as $player): ?>
                        <?php
                        if (is_array($player)) {
                            $fullName = trim((string) ($player['first_name'] ?? '') . ' ' . (string) ($player['last_name'] ?? ''));
                            $position = (string) ($player['position'] ?? '');
                            $attack = (int) ($player['attack_stat'] ?? 0);
                            $block = (int) ($player['block_stat'] ?? 0);
                            $serve = (int) ($player['serve_stat'] ?? 0);
                            $receive = (int) ($player['receive_stat'] ?? 0);
                            $ovr = (int) round(($attack + $block + $serve + $receive) / 4);
                            $salary = (int) ($player['salary'] ?? 0);
                        } else {
                            $fullName = $player->getFullName();
                            $position = $player->getPosition();
                            $attack = $player->getAttackStat();
                            $block = $player->getBlockStat();
                            $serve = $player->getServeStat();
                            $receive = $player->getReceiveStat();
                            $ovr = $player->getOverall();
                            $salary = $player->getSalary();
                        }
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><span class="badge-pos"><?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= $attack ?></td>
                            <td><?= $block ?></td>
                            <td><?= $serve ?></td>
                            <td><?= $receive ?></td>
                            <td><span class="badge-points"><?= $ovr ?></span></td>
                            <td><?= number_format($salary, 0, ',', ' ') ?> PLN</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
