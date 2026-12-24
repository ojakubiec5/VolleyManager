<?php
use App\I18n\Translator;
use App\Security\CsrfGuard;
use App\Security\SessionManager;

/** @var string $title */
/** @var string $content */
$pageTitle = htmlspecialchars($title ?? 'VolleyManager', ENT_QUOTES, 'UTF-8');
$currentUser = SessionManager::getUser();
$currentLang = Translator::getLocale();
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const theme = savedTheme ? savedTheme : (prefersDark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="/css/style.css?v=3">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="/" class="brand">🏐 VolleyManager</a>
            <nav aria-label="Główna nawigacja">
                <ul class="nav-links">
                    <?php if ($currentUser !== null): ?>
                        <li><a href="/careers">Kariery</a></li>
                        <li><a href="/"><?= htmlspecialchars(Translator::trans('nav.standings'), ENT_QUOTES, 'UTF-8') ?></a></li>
                        <li><a href="/matches"><?= htmlspecialchars(Translator::trans('nav.matches'), ENT_QUOTES, 'UTF-8') ?></a></li>
                        <li><a href="/profile">Profil</a></li>
                        <?php if ($currentUser['role'] === 'ADMIN'): ?>
                            <li><a href="/admin"><?= htmlspecialchars(Translator::trans('nav.admin'), ENT_QUOTES, 'UTF-8') ?></a></li>
                        <?php endif; ?>
                        <li>
                            <form method="POST" action="/logout" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CsrfGuard::generateToken(), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn-link">
                                    <?= htmlspecialchars(Translator::trans('nav.logout'), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8') ?>)
                                </button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a href="/login"><?= htmlspecialchars(Translator::trans('nav.login'), ENT_QUOTES, 'UTF-8') ?></a></li>
                        <li><a href="/register"><?= htmlspecialchars(Translator::trans('nav.register'), ENT_QUOTES, 'UTF-8') ?></a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="navbar-actions">
                <a href="/lang/pl" class="btn-lang" aria-label="Język polski">PL</a>
                <a href="/lang/en" class="btn-lang" aria-label="English language">EN</a>
                <button id="theme-toggle" class="btn-theme" type="button" aria-label="Przełącz motyw jasny lub ciemny">
                    🌓 <?= htmlspecialchars(Translator::trans('nav.theme'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </header>

    <main class="container main-content">
        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> VolleyManager — Projekt Akademicki</p>
        </div>
    </footer>

    <script src="/js/main.js" defer></script>
    <script src="/js/matches.js" defer></script>
</body>
</html>
