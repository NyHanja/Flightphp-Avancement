<?php

declare(strict_types=1);

final class OrderHistoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function record(
        int $orderId,
        string $oldStatus,
        string $newStatus,
        ?int $userId
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
             VALUES (:order_id, :old_status, :new_status, :user_id, datetime('now'))"
        );

        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->bindValue(':old_status', $oldStatus, PDO::PARAM_STR);
        $stmt->bindValue(':new_status', $newStatus, PDO::PARAM_STR);
        $stmt->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                h.id,
                h.order_id,
                h.old_status,
                h.new_status,
                h.user_id,
                h.created_at,
                u.prenom AS user_prenom,
                u.nom AS user_nom,
                u.email AS user_email
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}