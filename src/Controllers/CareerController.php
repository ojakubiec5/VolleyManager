<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Service\ScheduleGeneratorService;
use App\Repositories\ClubRepositoryInterface;
use App\Repositories\PostgresCareerRepository;
use App\Repositories\UserRepositoryInterface;
use App\Routing\Request;
use App\Routing\Response;
use App\Security\CsrfGuard;
use App\Security\SessionManager;
use App\View\ViewRenderer;

class CareerController
{
    private const MAX_SAVES_PER_USER = 2;

    public function __construct(
        private readonly ClubRepositoryInterface $clubRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly PostgresCareerRepository $careerRepository,
        private readonly ScheduleGeneratorService $scheduleGenerator,
        private readonly ViewRenderer $view
    ) {}

    public function hub(Request $request): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $careers = $this->careerRepository->findByUserId((int) $sessionUser['id']);

        return Response::html($this->view->render('career/hub', [
            'title' => 'Twoje kariery - VolleyManager',
            'careers' => $careers,
            'maxSaves' => self::MAX_SAVES_PER_USER,
            'activeCareerId' => $_SESSION['active_career_id'] ?? null,
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
        ]));
    }

    public function showSelection(Request $request): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $count = $this->careerRepository->countByUserId((int) $sessionUser['id']);
        if ($count >= self::MAX_SAVES_PER_USER) {
            $careers = $this->careerRepository->findByUserId((int) $sessionUser['id']);
            return Response::html($this->view->render('career/hub', [
                'title' => 'Twoje kariery - VolleyManager',
                'careers' => $careers,
                'maxSaves' => self::MAX_SAVES_PER_USER,
                'activeCareerId' => $_SESSION['active_career_id'] ?? null,
                'csrfToken' => CsrfGuard::generateToken(),
                'error' => 'Osiągnięto limit 2 zapisanych karier. Usuń jedną, aby rozpocząć nową.',
            ]), 422);
        }

        $clubs = $this->clubRepository->findAllOrderByPoints();

        return Response::html($this->view->render('career/select', [
            'title' => 'Nowa kariera — Wybierz klub',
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

        $userId = (int) $sessionUser['id'];
        if ($this->careerRepository->countByUserId($userId) >= self::MAX_SAVES_PER_USER) {
            return Response::redirect('/careers');
        }

        $clubId = (int) $request->getBodyParam('club_id', 0);
        $club = $this->clubRepository->findById($clubId);

        if ($club === null) {
            $clubs = $this->clubRepository->findAllOrderByPoints();
            return Response::html($this->view->render('career/select', [
                'title' => 'Nowa kariera — Wybierz klub',
                'clubs' => $clubs,
                'csrfToken' => CsrfGuard::generateToken(),
                'error' => 'Wybrany klub nie istnieje.',
            ]), 422);
        }

        $allClubs = $this->clubRepository->findAllOrderByPoints();
        $clubIds = array_map(static fn(array $c): int => (int) $c['id'], $allClubs);
        shuffle($clubIds);

        $fixtures = $this->scheduleGenerator->generateDoubleRoundRobin($clubIds);
        $careerName = (string) $club['name'] . ' — Sezon 1';

        $careerId = $this->careerRepository->createCareerWithSchedule($userId, $clubId, $careerName, $fixtures);
        $this->userRepository->assignClub($userId, $clubId);

        $_SESSION['active_career_id'] = $careerId;
        $_SESSION['active_club_id'] = $clubId;

        return Response::redirect('/clubs/' . $clubId);
    }

    public function loadCareer(Request $request, array $params): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $careerId = (int) $params['id'];
        $career = $this->careerRepository->findByIdAndUser($careerId, (int) $sessionUser['id']);

        if ($career === null) {
            return Response::redirect('/careers');
        }

        $_SESSION['active_career_id'] = (int) $career['id'];
        $_SESSION['active_club_id'] = (int) $career['club_id'];

        return Response::redirect('/clubs/' . (int) $career['club_id']);
    }

    public function deleteCareer(Request $request, array $params): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $careerId = (int) $params['id'];
        $this->careerRepository->deleteByIdAndUser($careerId, (int) $sessionUser['id']);

        if (isset($_SESSION['active_career_id']) && (int) $_SESSION['active_career_id'] === $careerId) {
            unset($_SESSION['active_career_id'], $_SESSION['active_club_id']);
        }

        return Response::redirect('/careers');
    }
}
