<?php

declare(strict_types=1);

namespace GM;

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user_id']) && self::user() !== null;
    }

    public static function user(): ?array
    {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id < 1) {
            return null;
        }

        foreach (self::users() as $user) {
            if ((int) ($user['id'] ?? 0) === $id) {
                return $user;
            }
        }

        return null;
    }

    public static function attempt(string $username, string $password): bool
    {
        $key = mb_strtolower(trim($username));
        $attempts = $_SESSION['login_attempts'][$key] ?? ['count' => 0, 'until' => 0];
        if ((int) $attempts['count'] >= 5 && (int) $attempts['until'] > time()) {
            return false;
        }

        foreach (self::users() as $user) {
            if (mb_strtolower((string) $user['username']) === $key && password_verify($password, (string) $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                unset($_SESSION['login_attempts'][$key]);

                return true;
            }
        }

        $count = (int) $attempts['count'] + 1;
        $_SESSION['login_attempts'][$key] = [
            'count' => $count,
            'until' => $count >= 5 ? time() + 60 : 0,
        ];

        return false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function updateProfile(string $name, string $currentPassword, string $newPassword): void
    {
        $current = self::user();
        if ($current === null || !password_verify($currentPassword, (string) $current['password_hash'])) {
            throw new \RuntimeException('A senha atual nao confere.');
        }
        if (mb_strlen($name) < 2) {
            throw new \RuntimeException('Informe um nome valido.');
        }
        if ($newPassword !== '' && mb_strlen($newPassword) < 10) {
            throw new \RuntimeException('A nova senha precisa ter pelo menos 10 caracteres.');
        }

        $document = self::document();
        foreach ($document['users'] as &$user) {
            if ((int) $user['id'] !== (int) $current['id']) {
                continue;
            }
            $user['name'] = trim($name);
            if ($newPassword !== '') {
                $user['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            $user['updated_at'] = date(DATE_ATOM);
        }
        unset($user);

        self::store()->write('users.json', $document);
    }

    private static function users(): array
    {
        return self::document()['users'] ?? [];
    }

    private static function document(): array
    {
        return self::store()->read('users.json', ['users' => []]);
    }

    private static function store(): JsonStore
    {
        return new JsonStore((string) gm_config('data_path'));
    }
}
