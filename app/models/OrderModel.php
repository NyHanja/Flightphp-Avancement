<?php

declare(strict_types=1);

final class OrderModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeCustomers(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, nom, type
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY nom ASC, id ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeProducts(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                p.id,
                p.nom,
                p.prix,
                p.stock,
                c.nom AS categorie_nom
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL
             ORDER BY p.nom ASC, p.id ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function customerExists(int $customerId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM customers WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([':id' => $customerId]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Crée une commande en brouillon (`draft`) avec ses lignes et calcule le total côté serveur.
     *
     * @param array<int, array{product_id: int, quantite: int}> $lines
     */
    public function createWithLines(int $customerId, int $userId, array $lines): int
    {
        $this->pdo->beginTransaction();

        try {
            $productStmt = $this->pdo->prepare(
                'SELECT id, prix, stock
                 FROM products
                 WHERE id = :id AND deleted_at IS NULL
                 LIMIT 1'
            );

            $resolvedLines = [];
            $total = 0;

            foreach ($lines as $line) {
                $productStmt->execute([':id' => $line['product_id']]);
                $product = $productStmt->fetch(PDO::FETCH_ASSOC);

                if ($product === false) {
                    throw new RuntimeException('Article introuvable ou indisponible.');
                }

                $unitPrice = (int) $product['prix'];
                $quantite = (int) $line['quantite'];
                $lineTotal = $unitPrice * $quantite;
                $total += $lineTotal;

                $resolvedLines[] = [
                    'product_id' => (int) $product['id'],
                    'quantite'   => $quantite,
                    'prix_unitaire' => $unitPrice,
                ];
            }

            $orderStmt = $this->pdo->prepare(
                'INSERT INTO orders (customer_id, user_id, statut, total, date_commande)
                 VALUES (:customer_id, :user_id, :statut, :total, datetime(\'now\'))'
            );
            $orderStmt->execute([
                ':customer_id' => $customerId,
                ':user_id'     => $userId,
                ':statut'      => 'draft',
                ':total'       => $total,
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            $lineStmt = $this->pdo->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire)
                 VALUES (:order_id, :product_id, :quantite, :prix_unitaire)'
            );

            foreach ($resolvedLines as $resolved) {
                $lineStmt->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $resolved['product_id'],
                    ':quantite'   => $resolved['quantite'],
                    ':prix_unitaire' => $resolved['prix_unitaire'],
                ]);
            }

            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Liste paginée, triée et filtrée des commandes avec le client et le vendeur (une seule requête JOIN).
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function search(ListQuery $q): array
    {
        $where = [];
        $params = [];

        if ($q->search !== '') {
            $where[] = '(c.nom LIKE :search OR u.nom LIKE :search OR u.prenom LIKE :search OR CAST(o.id AS TEXT) LIKE :search)';
            $params[':search'] = '%' . $q->search . '%';
        }

        $statut = $q->filter('statut');
        $allowedStatutes = ['draft', 'validated', 'delivered', 'cancelled'];
        if ($statut !== null && in_array($statut, $allowedStatutes, true)) {
            $where[] = 'o.statut = :statut';
            $params[':statut'] = $statut;
        }

        $date = $q->filter('date');
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where[] = 'date(o.date_commande) = :created_date';
            $params[':created_date'] = $date;
        }

        $sqlWhere = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             INNER JOIN users u ON u.id = o.user_id
             $sqlWhere"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    o.id,
                    o.customer_id,
                    o.user_id,
                    o.statut,
                    o.total,
                    o.date_commande,
                    c.nom AS customer_nom,
                    u.prenom AS user_prenom,
                    u.nom AS user_nom
                FROM orders o
                INNER JOIN customers c ON c.id = o.customer_id
                INNER JOIN users u ON u.id = o.user_id
                $sqlWhere
                ORDER BY {$q->orderBy()}, o.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $q->limit(), PDO::PARAM_INT);
        $stmt->bindValue(':offset', $q->offset(), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * Récupère une commande avec les infos client et vendeur, ou null si introuvable.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                o.id,
                o.customer_id,
                o.user_id,
                o.statut,
                o.total,
                o.date_commande,
                c.nom AS customer_nom,
                c.telephone AS customer_telephone,
                c.email AS customer_email,
                u.prenom AS user_prenom,
                u.nom AS user_nom
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    /**
     * Récupère les lignes d'une commande avec le nom de l'article et de sa catégorie (sans N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLines(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                ol.id,
                ol.order_id,
                ol.product_id,
                ol.quantite,
                ol.prix_unitaire,
                (ol.quantite * ol.prix_unitaire) AS line_total,
                p.nom AS product_nom,
                p.deleted_at AS product_deleted_at,
                cat.nom AS categorie_nom
             FROM order_lines ol
             INNER JOIN products p ON p.id = ol.product_id
             INNER JOIN categories cat ON cat.id = p.category_id
             WHERE ol.order_id = :order_id
             ORDER BY ol.id ASC'
        );
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Recalcule et met à jour orders.total à partir des lignes en base.
     */
    public function recalculateTotal(int $orderId): int
    {
        $sumStmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
             FROM order_lines
             WHERE order_id = :order_id'
        );
        $sumStmt->execute([':order_id' => $orderId]);
        $total = (int) $sumStmt->fetchColumn();

        $updStmt = $this->pdo->prepare(
            'UPDATE orders SET total = :total WHERE id = :id'
        );
        $updStmt->execute([
            ':total' => $total,
            ':id'    => $orderId,
        ]);

        return $total;
    }

    /**
     * Ajoute une ligne à une commande (cumule si l'article est déjà présent) et recalcule le total.
     */
    public function addLine(int $orderId, int $productId, int $quantite): void
    {
        $this->pdo->beginTransaction();

        try {
            $prodStmt = $this->pdo->prepare(
                'SELECT id, prix
                 FROM products
                 WHERE id = :id AND deleted_at IS NULL
                 LIMIT 1'
            );
            $prodStmt->execute([':id' => $productId]);
            $product = $prodStmt->fetch(PDO::FETCH_ASSOC);

            if ($product === false) {
                throw new RuntimeException('Article introuvable ou supprimé.');
            }

            $unitPrice = (int) $product['prix'];

            $existingStmt = $this->pdo->prepare(
                'SELECT id, quantite
                 FROM order_lines
                 WHERE order_id = :order_id AND product_id = :product_id
                 LIMIT 1'
            );
            $existingStmt->execute([
                ':order_id'   => $orderId,
                ':product_id' => $productId,
            ]);
            $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing !== false) {
                $newQty = (int) $existing['quantite'] + $quantite;
                $updLine = $this->pdo->prepare(
                    'UPDATE order_lines
                     SET quantite = :quantite, prix_unitaire = :prix_unitaire
                     WHERE id = :id AND order_id = :order_id'
                );
                $updLine->execute([
                    ':quantite'   => $newQty,
                    ':prix_unitaire' => $unitPrice,
                    ':id'         => (int) $existing['id'],
                    ':order_id'   => $orderId,
                ]);
            } else {
                $insLine = $this->pdo->prepare(
                    'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire)
                     VALUES (:order_id, :product_id, :quantite, :prix_unitaire)'
                );
                $insLine->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $productId,
                    ':quantite'   => $quantite,
                    ':prix_unitaire' => $unitPrice,
                ]);
            }

            $this->recalculateTotal($orderId);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Modifie la quantité d'une ligne et recalcule le total.
     */
    public function updateLineQuantite(int $orderId, int $lineId, int $quantite): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE order_lines
                 SET quantite = :quantite
                 WHERE id = :line_id AND order_id = :order_id'
            );
            $stmt->execute([
                ':quantite' => $quantite,
                ':line_id'  => $lineId,
                ':order_id' => $orderId,
            ]);

            if ($stmt->rowCount() === 0) {
                $this->pdo->rollBack();
                return false;
            }

            $this->recalculateTotal($orderId);
            $this->pdo->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Supprime une ligne d'une commande et recalcule le total.
     */
    public function deleteLine(int $orderId, int $lineId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'DELETE FROM order_lines
                 WHERE id = :line_id AND order_id = :order_id'
            );
            $stmt->execute([
                ':line_id'  => $lineId,
                ':order_id' => $orderId,
            ]);

            if ($stmt->rowCount() === 0) {
                $this->pdo->rollBack();
                return false;
            }

            $this->recalculateTotal($orderId);
            $this->pdo->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Met à jour le statut d'une commande.
     */
    public function updateStatut(int $orderId, string $newStatut): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE orders SET statut = :statut WHERE id = :id'
        );
        $stmt->execute([
            ':statut' => $newStatut,
            ':id'     => $orderId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /* ---------- Transitions de statut autorisées ---------- */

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

        /** Liste des commandes au format de l'API v1 : id, client, montant, statut, date_cmd. */
    public function lister(): array
    {
        $stmt = $this->pdo->query(
            "SELECT o.id,
                    c.nom AS client,
                    o.total AS montant,
                    o.statut,
                    date(o.date_commande) AS date_cmd
               FROM orders o
              INNER JOIN customers c ON c.id = o.customer_id
              ORDER BY o.id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Une commande au format de l'API v1, ou null si elle n'existe pas. */
    public function trouver(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.id,
                    c.nom AS client,
                    o.total AS montant,
                    o.statut,
                    date(o.date_commande) AS date_cmd
               FROM orders o
              INNER JOIN customers c ON  c.id = o.customer_id
              WHERE o.id = ?"
        );
        $stmt->execute([$id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        return $commande? $commande : null;
    }
}
