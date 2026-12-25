<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CareerController;
use App\Controllers\ClubController;
use App\Controllers\MatchController;
use App\Controllers\ProfileController;
use App\Database\DatabaseConnection;
use App\Domain\Service\AuthService;
use App\Domain\Service\MatchEngineService;
use App\Domain\Service\ScheduleGeneratorService;
use App\I18n\Translator;
use App\Repositories\PostgresCareerRepository;
use App\Repositories\PostgresClubRepository;
use App\Repositories\PostgresMatchRepository;
use App\Repositories\PostgresPlayerRepository;
use App\Repositories\PostgresUserRepository;
use App\Routing\Request;
use App\Routing\Response;
use App\Routing\Router;
use App\Security\FileUploadService;
use App\Security\SessionManager;
use App\View\ViewRenderer;
use App\Repositories\PostgresMessageRepository;
use App\Security\CsrfGuard;


SessionManager::start();

$pdo = DatabaseConnection::getConnection();
$clubRepository = new PostgresClubRepository($pdo);
$userRepository = new PostgresUserRepository($pdo);
$playerRepository = new PostgresPlayerRepository($pdo);
$matchRepository = new PostgresMatchRepository($pdo);
$careerRepository = new PostgresCareerRepository($pdo);
$messageRepository = new PostgresMessageRepository($pdo);
$view = new ViewRenderer(__DIR__ . '/../templates');

$authService = new AuthService($userRepository);
$authController = new AuthController($authService, $view);

$matchEngine = new MatchEngineService();
$matchController = new MatchController($matchRepository, $playerRepository, $matchEngine, $view);

$clubController = new ClubController($clubRepository, $playerRepository, $view);
$scheduleGenerator = new ScheduleGeneratorService();
$careerController = new CareerController($clubRepository, $userRepository, $careerRepository, $scheduleGenerator, $view);
$adminController = new AdminController($clubRepository, $matchRepository, $scheduleGenerator, $view);

$uploadService = new FileUploadService(__DIR__ . '/uploads');
$profileController = new ProfileController($userRepository, $uploadService, $view);

$router = new Router();

// Zmiana języka (PL / EN)
$router->addRoute('GET', '/lang/{code:pl|en}', function(Request $request, array $params): Response {
    Translator::setLocale((string) $params['code']);
    $referer = $_SERVER['HTTP_REFERER'] ?? '/';
    return Response::redirect($referer);
});

// Trasa główna
$router->addRoute('GET', '/', function(Request $request) use ($view): Response {
    if (!SessionManager::isLoggedIn()) {
        return Response::html($view->render('home/welcome', [
            'title' => 'VolleyManager — Siatkarski Manager PlusLigi',
        ]));
    }

    return Response::redirect('/careers');
});

// Nowości / Changelog
$router->addRoute('GET', '/news', function(Request $request) use ($view): Response {
    if (!SessionManager::isLoggedIn()) {
        return Response::redirect('/login');
    }

    return Response::html($view->render('news/index', [
        'title' => 'Nowości - VolleyManager',
    ]));
});

// Hub Kariery (limit 2 zapisów)
$router->addRoute('GET', '/careers', fn(Request $r) => $careerController->hub($r));
$router->addRoute('GET', '/career/select', fn(Request $r) => $careerController->showSelection($r));
$router->addRoute('POST', '/career/select', fn(Request $r) => $careerController->selectClub($r));
$router->addRoute('POST', '/careers/{id:\d+}/load', fn(Request $r, array $p) => $careerController->loadCareer($r, $p));
$router->addRoute('POST', '/careers/{id:\d+}/delete', fn(Request $r, array $p) => $careerController->deleteCareer($r, $p));

// Dashboard aktywnej kariery
$router->addRoute('GET', '/career/dashboard', function(Request $request) use ($careerRepository, $clubRepository, $playerRepository, $view): Response {
    $user = SessionManager::getUser();
    if ($user === null) {
        return Response::redirect('/login');
    }

    $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
    $career = $careerRepository->findByIdAndUser($careerId, (int) $user['id']);
    if ($career === null) {
        return Response::redirect('/careers');
    }

    $club = $clubRepository->findById((int) $career['club_id']);
    if ($club === null) {
        return Response::redirect('/careers');
    }

    $players = $playerRepository->findByClubId((int) $club['id']);
    $totalSalary = array_sum(array_map(static fn($p): int => $p->getSalary(), $players));

    return Response::html($view->render('career/dashboard', [
        'title' => 'Dashboard - ' . (string) $club['name'],
        'career' => $career,
        'club' => $club,
        'playerCount' => count($players),
        'totalSalary' => $totalSalary,
    ]));
});

// Proste finanse klubu
$router->addRoute('GET', '/career/finances', function(Request $request) use ($careerRepository, $clubRepository, $playerRepository, $view): Response {
    $user = SessionManager::getUser();
    if ($user === null) {
        return Response::redirect('/login');
    }

    $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
    $career = $careerRepository->findByIdAndUser($careerId, (int) $user['id']);
    if ($career === null) {
        return Response::redirect('/careers');
    }

    $club = $clubRepository->findById((int) $career['club_id']);
    if ($club === null) {
        return Response::redirect('/careers');
    }

    $players = $playerRepository->findByClubId((int) $club['id']);
    $totalSalary = array_sum(array_map(static fn($p): int => $p->getSalary(), $players));

    return Response::html($view->render('career/finances', [
        'title' => 'Finanse - ' . (string) $club['name'],
        'club' => $club,
        'playerCount' => count($players),
        'totalSalary' => $totalSalary,
    ]));
});

// Tabela ligowa wewnątrz kariery
$router->addRoute('GET', '/standings', function(Request $request) use ($clubRepository, $view): Response {
    if (!SessionManager::isLoggedIn()) {
        return Response::redirect('/login');
    }

    $clubs = $clubRepository->findAllOrderByPoints();
    return Response::html($view->render('home/index', [
        'title' => 'Tabela PlusLigi - VolleyManager',
        'clubs' => $clubs,
    ]));
});

// Rynek transferowy (placeholder pod kolejny etap)
$router->addRoute('GET', '/transfers', function(Request $request) use ($view): Response {
    if (!SessionManager::isLoggedIn()) {
        return Response::redirect('/login');
    }

    return Response::html($view->render('transfers/index', [
        'title' => 'Rynek transferowy - VolleyManager',
    ]));
});

// Szczegóły klubu i skład (HTML)
$router->addRoute('GET', '/clubs/{id:\d+}', fn(Request $r, array $p) => $clubController->show($r, $p));

// Autoryzacja
$router->addRoute('GET', '/login', fn(Request $r) => $authController->showLoginForm($r));
$router->addRoute('POST', '/login', fn(Request $r) => $authController->login($r));
$router->addRoute('GET', '/register', fn(Request $r) => $authController->showRegisterForm($r));
$router->addRoute('POST', '/register', fn(Request $r) => $authController->register($r));
$router->addRoute('POST', '/logout', fn(Request $r) => $authController->logout($r));

// Mecze i Fetch API (symulacja na żywo)
$router->addRoute('GET', '/matches', fn(Request $r) => $matchController->index($r));
$router->addRoute('GET', '/api/matches/{id:\d+}', fn(Request $r, array $p) => $matchController->showApi($r, $p));
$router->addRoute('POST', '/api/matches/{id:\d+}/simulate', fn(Request $r, array $p) => $matchController->simulateApi($r, $p));

// Profil użytkownika i bezpieczny upload awatara
$router->addRoute('GET', '/profile', fn(Request $r) => $profileController->show($r));
$router->addRoute('POST', '/profile/avatar', fn(Request $r) => $profileController->uploadAvatar($r));

// Panel Administratora (tylko dla roli ADMIN)
$router->addRoute('GET', '/admin', fn(Request $r) => $adminController->index($r));
$router->addRoute('POST', '/admin/season/generate', fn(Request $r) => $adminController->generateSeason($r));

$request = Request::createFromGlobals();
$response = $router->dispatch($request);
$response->send();

// Tabela ligowa wewnątrz kariery
$router->addRoute('GET', '/standings', function(Request $request) use ($matchRepository, $clubRepository, $view): Response {
    if (!SessionManager::isLoggedIn()) {
        return Response::redirect('/login');
    }

    $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
    $clubs = $careerId > 0
        ? $matchRepository->getStandingsByCareerId($careerId)
        : $clubRepository->findAllOrderByPoints();

    return Response::html($view->render('home/index', [
        'title' => 'Tabela PlusLigi - VolleyManager',
        'clubs' => $clubs,
    ]));

    // Skrzynka odbiorcza (Inbox)
$router->addRoute('GET', '/inbox', function(Request $request) use ($messageRepository, $view): Response {
    $user = SessionManager::getUser();
    if ($user === null) {
        return Response::redirect('/login');
    }

    $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
    if ($careerId <= 0) {
        return Response::redirect('/careers');
    }

    $messages = $messageRepository->findByCareerId($careerId);
    $selectedId = isset($_GET['msg']) ? (int) $_GET['msg'] : 0;
    $selected = null;

    if ($selectedId > 0) {
        $selected = $messageRepository->findByIdAndCareer($selectedId, $careerId);
        if ($selected !== null && empty($selected['is_read'])) {
            $messageRepository->markAsRead($selectedId, $careerId);
            $selected['is_read'] = true;
            foreach ($messages as &$m) {
                if ((int) $m['id'] === $selectedId) {
                    $m['is_read'] = true;
                }
            }
            unset($m);
        }
    } elseif (!empty($messages)) {
        $selected = $messages[0];
    }

    return Response::html($view->render('inbox/index', [
        'title' => 'Skrzynka odbiorcza - VolleyManager',
        'messages' => $messages,
        'selected' => $selected,
        'csrfToken' => CsrfGuard::generateToken(),
    ]));
});

$router->addRoute('POST', '/inbox/{id:\d+}/delete', function(Request $request, array $params) use ($messageRepository): Response {
    $user = SessionManager::getUser();
    if ($user === null) {
        return Response::redirect('/login');
    }

    $token = (string) $request->getBodyParam('csrf_token', '');
    if (!CsrfGuard::validateToken($token)) {
        return Response::html('Nieprawidłowy token CSRF.', 403);
    }

    $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
    if ($careerId > 0) {
        $messageRepository->delete((int) $params['id'], $careerId);
    }

    return Response::redirect('/inbox');
});

});
