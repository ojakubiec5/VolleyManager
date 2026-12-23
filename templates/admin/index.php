<?php
/** @var array<int, array<string, mixed>> $clubs */
/** @var array<int, array<string, mixed>> $matches */
/** @var string $csrfToken */
/** @var string|null $error */
/** @var string|null $success */
$playedCount = count(array_filter($matches, static fn(array $m): bool => !empty($m['is_played'])));
?>
<section class="dashboard-stats" aria-label="Statystyki administratora">
    <article class="stat-card">
        <span class="stat-label">Kluby w lidze</span>
        <strong class="stat-value"><?= count($clubs) ?></strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Wszystkie mecze</span>
        <strong class="stat-value"><?= count($matches) ?></strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Rozegrane</span>
        <strong class="stat-value stat-green"><?= $playedCount ?></strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Do rozegrania</span>
        <strong class="stat-value stat-accent"><?= count($matches) - $playedCount ?></strong>
    </article>
</section>

<section class="card">
    <div class="card-header">
        <h1>Panel Techniczny (ADMIN)</h1>
        <p class="subtitle">Zarządzanie sezonem i automatyczne generowanie terminarza systemem każdy z każdym (mecz i rewanż).</p>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($success !== null): ?>
        <div class="alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" action="/admin/season/generate" class="form-stack" style="max-width: 460px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="btn-primary">
            Wygeneruj nowy sezon (Round-Robin)
        </button>
    </form>
</section>
