<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Domain\Model\User;
use App\Repositories\UserRepositoryInterface;
use App\Security\SessionManager;
use InvalidArgumentException;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function register(string $email, string $password, string $passwordConfirm): User
    {
        $email = trim(strtolower($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Podaj poprawny adres e-mail.');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Hasło musi mieć co najmniej 8 znaków.');
        }

        if ($password !== $passwordConfirm) {
            throw new InvalidArgumentException('Podane hasła nie są identyczne.');
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            throw new InvalidArgumentException('Konto o tym adresie e-mail już istnieje.');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $user = $this->userRepository->create($email, $hash, 'USER');

        SessionManager::setUser($user->getId(), $user->getEmail(), $user->getRole());

        return $user;
    }

    public function login(string $email, string $password): User
    {
        $email = trim(strtolower($email));
        $user = $this->userRepository->findByEmail($email);

        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            throw new InvalidArgumentException('Nieprawidłowy adres e-mail lub hasło.');
        }

        SessionManager::setUser($user->getId(), $user->getEmail(), $user->getRole());

        return $user;
    }

    public function logout(): void
    {
        SessionManager::destroy();
    }
}