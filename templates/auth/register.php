<?php
/** @var string $csrfToken */
/** @var string|null $error */
?>
<section class="card auth-card">
    <div class="card-header">
        <h1>Rejestracja Menedżera</h1>
        <p class="subtitle">Utwórz konto i obejmij zespół PlusLigi</p>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/register" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="email">Adres e-mail</label>
            <input type="email" id="email" name="email" required autocomplete="email">
        </div>

        <div class="form-group">
            <label for="password">Hasło (min. 8 znaków)</label>
            <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
        </div>

        <div class="form-group">
            <label for="password_confirm">Powtórz hasło</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn-primary">Załóż konto</button>
    </form>

    <p class="auth-footer">Masz już konto? <a href="/login">Zaloguj się</a></p>
</section>