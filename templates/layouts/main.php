<?php
/** @var string $title */
/** @var string $content */
$pageTitle = htmlspecialchars($title ?? 'VolleyManager', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pl">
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
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="/" class="brand">🏐 VolleyManager</a>
            <nav aria-label="Główna nawigacja">
                <ul class="nav-links">
                    <li><a href="/">Tabela PlusLigi</a></li>
                    <li><a href="/login">Logowanie</a></li>
                </ul>
            </nav>
            <button id="theme-toggle" class="btn-theme" type="button" aria-label="Przełącz motyw jasny lub ciemny">
                🌓 Motyw
            </button>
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
</body>
</html>