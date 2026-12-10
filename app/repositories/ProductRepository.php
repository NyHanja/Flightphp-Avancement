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

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $categoryId]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, nom FROM categories ORDER BY nom ASC, id ASC');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{nom: string, category_id: int, prix: int, stock: int, stock_min: int} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, nom, prix, stock, stock_min, deleted_at)
             VALUES (:category_id, :nom, :prix, :stock, :stock_min, NULL)'
        );
        $stmt->execute([
            ':category_id' => $data['category_id'],
            ':nom'         => $data['nom'],
            ':prix'        => $data['prix'],
            ':stock'       => $data['stock'],
            ':stock_min'   => $data['stock_min'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array{nom: string, category_id: int, prix: int, stock: int, stock_min: int} $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 nom = :nom,
                 prix = :prix,
                 stock = :stock,
                 stock_min = :stock_min
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':id'          => $id,
            ':category_id' => $data['category_id'],
            ':nom'         => $data['nom'],
            ':prix'        => $data['prix'],
            ':stock'       => $data['stock'],
            ':stock_min'   => $data['stock_min'],
        ]);

        return $stmt->rowCount() > 0;
    }
}