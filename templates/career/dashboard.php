<?php
/** @var array<string, mixed> $club */
/** @var array<string, mixed> $career */
/** @var int $playerCount */
/** @var int $totalSalary */
?>
<section class="dashboard-stats" aria-label="Podsumowanie klubu">
    <article class="stat-card">
        <span class="stat-label">Prowadzony klub</span>
        <strong class="stat-value stat-accent">
            <?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?>
        </strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Aktualna kolejka</span>
        <strong class="stat-value">Kolejka <?= (int) $career['current_round'] ?></strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Stan konta</span>
        <strong class="stat-value stat-green">
            <?= number_format((int) $club['budget'], 0, ',', ' ') ?> PLN
        </strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Kadra</span>
        <strong class="stat-value"><?= $playerCount ?> zawodników</strong>
    </article>
</section>

<section class="card">
    <div class="card-header">
        <h1><?= htmlspecialchars((string) $career['name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="subtitle">Pulpit managera — wybierz sekcję z menu po lewej, aby zarządzać drużyną.</p>
    </div>

    <div class="club-select-grid">
        <article class="club-select-card">
            <span class="badge-pos">SKŁAD</span>
            <h2 class="club-select-name">Mój klub</h2>
            <p class="club-select-meta">Przeglądaj zawodników, statystyki oraz pensje w kadrze.</p>
            <a href="/clubs/<?= (int) $club['id'] ?>" class="btn-primary btn-sm" style="margin-top: 0.5rem;">Przejdź do kadry →</a>
        </article>

        <article class="club-select-card">
            <span class="badge-pos">ROZGRYWKI</span>
            <h2 class="club-select-name">Terminarz i symulacja</h2>
            <p class="club-select-meta">Sprawdź najbliższe mecze i uruchom symulację tekstową na żywo.</p>
            <a href="/matches" class="btn-secondary btn-sm" style="margin-top: 0.5rem;">Otwórz terminarz →</a>
        </article>

        <article class="club-select-card">
            <span class="badge-pos">FINANSE</span>
            <h2 class="club-select-name">Budżet płac</h2>
            <p class="club-select-meta">Obecne wydatki na pensje: <strong><?= number_format($totalSalary, 0, ',', ' ') ?> PLN</strong></p>
            <a href="/career/finances" class="btn-secondary btn-sm" style="margin-top: 0.5rem;">Zobacz finanse →</a>
        </article>
    </div>
</section>
