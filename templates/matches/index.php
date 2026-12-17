<?php
/** @var array<int, array<string, mixed>> $matches */
?>
<section class="card">
    <div class="card-header">
        <h1>Terminarz i Symulacja Meczu</h1>
        <p class="subtitle">Rozegraj spotkanie kolejki i śledź przebieg akcji na żywo bez przeładowania strony</p>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Kolejka</th>
                    <th scope="col">Gospodarz</th>
                    <th scope="col">Wynik</th>
                    <th scope="col">Gość</th>
                    <th scope="col">Akcja</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($matches as $match): ?>
                    <tr data-match-row="<?= (int) $match['id'] ?>">
                        <td>Kolejka <?= (int) $match['round'] ?></td>
                        <td><strong><?= htmlspecialchars((string) $match['home_club_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="match-score" id="score-<?= (int) $match['id'] ?>">
                            <?php if ((bool) $match['is_played']): ?>
                                <span class="badge-points"><?= (int) $match['home_sets'] ?> : <?= (int) $match['away_sets'] ?></span>
                            <?php else: ?>
                                <span class="subtitle">Nie rozegrano</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars((string) $match['away_club_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td>
                            <?php if ((bool) $match['is_played']): ?>
                                <button type="button" class="btn-secondary btn-show-log" data-match-id="<?= (int) $match['id'] ?>">
                                    Pokaż przebieg
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn-primary btn-simulate" data-match-id="<?= (int) $match['id'] ?>">
                                    Rozegraj mecz
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card live-panel" id="live-panel" hidden>
    <div class="card-header">
        <h2 id="live-title">Relacja z meczu</h2>
        <p class="live-scoreboard" id="live-scoreboard" aria-live="polite">0 : 0</p>
        <p class="subtitle" id="live-status">Gotowy do symulacji...</p>
    </div>
    <ul class="event-log" id="event-log"></ul>
</section>
