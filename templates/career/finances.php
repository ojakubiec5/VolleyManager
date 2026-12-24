<?php
/** @var array<string, mixed> $club */
/** @var int $totalSalary */
/** @var int $playerCount */
$budget = (int) $club['budget'];
$remaining = $budget - $totalSalary;
?>
<section class="dashboard-stats" aria-label="Finanse klubu">
    <article class="stat-card">
        <span class="stat-label">Stan konta klubowego</span>
        <strong class="stat-value stat-green"><?= number_format($budget, 0, ',', ' ') ?> PLN</strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Suma pensji (budżet płac)</span>
        <strong class="stat-value stat-accent"><?= number_format($totalSalary, 0, ',', ' ') ?> PLN</strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Po wypłacie pensji</span>
        <strong class="stat-value <?= $remaining >= 0 ? 'stat-green' : '' ?>">
            <?= number_format($remaining, 0, ',', ' ') ?> PLN
        </strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Liczba kontraktów</span>
        <strong class="stat-value"><?= $playerCount ?></strong>
    </article>
</section>

<section class="card">
    <div class="card-header">
        <h1>Finanse — <?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="subtitle">Zestawienie aktualnego stanu konta klubowego i łącznych kosztów wynagrodzeń.</p>
    </div>
    <p class="subtitle">
        Średnia pensja w zespole:
        <strong><?= $playerCount > 0 ? number_format((int) round($totalSalary / $playerCount), 0, ',', ' ') : '0' ?> PLN</strong>.
    </p>
</section>
