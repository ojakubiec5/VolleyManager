<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepositoryInterface;
use App\Routing\Request;
use App\Routing\Response;
use App\Security\CsrfGuard;
use App\Security\FileUploadService;
use App\Security\SessionManager;
use App\View\ViewRenderer;
use InvalidArgumentException;
use RuntimeException;

class ProfileController
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly FileUploadService $uploadService,
        private readonly ViewRenderer $view
    ) {}

    public function show(Request $request): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::redirect('/login');
        }

        $user = $this->userRepository->findByEmail($sessionUser['email']);

        return Response::html($this->view->render('profile/index', [
            'title' => 'Profil Menedżera - VolleyManager',
            'user' => $user,
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
            'success' => null,
        ]));
    }

    public function uploadAvatar(Request $request): Response
    {
        $sessionUser = SessionManager::getUser();
        if ($sessionUser === null) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $error = null;
        $success = null;

        try {
            $avatarPath = $this->uploadService->uploadImage($_FILES['avatar'] ?? []);
            $this->userRepository->updateAvatarPath($sessionUser['id'], $avatarPath);
            $success = 'Zdjęcie profilowe zostało pomyślnie zaktualizowane.';
        } catch (InvalidArgumentException | RuntimeException $e) {
            $error = $e->getMessage();
        }

        $user = $this->userRepository->findByEmail($sessionUser['email']);

        return Response::html($this->view->render('profile/index', [
            'title' => 'Profil Menedżera - VolleyManager',
            'user' => $user,
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => $error,
            'success' => $success,
        ]), $error !== null ? 422 : 200);
    }
}
