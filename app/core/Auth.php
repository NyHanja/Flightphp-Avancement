<?php

class Auth
{
    public static function login(array $user): void
    {

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'     => (int)$user['id'],
            'nom'    => $user['nom'],
            'prenom' => $user['prenom'],
            'email'  => $user['email'],
            'role'   => $user['role'],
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

    public static function requireRole(array $roles): void
    {
        // TODO : sera écrit dans features/roles.
    }
}