<?php

declare(strict_types=1);

final class Audit
{
    /**
     * Enregistre une action sensible dans audit_logs.
     * Ne jamais passer de mot de passe, jeton ou empreinte dans $details.
     */
    public static function log(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $details = null
    ): void {
        try {
            $user = class_exists('Auth') ? Auth::user() : null;
            $userId = isset($user['id']) ? (int) $user['id'] : null;

            $ip = self::clientIp();

            // Nettoyage minimal : éviter tout retour à la ligne parasite dans les détails
            $cleanDetails = $details !== null ? trim(preg_replace('/\s+/', ' ', $details) ?? $details) : null;

            $repo = new AuditRepository(Flight::db());
            $repo->insert($userId, trim($action), $entity, $entityId, $cleanDetails, $ip);
        } catch (Throwable) {
            // La journalisation ne doit jamais faire planter une action métier si la table n'est pas encore migrée
        }
    }

    private static function clientIp(): string
    {
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($remoteAddr) ? substr($remoteAddr, 0, 45) : '';
    }
}