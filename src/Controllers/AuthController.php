<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Service\AuthService;
use App\Routing\Request;
use App\Routing\Response;
use App\Security\CsrfGuard;
use InvalidArgumentException;

class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly \App\View\ViewRenderer $view
    ) {}

    public function showLoginForm(Request $request): Response
    {
        return Response::html($this->view->render('auth/login', [
            'title' => 'Logowanie - VolleyManager',
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
        ]));
    }

    public function login(Request $request): Response
    {
        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        try {
            $this->authService->login(
                (string) $request->getBodyParam('email', ''),
                (string) $request->getBodyParam('password', '')
            );
            return Response::redirect('/');
        } catch (InvalidArgumentException $e) {
            return Response::html($this->view->render('auth/login', [
                'title' => 'Logowanie - VolleyManager',
                'csrfToken' => CsrfGuard::generateToken(),
                'error' => $e->getMessage(),
            ]), 422);
        }
    }

    public function showRegisterForm(Request $request): Response
    {
        return Response::html($this->view->render('auth/register', [
            'title' => 'Rejestracja - VolleyManager',
            'csrfToken' => CsrfGuard::generateToken(),
            'error' => null,
        ]));
    }

    public function register(Request $request): Response
    {
        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        try {
            $this->authService->register(
                (string) $request->getBodyParam('email', ''),
                (string) $request->getBodyParam('password', ''),
                (string) $request->getBodyParam('password_confirm', '')
            );
            return Response::redirect('/');
        } catch (InvalidArgumentException $e) {
            return Response::html($this->view->render('auth/register', [
                'title' => 'Rejestracja - VolleyManager',
                'csrfToken' => CsrfGuard::generateToken(),
                'error' => $e->getMessage(),
            ]), 422);
        }
    }

    public function logout(Request $request): Response
    {
        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $this->authService->logout();
        return Response::redirect('/login');
    }
}