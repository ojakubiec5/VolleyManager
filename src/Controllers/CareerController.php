<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ClubRepositoryInterface;
use App\Repositories\UserRepositoryInterface;
use App\Routing\Request;
use App\Routing\Response;
use App\Security\CsrfGuard;
use App\Security\SessionManager;
use App\View\ViewRenderer;

class CareerController
{
    public function __construct(
        private readonly ClubRepositoryInterface $clubRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly ViewRenderer $view
    ) {}

    public function showSelection(Request $request): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $clubs = $this->clubRepository->findAllOrderByPoints();

        return Response::html($this->view->render('career/select', [
            'title' => 'Start Kariery — Wybierz Klub',
            'clubs' => $clubs,
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
        ]));
    }

    public function selectClub(Request $request): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $clubId = (int) $request->getBodyParam('club_id', 0);
        $club = $this->clubRepository->findById($clubId);

        if ($club === null) {
            $clubs = $this->clubRepository->findAllOrderByPoints();
            return Response::html($this->view->render('career/select', [
                'title' => 'Start Kariery — Wybierz Klub',
                'clubs' => $clubs,
                'csrfToken' => CsrfGuard::generateToken(),
                'error' => 'Wybrany klub nie istnieje.',
            ]), 422);
        }

        $this->userRepository->assignClub((int) $sessionUser['id'], $clubId);

        return Response::redirect('/clubs/' . $clubId);
    }
}
