<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Service\ScheduleGeneratorService;
use App\Repositories\ClubRepositoryInterface;
use App\Repositories\PostgresMatchRepository;
use App\Routing\Request;
use App\Routing\Response;
use App\Security\CsrfGuard;
use App\Security\SessionManager;
use App\View\ViewRenderer;

class AdminController
{
    public function __construct(
        private readonly ClubRepositoryInterface $clubRepository,
        private readonly PostgresMatchRepository $matchRepository,
        private readonly ScheduleGeneratorService $scheduleGenerator,
        private readonly ViewRenderer $view
    ) {}

    public function index(Request $request): Response
    {
        if (!SessionManager::isLoggedIn()) {
            return Response::redirect('/login');
        }
        if (!SessionManager::isAdmin()) {
            return Response::html('<h1>403 Forbidden</h1><p>Brak uprawnień administratora.</p>', 403);
        }

        $clubs = $this->clubRepository->findAllOrderByPoints();
        $matches = $this->matchRepository->findAllWithClubs();

        return Response::html($this->view->render('admin/index', [
            'title' => 'Panel Administratora - VolleyManager',
            'clubs' => $clubs,
            'matches' => $matches,
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
            'success' => null,
        ]));
    }

    public function generateSeason(Request $request): Response
    {
        if (!SessionManager::isLoggedIn()) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }
        if (!SessionManager::isAdmin()) {
            return Response::html('<h1>403 Forbidden</h1><p>Brak uprawnień administratora.</p>', 403);
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $clubs = $this->clubRepository->findAllOrderByPoints();
        $clubIds = array_map(static fn(array $c): int => (int) $c['id'], $clubs);
        $fixtures = $this->scheduleGenerator->generateDoubleRoundRobin($clubIds);

        $this->matchRepository->replaceSchedule($fixtures);

        $clubs = $this->clubRepository->findAllOrderByPoints();
        $matches = $this->matchRepository->findAllWithClubs();

        return Response::html($this->view->render('admin/index', [
            'title' => 'Panel Administratora - VolleyManager',
            'clubs' => $clubs,
            'matches' => $matches,
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
            'success' => sprintf('Wygenerowano nowy sezon (%d meczów w systemie każdy z każdym).', count($fixtures)),
        ]));
    }
}
