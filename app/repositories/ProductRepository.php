<?php

declare(strict_types=1);

final class ProductRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function search(ListQuery $q): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];

        if ($q->search !== '') {
            $where[] = '(p.nom LIKE :search OR c.nom LIKE :search)';
            $params[':search'] = '%' . $q->search . '%';
        }

        $categoryId = $q->filter('category');
        if ($categoryId !== null && ctype_digit($categoryId)) {
            $where[] = 'p.category_id = :category_id';
            $params[':category_id'] = (int) $categoryId;
        }

        $sqlWhere = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             $sqlWhere"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    p.id,
                    p.category_id,
                    p.nom,
                    p.prix,
                    p.stock,
                    p.stock_min,
                    p.deleted_at,
                    c.nom AS categorie_nom
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                $sqlWhere
                ORDER BY {$q->orderBy()}, p.id ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $q->limit(), PDO::PARAM_INT);
        $stmt->bindValue(':offset', $q->offset(), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * Retourne un produit actif avec le nom de sa catégorie, ou null s'il n'existe pas / est supprimé.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                p.id,
                p.category_id,
                p.nom,
                p.prix,
                p.stock,
                p.stock_min,
                p.deleted_at,
                c.nom AS categorie_nom
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product ?: null;
    }
}