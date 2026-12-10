<?php
/** @var string $csrfToken */
/** @var string|null $error */
?>
<section class="card auth-card">
    <div class="card-header">
        <h1>Logowanie do klubu</h1>
        <p class="subtitle">Wprowadź swoje dane, aby zarządzać drużyną</p>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-error" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/login" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="email">Adres e-mail</label>
            <input type="email" id="email" name="email" required autocomplete="email">
        </div>

        <div class="form-group">
            <label for="password">Hasło</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn-primary">Zaloguj się</button>
    </form>

    <p class="auth-footer">Nie masz jeszcze konta? <a href="/register">Zarejestruj się</a></p>
</section>