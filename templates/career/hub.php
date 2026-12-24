<?php
/** @var array<int, array<string, mixed>> $careers */
/** @var int $maxSaves */
/** @var int|null $activeCareerId */
/** @var string $csrfToken */
/** @var string|null $error */
$freeSlots = max(0, $maxSaves - count($careers));
?>
<section class="card">
    <div class="card-header club-header">
        <div>
            <h1>Twoje kariery</h1>
            <p class="subtitle">Zapisane sloty: <strong><?= count($careers) ?> / <?= $maxSaves ?></strong></p>
        </div>
        <?php if ($freeSlots > 0): ?>
            <a href="/career/select" class="btn-primary">+ Nowa kariera</a>
        <?php endif; ?>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="club-select-grid">
        <?php foreach ($careers as $career): ?>
            <?php $isActive = $activeCareerId !== null && (int) $activeCareerId === (int) $career['id']; ?>
            <article class="club-select-card <?= $isActive ? 'career-card-active' : '' ?>">
                <div class="club-select-top">
                    <span class="badge-pos"><?= $isActive ? 'AKTYWNA' : 'ZAPIS' ?></span>
                    <span class="stat-green" style="font-weight: 700; font-size: 0.85rem;">
                        Kolejka <?= (int) $career['current_round'] ?>
                    </span>
                </div>
                <h2 class="club-select-name">
                    <?= htmlspecialchars((string) $career['name'], ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <p class="club-select-meta">
                    Klub: <strong><?= htmlspecialchars((string) $career['club_name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                    Budżet: <strong><?= number_format((int) $career['club_budget'], 0, ',', ' ') ?> PLN</strong>
                </p>

                <div style="display: flex; gap: 0.5rem; margin-top: 0.75rem;">
                    <form method="POST" action="/careers/<?= (int) $career['id'] ?>/load" style="flex: 1;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-primary btn-sm" style="width: 100%;">Wczytaj →</button>
                    </form>
                    <form method="POST" action="/careers/<?= (int) $career['id'] ?>/delete">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-secondary btn-sm">Usuń</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>

        <?php for ($i = 0; $i < $freeSlots; $i++): ?>
            <article class="club-select-card career-slot-empty">
                <div class="club-select-top">
                    <span class="badge-pos">WOLNY SLOT</span>
                </div>
                <h2 class="club-select-name">Nowa kariera</h2>
                <p class="club-select-meta">Wybierz klub PlusLigi i rozpocznij sezon z czystym bilansem.</p>
                <a href="/career/select" class="btn-secondary btn-sm" style="margin-top: 0.75rem;">
                    + Rozpocznij karierę
                </a>
            </article>
        <?php endfor; ?>
    </div>
</section>
