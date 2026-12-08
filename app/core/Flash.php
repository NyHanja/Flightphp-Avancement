<?php

/**
 * VERSION PROVISOIRE : le membre 2 la complétera à l'étape 8.
 * Un message « flash » s'affiche une seule fois, sur la page suivante.
 * Exemple : Flash::set('success', 'Client créé.');
 */
class Flash
{
    public static function set(string $type, string $message): void
    {
        // TODO membre 2 : stocker le message dans $_SESSION
    }

    /** Renvoie ['type' => ..., 'message' => ...] ou null, puis l'efface. */
    public static function get(): ?array
    {
        // TODO membre 2 : lire puis supprimer le message de $_SESSION
        return null;
    }
}