<?php
/** @var array<int, array<string, mixed>> $matches */
/** @var string $csrfToken */
$activeClubId = isset($_SESSION['active_club_id']) ? (int) $_SESSION['active_club_id'] : 0;
?>
<section class="card">
    <div class="card-header">
        <h1>Terminarz i symulacja meczów</h1>
        <p class="subtitle">Rozgrywaj mecze swojej drużyny — pozostałe spotkania w kolejce zasymulują się automatycznie w tle.</p>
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
                        <td colspan="6">Brak meczów w terminarzu dla tej kariery.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($matches as $match): ?>
                        <?php
                        $isPlayed = !empty($match['is_played']);
                        $homeId = (int) $match['home_club_id'];
                        $awayId = (int) $match['away_club_id'];
                        $isMyMatch = $activeClubId > 0 && ($homeId === $activeClubId || $awayId === $activeClubId);
                        $homeName = (string) ($match['home_name'] ?? $match['home_club_name'] ?? 'Gospodarz');
                        $awayName = (string) ($match['away_name'] ?? $match['away_club_name'] ?? 'Gość');
                        ?>
                        <tr data-match-row="<?= (int) $match['id'] ?>" class="<?= $isMyMatch ? 'match-row-mine' : '' ?>">
                            <td><strong><?= (int) $match['round'] ?></strong></td>
                            <td>
                                <a href="/clubs/<?= $homeId ?>" class="club-link <?= $homeId === $activeClubId ? 'club-link-mine' : '' ?>">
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
                                <a href="/clubs/<?= $awayId ?>" class="club-link <?= $awayId === $activeClubId ? 'club-link-mine' : '' ?>">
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
                                        Statystyki
                                    </button>
                                <?php elseif ($isMyMatch): ?>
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
                                <?php else: ?>
                                    <span class="subtitle" style="font-size: 0.85rem;">Oczekuje</span>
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
