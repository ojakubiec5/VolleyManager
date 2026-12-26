<?php
use App\Database\DatabaseConnection;
use App\I18n\Translator;
use App\Repositories\PostgresMessageRepository;
use App\Security\CsrfGuard;
use App\Security\SessionManager;

/** @var string $title */
/** @var string $content */
$pageTitle = htmlspecialchars($title ?? 'VolleyManager', ENT_QUOTES, 'UTF-8');
$currentUser = SessionManager::getUser();
$currentLang = Translator::getLocale();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$activeCareerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : null;
$activeClubId = isset($_SESSION['active_club_id']) ? (int) $_SESSION['active_club_id'] : null;
$showSidebar = $currentUser !== null
    && $activeCareerId !== null
    && $activeClubId !== null
    && !in_array($currentPath, ['/careers', '/career/select', '/news', '/profile', '/admin'], true);

$unreadMessagesCount = 0;
if ($showSidebar && $activeCareerId !== null) {
    $msgRepo = new PostgresMessageRepository(DatabaseConnection::getConnection());
    $unreadMessagesCount = $msgRepo->countUnreadByCareerId($activeCareerId);
}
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
    <link rel="stylesheet" href="/css/style.css?v=6">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="/" class="brand">🏐 VolleyManager</a>
            <nav aria-label="Główna nawigacja">
                <ul class="nav-links">
                    <?php if ($currentUser !== null): ?>
                        <li><a href="/careers">Kariery</a></li>
                        <li><a href="/news">Nowości</a></li>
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
        <?php if ($showSidebar): ?>
            <div class="manager-layout">
                <aside class="manager-sidebar" aria-label="Menu managera">
                    <div class="sidebar-label">MENU MANAGERA</div>
                    <nav class="sidebar-nav">
                        <a href="/career/dashboard" class="sidebar-link <?= $currentPath === '/career/dashboard' ? 'active' : '' ?>">
                            Dashboard
                        </a>
                        <a href="/inbox" class="sidebar-link <?= $currentPath === '/inbox' ? 'active' : '' ?>" style="justify-content: space-between;">
                            <span>Skrzynka</span>
                            <?php if ($unreadMessagesCount > 0): ?>
                                <span class="badge-points" style="font-size: 0.72rem; padding: 0.1rem 0.45rem; min-width: 1.35rem; height: 1.35rem;">
                                    <?= $unreadMessagesCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="/clubs/<?= $activeClubId ?>" class="sidebar-link <?= str_starts_with($currentPath, '/clubs/') ? 'active' : '' ?>">
                            Mój klub
                        </a>
                        <a href="/matches" class="sidebar-link <?= $currentPath === '/matches' ? 'active' : '' ?>">
                            Terminarz
                        </a>
                        <a href="/standings" class="sidebar-link <?= $currentPath === '/standings' ? 'active' : '' ?>">
                            Tabela
                        </a>
                        <a href="/transfers" class="sidebar-link <?= $currentPath === '/transfers' ? 'active' : '' ?>">
                            Transfery
                        </a>
                        <a href="/career/finances" class="sidebar-link <?= $currentPath === '/career/finances' ? 'active' : '' ?>">
                            Finanse
                        </a>
                        <div class="sidebar-divider"></div>
                        <a href="/careers" class="sidebar-link sidebar-link-muted">
                            ← Zmień karierę
                        </a>
                    </nav>
                </aside>
                <div class="manager-content">
                    <?= $content ?>
                </div>
            </div>
        <?php else: ?>
            <?= $content ?>
        <?php endif; ?>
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
