<?php

/**
 * Protection CSRF : chaque formulaire POST envoie un jeton secret lié à la session.
 * Un site pirate ne connaît pas ce jeton, donc il ne peut pas faire agir l'utilisateur à sa place.
 */
class Csrf
{
    /** Jeton de la session (créé au premier besoin). */
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** Vérifie le jeton de toute requête POST ; sinon page 403 et arrêt. */
    public static function check(): void
    {
        if (Flight::request()->method !== 'POST') {
            return;
        }

        $sent = (string)(Flight::request()->data->_csrf ?? '');

        if ($sent === '' || !hash_equals(self::token(), $sent)) {
            Flight::render('errors/csrf', [], 'content');
            Flight::halt(403, Flight::view()->fetch('layout', ['title' => 'Formulaire expiré']));
        }
    }
}