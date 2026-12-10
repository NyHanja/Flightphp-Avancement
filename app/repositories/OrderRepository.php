<?php

declare(strict_types=1);

final class OrderRepository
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
}