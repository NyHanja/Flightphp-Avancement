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
}