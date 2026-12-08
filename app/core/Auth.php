<?php

/**
 * VERSION PROVISOIRE : le membre 2 la remplacera à l'étape 7.
 * Le membre 1 peut déjà appeler ces fonctions : elles ne bloquent rien pour l'instant.
 */
class Auth
{
    /** Renvoie l'utilisateur connecté (tableau) ou null. */
    public static function user(): ?array
    {
        // TODO membre 2 : lire l'utilisateur dans $_SESSION
        return null;
    }

    /**
     * Bloque l'accès si l'utilisateur n'a pas un des rôles donnés.
     * Exemple : Auth::requireRole(['gerant', 'admin']);
     * Rôles possibles : 'vendeur', 'gerant', 'admin'.
     */
    public static function requireRole(array $roles): void
    {
        // TODO membre 2 : rediriger vers /login si non connecté,
        // afficher une page 403 si le rôle ne fait pas partie de $roles.
    }
}