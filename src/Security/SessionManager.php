<?php

declare(strict_types=1);

namespace App\Security;

class SessionManager
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function setUser(int $userId, string $email, string $role): void
    {
        self::regenerate();
        $_SESSION['user'] = [
            'id' => $userId,
            'email' => $email,
            'role' => $role,
        ];
    }

    /** @return array{id: int, email: string, role: string}|null */
    public static function getUser(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function isLoggedIn(): bool
    {
        return self::getUser() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::getUser();
        return $user !== null && $user['role'] === 'ADMIN';
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}