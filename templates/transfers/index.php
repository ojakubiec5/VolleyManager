<?php
/** @var array<int, array<string, mixed>> $players */
/** @var array{budget: int, reputation: int} $myClubState */
/** @var string $selectedPosition */
/** @var string $csrfToken */
/** @var string|null $success */
/** @var string|null $error */
$positions = [
    'ALL' => 'Wszystkie',
    'Atakujący' => 'Atakujący',
    'Przyjmujący' => 'Przyjmujący',
    'Środkowy' => 'Środkowy',
    'Rozgrywający' => 'Rozgrywający',
    'Libero' => 'Libero',
];
?>
<section class="dashboard-stats" aria-label="Status klubu na rynku">
    <article class="stat-card">
        <span class="stat-label">Twój budżet</span>
        <strong class="stat-value stat-green"><?= number_format($myClubState['budget'], 0, ',', ' ') ?> PLN</strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Reputacja klubu</span>
        <strong class="stat-value stat-accent">
            <?= str_repeat('★', $myClubState['reputation']) . str_repeat('☆', max(0, 5 - $myClubState['reputation'])) ?>
        </strong>
    </article>
    <article class="stat-card">
        <span class="stat-label">Dostępni zawodnicy</span>
        <strong class="stat-value"><?= count($players) ?></strong>
    </article>
</section>

<section class="card">
    <div class="card-header club-header">
        <div>
            <h1>Rynek transferowy</h1>
            <p class="subtitle">Złóż ofertę klubowi. Po akceptacji przejdziesz do negocjacji kontraktu w Skrzynce odbiorczej.</p>
        </div>
        <form method="GET" action="/transfers" style="display: flex; gap: 0.5rem; align-items: center;">
            <select name="pos" class="form-input" style="width: auto; padding: 0.45rem 0.7rem;" onchange="this.form.submit()">
                <?php foreach ($positions as $key => $label): ?>
                    <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedPosition === $key ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($success !== null): ?>
        <div class="alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Zawodnik</th>
                    <th scope="col">Pozycja</th>
                    <th scope="col">Klub</th>
                    <th scope="col">OVR</th>
                    <th scope="col">Pensja</th>
                    <th scope="col">Wycena</th>
                    <th scope="col">Oferta klubu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($players)): ?>
                    <tr>
                        <td colspan="7">Brak dostępnych zawodników dla wybranego filtra.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($players as $player): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($player['first_name'] . ' ' . $player['last_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><span class="badge-pos"><?= htmlspecialchars((string) $player['position'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <?= htmlspecialchars((string) $player['club_name'], ENT_QUOTES, 'UTF-8') ?>
                                <div style="color: var(--accent); font-size: 0.75rem;">
                                    <?= str_repeat('★', (int) $player['club_reputation']) ?>
                                </div>
                            </td>
                            <td><span class="badge-points"><?= (int) $player['ovr'] ?></span></td>
                            <td><?= number_format((int) $player['salary'], 0, ',', ' ') ?> PLN</td>
                            <td class="stat-green"><strong><?= number_format((int) $player['market_value'], 0, ',', ' ') ?> PLN</strong></td>
                            <td>
                                <form method="POST" action="/transfers/offer" style="display: flex; gap: 0.4rem; align-items: center;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="player_id" value="<?= (int) $player['id'] ?>">
                                    <input
                                        type="number"
                                        name="offer_fee"
                                        value="<?= (int) $player['market_value'] ?>"
                                        min="0"
                                        step="1000"
                                        class="form-input"
                                        style="width: 115px; padding: 0.35rem 0.5rem; font-size: 0.85rem;"
                                        required
                                    >
                                    <button type="submit" class="btn-primary btn-sm">Złóż ofertę</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
