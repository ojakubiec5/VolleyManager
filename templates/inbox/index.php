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
