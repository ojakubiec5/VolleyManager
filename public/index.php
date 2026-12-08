<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Routing\Request;
use App\Routing\Response;
use App\Routing\Router;

$router = new Router();

// 1. Trasa statyczna
$router->addRoute('GET', '/', function(Request $request): Response {
    return Response::html('<h1>Volleyball Manager</h1><p>Szkielet Docker + PHP 8.3 działa!</p>');
});

// 2. Trasa z parametrem ścieżki, regexem (\d+) i query parameterem
$router->addRoute('GET', '/clubs/{id:\d+}', function(Request $request, array $params): Response {
    $clubId = (int)$params['id'];
    return Response::json([
        'message' => 'Szczegóły klubu',
        'club_id' => $clubId,
        'season' => $request->getQueryParam('season', '2026/2027')
    ]);
});

$request = Request::createFromGlobals();
$response = $router->dispatch($request);
$response->send();