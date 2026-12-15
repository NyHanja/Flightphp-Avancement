<?php

class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'             => (int)$user['id'],
            'nom'            => $user['nom'],
            'prenom'         => $user['prenom'],
            'email'          => $user['email'],
            'role'           => $user['role'],
            'email_verified' => !empty($user['email_verified_at']),
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function hasRole(array $roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    public static function requireRole(array $roles): void
    {
        $user = self::user();

        if ($user === null) {
            Flash::set('error', 'Veuillez vous connecter pour accéder à cette page.');
            Flight::redirect('/login');
            exit;
        }

        if (!in_array($user['role'], $roles, true)) {
            Flight::render('errors/403', [], 'content');
            Flight::halt(403, Flight::view()->fetch('layout', ['title' => 'Accès refusé']));
        }
    }

    public static function requireGuest(): void
    {
        if (self::user() !== null) {
            Flight::redirect('/');
            exit;
        }
    }

    public static function blockUnverifiedWrites(): void
    {
        $user = self::user();
        if ($user === null || $user['email_verified'] || Flight::request()->method !== 'POST') {
            return;
        }

        $path = strtok(Flight::request()->url, '?');
        foreach (['/logout', '/verify-email', '/profile'] as $allowed) {
            if (str_starts_with($path, $allowed)) {
                return;
            }
        }

        Flash::set('error', "Confirmez d'abord votre adresse e-mail pour pouvoir effectuer cette action.");
        Flight::redirect('/');
        exit;
    }
}