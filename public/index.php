<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Database\DatabaseConnection;
use App\Repositories\PostgresClubRepository;
use App\Routing\Request;
use App\Routing\Response;
use App\Routing\Router;
use App\View\ViewRenderer;

$pdo = DatabaseConnection::getConnection();
$clubRepository = new PostgresClubRepository($pdo);
$view = new ViewRenderer(__DIR__ . '/../templates');

$router = new Router();

// 1. Trasa statyczna - tabela ligowa z bazy PostgreSQL
$router->addRoute('GET', '/', function(Request $request) use ($clubRepository, $view): Response {
    $clubs = $clubRepository->findAllOrderByPoints();
    $html = $view->render('home/index', [
        'title' => 'VolleyManager - Tabela PlusLigi',
        'clubs' => $clubs
    ]);

    return Response::html($html);
});

// 2. Trasa z parametrem ścieżki, walidacją regex i obsługą 404 z bazy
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

$request = Request::createFromGlobals();
$response = $router->dispatch($request);
$response->send();