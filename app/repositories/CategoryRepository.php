<?php

declare(strict_types=1);

final class CategoryRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allWithProductCount(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                c.id,
                c.nom,
                COUNT(p.id) AS nb_produits
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
             GROUP BY c.id, c.nom
             ORDER BY c.nom ASC, c.id ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nom FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function nameExists(string $nom, ?int $ignoreId = null): bool
    {
        if ($ignoreId !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM categories WHERE LOWER(nom) = LOWER(:nom) AND id != :id LIMIT 1'
            );
            $stmt->execute([
                ':nom' => $nom,
                ':id'  => $ignoreId,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM categories WHERE LOWER(nom) = LOWER(:nom) LIMIT 1'
            );
            $stmt->execute([':nom' => $nom]);
        }

        return (bool) $stmt->fetchColumn();
    }

    public function create(string $nom): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO categories (nom) VALUES (:nom)');
        $stmt->execute([':nom' => $nom]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $nom): bool
    {
        $stmt = $this->pdo->prepare('UPDATE categories SET nom = :nom WHERE id = :id');
        $stmt->execute([
            ':id'  => $id,
            ':nom' => $nom,
        ]);

        return $stmt->rowCount() > 0;
    }
}