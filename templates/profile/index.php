<?php
/** @var \App\Domain\Model\User|null $user */
/** @var string $csrfToken */
/** @var string|null $error */
/** @var string|null $success */
?>
<section class="card auth-card">
    <div class="card-header">
        <h1>Profil Menedżera</h1>
        <p class="subtitle">
            <?= htmlspecialchars($user?->getEmail() ?? '', ENT_QUOTES, 'UTF-8') ?>
            (Rola: <strong><?= htmlspecialchars($user?->getRole() ?? '', ENT_QUOTES, 'UTF-8') ?></strong>)
        </p>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($success !== null): ?>
        <div class="alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($user !== null && $user->getAvatarPath() !== null): ?>
        <div style="margin-bottom: 1.25rem; text-align: center;">
            <img
                src="<?= htmlspecialchars($user->getAvatarPath(), ENT_QUOTES, 'UTF-8') ?>"
                alt="Zdjęcie profilowe użytkownika"
                style="width: 120px; height: 120px; object-fit: cover; border-radius: 50%; border: 2px solid var(--accent);"
            >
        </div>
    <?php endif; ?>

    <form method="POST" action="/profile/avatar" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="avatar">Zmień zdjęcie profilowe (JPG, PNG, WEBP, max 2 MB)</label>
            <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" required>
        </div>

        <button type="submit" class="btn-primary">Prześlij zdjęcie</button>
    </form>
</section>
