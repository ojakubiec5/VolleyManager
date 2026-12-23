<?php
/** @var array<int, array<string, mixed>> $clubs */
/** @var string $csrfToken */
/** @var string|null $error */
?>
<section class="card">
    <div class="card-header">
        <h1>Rozpocznij karierę menedżera</h1>
        <p class="subtitle">Wybierz klub PlusLigi, który poprowadzisz w tym sezonie.</p>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="club-select-grid">
        <?php foreach ($clubs as $club): ?>
            <article class="club-select-card">
                <div class="club-select-top">
                    <span class="badge-pos">PLUSLIGA</span>
                    <span class="stat-green" style="font-weight: 700; font-size: 0.9rem;">
                        <?= number_format((int) $club['budget'], 0, ',', ' ') ?> PLN
                    </span>
                </div>
                <h2 class="club-select-name">
                    <?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <p class="club-select-meta">
                    Bilans setów: <strong><?= (int) $club['sets_won'] ?> : <?= (int) $club['sets_lost'] ?></strong>
                    &bull; Punkty: <strong><?= (int) $club['points'] ?></strong>
                </p>

                <form method="POST" action="/career/select">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="club_id" value="<?= (int) $club['id'] ?>">
                    <button type="submit" class="btn-primary" style="width: 100%; margin-top: 0.75rem;">
                        Obejmij ten klub →
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
