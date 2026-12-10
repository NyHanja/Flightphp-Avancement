<?php

declare(strict_types=1);

final class ProductController
{
    public static function index(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $pdo = Flight::db();

        $q = new ListQuery(
            [
                'nom'       => 'p.nom',
                'categorie' => 'c.nom',
                'prix'      => 'p.prix',
                'stock'     => 'p.stock',
            ],
            'nom',
            ['category']
        );

        $repo = new ProductRepository($pdo);
        $result = $repo->search($q);

        $categoriesStmt = $pdo->query('SELECT id, nom FROM categories ORDER BY nom ASC');
        $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

        Flight::render('products/index', [
            'q'          => $q,
            'products'   => $result['rows'],
            'total'      => $result['total'],
            'categories' => $categories,
            'canWrite'   => Auth::hasRole(['gerant', 'admin']),
        ], 'content');
        Flight::render('layout', ['title' => 'Articles']);
    }

    public static function show(string $id): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $productId = (int) $id;
        $repo = new ProductRepository(Flight::db());
        $product = $repo->findById($productId);

        if ($product === null) {
            self::renderProductNotFound($productId);
            return;
        }

        Flight::render('products/show', [
            'product'  => $product,
            'canWrite' => Auth::hasRole(['gerant', 'admin']),
        ], 'content');
        Flight::render('layout', ['title' => (string) $product['nom']]);
    }

    private static function renderProductNotFound(int $productId): void
    {
        $path = '/products/' . $productId;
        Flight::response()->status(404);
        Flight::render('errors/404', ['path' => $path], 'content');
        Flight::render('layout', ['title' => '404 — Article introuvable']);
    }
}