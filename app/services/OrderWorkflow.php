<?php

declare(strict_types=1);

final class OrderWorkflow
{
    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $user
     * @return array{ok: bool, error: ?string}
     */
    public static function validateTransition(array $order, string $nextStatus, array $user): array
    {
        $currentStatus = (string) ($order['statut'] ?? $order['status'] ?? 'draft');
        $role = (string) ($user['role'] ?? '');
        $userId = isset($user['id']) ? (int) $user['id'] : 0;
        $ownerId = isset($order['user_id']) ? (int) $order['user_id'] : 0;

        if ($nextStatus === '') {
            return ['ok' => false, 'error' => 'Statut cible manquant.'];
        }

        if ($currentStatus === 'delivered' || $currentStatus === 'cancelled') {
            return ['ok' => false, 'error' => "Le statut '{$currentStatus}' est final et ne peut plus être modifié."];
        }

        if ($currentStatus === 'draft' && $nextStatus === 'validated') {
            if (in_array($role, ['gerant', 'admin'], true) || ($role === 'vendeur' && $userId === $ownerId)) {
                return ['ok' => true, 'error' => null];
            }

            return ['ok' => false, 'error' => 'Vous ne pouvez valider que vos propres commandes brouillon.'];
        }

        if ($currentStatus === 'validated' && $nextStatus === 'delivered') {
            if (in_array($role, ['gerant', 'admin'], true)) {
                return ['ok' => true, 'error' => null];
            }

            return ['ok' => false, 'error' => 'Seul un gérant ou administrateur peut marquer une commande comme livrée.'];
        }

        if ($nextStatus === 'cancelled') {
            if (in_array($role, ['gerant', 'admin'], true)) {
                return ['ok' => true, 'error' => null];
            }

            return ['ok' => false, 'error' => 'L’annulation d’une commande est réservée au gérant ou à l’administrateur.'];
        }

        return ['ok' => false, 'error' => "Transition de statut non autorisée ({$currentStatus} -> {$nextStatus})."];
    }
}