<?php
/** @var array<int, array<string, mixed>> $messages */
/** @var array<string, mixed>|null $selected */
/** @var string $csrfToken */
?>
<section class="card">
    <div class="card-header">
        <h1>Skrzynka odbiorcza</h1>
        <p class="subtitle">Wiadomości z klubu, oferty transferowe i raporty meczowe.</p>
    </div>

    <?php if (empty($messages)): ?>
        <p class="subtitle">Brak wiadomości w skrzynce.</p>
    <?php else: ?>
        <div class="inbox-layout">
            <aside class="inbox-list" aria-label="Lista wiadomości">
                <?php foreach ($messages as $msg): ?>
                    <?php
                    $isSelected = $selected !== null && (int) $selected['id'] === (int) $msg['id'];
                    $isUnread = empty($msg['is_read']);
                    ?>
                    <a
                        href="/inbox?msg=<?= (int) $msg['id'] ?>"
                        class="inbox-item <?= $isSelected ? 'active' : '' ?> <?= $isUnread ? 'unread' : '' ?>"
                    >
                        <div class="inbox-item-top">
                            <span class="badge-pos"><?= htmlspecialchars((string) $msg['type'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="inbox-date"><?= htmlspecialchars(substr((string) $msg['created_at'], 0, 10), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="inbox-item-title">
                            <?= htmlspecialchars((string) $msg['title'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </aside>

            <div class="inbox-detail">
                <?php if ($selected !== null): ?>
                    <div class="inbox-detail-header">
                        <span class="badge-pos"><?= htmlspecialchars((string) $selected['type'], ENT_QUOTES, 'UTF-8') ?></span>
                        <h2><?= htmlspecialchars((string) $selected['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <span class="subtitle" style="font-size: 0.85rem;">
                            <?= htmlspecialchars((string) $selected['created_at'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <div class="inbox-detail-body">
                        <?= nl2br(htmlspecialchars((string) $selected['body'], ENT_QUOTES, 'UTF-8')) ?>
                    </div>

                    <?php if ($selected['type'] === 'TRANSFER_NEGOTIATION' && !empty($selected['payload_json'])): ?>
                        <?php
                        $payload = is_string($selected['payload_json'])
                            ? json_decode($selected['payload_json'], true)
                            : $selected['payload_json'];
                        $suggestedSalary = (int) ($payload['current_salary'] ?? 0);
                        ?>
                        <form method="POST" action="/transfers/negotiate" class="form-stack" style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color); max-width: 420px;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="message_id" value="<?= (int) $selected['id'] ?>">

                            <div class="form-group">
                                <label for="offered_salary">Oferowana pensja (PLN)</label>
                                <input
                                    id="offered_salary"
                                    name="offered_salary"
                                    type="number"
                                    class="form-input"
                                    min="0"
                                    step="500"
                                    value="<?= $suggestedSalary ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="promise">Obietnica transferowa</label>
                                <select id="promise" name="promise" class="form-input">
                                    <option value="none">Brak dodatkowej obietnicy</option>
                                    <option value="key_player">Kluczowy zawodnik (-5% oczekiwań)</option>
                                    <option value="trophies">Walka o puchary (-10% oczekiwań)</option>
                                </select>
                            </div>

                            <button type="submit" class="btn-primary">Zaproponuj kontrakt →</button>
                        </form>
                    <?php endif; ?>

                    <div class="inbox-detail-actions">
                        <form method="POST" action="/inbox/<?= (int) $selected['id'] ?>/delete">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn-secondary btn-sm">Usuń wiadomość</button>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="subtitle">Wybierz wiadomość z listy po lewej.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
