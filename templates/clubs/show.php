<?php
/** @var array<string, mixed> $club */
/** @var \App\Domain\Model\Player[] $players */
?>
<section class="card">
    <div class="card-header club-header">
        <div>
            <h1><?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="subtitle">
                Budżet: <strong><?= number_format((int) $club['budget'], 0, ',', ' ') ?> PLN</strong> |
                Sety: <strong><?= (int) $club['sets_won'] ?> : <?= (int) $club['sets_lost'] ?></strong> |
                Punkty: <span class="badge-points"><?= (int) $club['points'] ?></span>
            </p>
        </div>
        <a href="/" class="btn-secondary">← Powrót do tabeli</a>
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
                        <tr>
                            <td><strong><?= htmlspecialchars($player->getFullName(), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><span class="badge-pos"><?= htmlspecialchars($player->getPosition()->value, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= $player->getAttackStat() ?></td>
                            <td><?= $player->getBlockStat() ?></td>
                            <td><?= $player->getServeStat() ?></td>
                            <td><?= $player->getReceiveStat() ?></td>
                            <td><span class="badge-ovr"><?= $player->getOverallRating() ?></span></td>
                            <td><?= number_format($player->getSalary(), 0, ',', ' ') ?> PLN</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
