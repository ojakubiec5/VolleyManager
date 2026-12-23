<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ClubRepositoryInterface;
use App\Repositories\PostgresPlayerRepository;
use App\Routing\Request;
use App\Routing\Response;
use App\View\ViewRenderer;

class ClubController
{
    public function __construct(
        private readonly ClubRepositoryInterface $clubRepository,
        private readonly PostgresPlayerRepository $playerRepository,
        private readonly ViewRenderer $view
    ) {}

    public function show(Request $request, array $params): Response
    {
        $clubId = (int) $params['id'];
        $club = $this->clubRepository->findById($clubId);

        if ($club === null) {
            return Response::html('<h1>404</h1><p>Klub nie istnieje.</p>', 404);
        }

        $players = $this->playerRepository->findByClubId($clubId);

        $html = $this->view->render('clubs/show', [
            'title' => htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') . ' - VolleyManager',
            'club' => $club,
            'players' => $players,
        ]);

        return Response::html($html);
    }
}
