<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\MatchController;
use App\Controllers\ProfileController;
use App\Database\DatabaseConnection;
use App\Domain\Service\AuthService;
use App\Domain\Service\MatchEngineService;
use App\I18n\Translator;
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

SessionManager::start();

$pdo = DatabaseConnection::getConnection();
$clubRepository = new PostgresClubRepository($pdo);
$userRepository = new PostgresUserRepository($pdo);
$playerRepository = new PostgresPlayerRepository($pdo);
$matchRepository = new PostgresMatchRepository($pdo);
$view = new ViewRenderer(__DIR__ . '/../templates');

$authService = new AuthService($userRepository);
$authController = new AuthController($authService, $view);

$matchEngine = new MatchEngineService();
$matchController = new MatchController($matchRepository, $playerRepository, $matchEngine, $view);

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
$router->addRoute('GET', '/', function(Request $request) use ($clubRepository, $view): Response {
    $clubs = $clubRepository->findAllOrderByPoints();
    $html = $view->render('home/index', [
        'title' => 'VolleyManager - Tabela PlusLigi',
        'clubs' => $clubs
    ]);

    return Response::html($html);
});

// Szczegóły klubu (regex + path param + query param)
$router->addRoute('GET', '/clubs/{id:\d+}', function(Request $request, array $params) use ($clubRepository): Response {
    $clubId = (int) $params['id'];
    $club = $clubRepository->findById($clubId);

    if ($club === null) {
        return Response::json(['error' => "Klub o ID {$clubId} nie istnieje"], 404);
    }

    return Response::json([
        'club' => $club,
        'season' => $request->getQueryParam('season', '2026/2027')
    ]);
});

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

// Chroniona trasa tylko dla roli ADMIN
$router->addRoute('GET', '/admin', function(Request $request): Response {
    if (!SessionManager::isLoggedIn()) {
        return Response::json(['error' => 'Unauthorized: Wymagane logowanie'], 401);
    }
    if (!SessionManager::isAdmin()) {
        return Response::json(['error' => 'Forbidden: Brak uprawnień administratora'], 403);
    }

    return Response::html('<h1>Panel Administratora</h1><p>Dostęp zweryfikowany dla roli ADMIN.</p>');
});

$request = Request::createFromGlobals();
$response = $router->dispatch($request);
$response->send();
