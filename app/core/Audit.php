<?php

/**
 * VERSION PROVISOIRE : le membre 1 l'écrira vraiment (étape 3, journal).
 * Les deux membres peuvent déjà l'appeler : pour l'instant, elle n'écrit rien.
 *
 * Actions prévues : login_failed, password_reset_requested, password_reset_done,
 * email_verified, role_changed, soft_delete, hard_delete, order_status_changed.
 *
 * Exemple : Audit::log('role_changed', 'user', 12, 'vendeur -> gerant');
 */
class Audit
{
    public static function log(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
    {
        // TODO membre 1 : insérer une ligne dans audit_logs (utilisateur connecté, IP, date).
        // Ne jamais y mettre de mot de passe ni de jeton.
    }
}