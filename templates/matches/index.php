<?php
/** @var array<int, array<string, mixed>> $matches */
/** @var string $csrfToken */
?>
<section class="card">
    <div class="card-header">
        <h1>Terminarz i symulacja meczów</h1>
        <p class="subtitle">Wybierz mecz z listy, aby uruchomić symulację tekstową akcja po akcji lub podejrzeć wynik końcowy.</p>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Kolejka</th>
                    <th scope="col">Gospodarz</th>
                    <th scope="col">Wynik (Sety)</th>
                    <th scope="col">Gość</th>
                    <th scope="col">Status</th>
                    <th scope="col">Akcja</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matches)): ?>
                    <tr>
                        <td colspan="6">Brak meczów w bazie danych.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($matches as $match): ?>
                        <?php
                        $isPlayed = !empty($match['is_played']);
                        $homeName = (string) ($match['home_name'] ?? $match['home_club_name'] ?? $match['home_team'] ?? 'Gospodarz');
                        $awayName = (string) ($match['away_name'] ?? $match['away_club_name'] ?? $match['away_team'] ?? 'Gość');
                        ?>
                        <tr data-match-row="<?= (int) $match['id'] ?>">
                            <td><strong><?= (int) $match['round'] ?></strong></td>
                            <td>
                                <a href="/clubs/<?= (int) $match['home_club_id'] ?>" class="club-link">
                                    <?= htmlspecialchars($homeName, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td style="white-space: nowrap;">
                                <span class="badge-points" data-match-score="<?= (int) $match['id'] ?>">
                                    <?php if ($isPlayed): ?>
                                        <?= (int) $match['home_sets'] ?> : <?= (int) $match['away_sets'] ?>
                                    <?php else: ?>
                                        – : –
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <a href="/clubs/<?= (int) $match['away_club_id'] ?>" class="club-link">
                                    <?= htmlspecialchars($awayName, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td>
                                <span class="<?= $isPlayed ? 'badge-status-played' : 'badge-status-pending' ?>" data-match-status="<?= (int) $match['id'] ?>">
                                    <?= $isPlayed ? 'Rozegrany' : 'Do rozegrania' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isPlayed): ?>
                                    <button
                                        type="button"
                                        class="btn-secondary btn-sm btn-view-match"
                                        data-match-id="<?= (int) $match['id'] ?>"
                                        data-home-name="<?= htmlspecialchars($homeName, ENT_QUOTES, 'UTF-8') ?>"
                                        data-away-name="<?= htmlspecialchars($awayName, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        Zobacz relację
                                    </button>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="btn-primary btn-sm btn-simulate-match"
                                        data-match-id="<?= (int) $match['id'] ?>"
                                        data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                        data-home-name="<?= htmlspecialchars($homeName, ENT_QUOTES, 'UTF-8') ?>"
                                        data-away-name="<?= htmlspecialchars($awayName, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        Symuluj mecz ▶
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="live-panel" class="card live-panel" hidden>
    <div class="scoreboard-header">
        <div class="scoreboard-team">
            <span id="live-home-name">Gospodarz</span>
        </div>
        <div class="scoreboard-center">
            <span class="scoreboard-label">WYNIK SETOWY</span>
            <div id="live-score" class="live-scoreboard">0 : 0</div>
        </div>
        <div class="scoreboard-team">
            <span id="live-away-name">Gość</span>
        </div>
    </div>

    <div class="live-log-container">
        <h2 class="live-log-title">Przebieg meczu (relacja tekstowa)</h2>
        <ul id="live-events" class="event-log" aria-live="polite"></ul>
    </div>
</section>
