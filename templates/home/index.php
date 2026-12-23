<?php
use App\I18n\Translator;

/** @var array<int, array<string, mixed>> $clubs */
$leader = $clubs[0] ?? null;
$totalBudget = array_sum(array_map(static fn(array $c): int => (int) $c['budget'], $clubs));
?>
<section class="dashboard-stats" aria-label="Podsumowanie ligi">
    <article class="stat-card">
        <span class="stat-label">Liczba klubów</span>
        <strong class="stat-value"><?= count($clubs) ?></strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Lider PlusLigi</span>
        <strong class="stat-value stat-accent">
            <?= $leader !== null ? htmlspecialchars((string) $leader['name'], ENT_QUOTES, 'UTF-8') : '—' ?>
        </strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Łączny budżet ligi</span>
        <strong class="stat-value stat-green">
            <?= number_format($totalBudget, 0, ',', ' ') ?> PLN
        </strong>
    </article>
    <article class="stat-card stat-card-action">
        <span class="stat-label">Symulacja</span>
        <a href="/matches" class="btn-primary btn-sm">Przejdź do meczów →</a>
    </article>
</section>

<section class="card">
    <div class="card-header">
        <h1><?= htmlspecialchars(Translator::trans('home.title'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="subtitle"><?= htmlspecialchars(Translator::trans('home.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Klub</th>
                    <th scope="col">Budżet</th>
                    <th scope="col">Sety (W:P)</th>
                    <th scope="col">Punkty</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clubs)): ?>
                    <tr>
                        <td colspan="5">Brak drużyn w bazie danych.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clubs as $index => $club): ?>
                        <tr>
                            <td>
                                <span class="rank-pill <?= $index === 0 ? 'rank-first' : '' ?>">
                                    <?= $index + 1 ?>
                                </span>
                            </td>
                            <td>
                                <a href="/clubs/<?= (int) $club['id'] ?>" class="club-link">
                                    <?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td><?= number_format((int) $club['budget'], 0, ',', ' ') ?> PLN</td>
                            <td><?= (int) $club['sets_won'] ?> : <?= (int) $club['sets_lost'] ?></td>
                            <td><span class="badge-points"><?= (int) $club['points'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
