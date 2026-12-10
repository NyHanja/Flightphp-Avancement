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

        Flight::render('products/index', [
            'q'          => $q,
            'products'   => $result['rows'],
            'total'      => $result['total'],
            'categories' => $repo->allCategories(),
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
            self::renderNotFound($productId);
            return;
        }

        Flight::render('products/show', [
            'product'  => $product,
            'canWrite' => Auth::hasRole(['gerant', 'admin']),
        ], 'content');
        Flight::render('layout', ['title' => (string) $product['nom']]);
    }

    public static function createForm(): void
    {
        Auth::requireRole(['gerant', 'admin']);

        $repo = new ProductRepository(Flight::db());
        $categories = $repo->allCategories();
        $defaultCategoryId = $categories !== [] ? (int) $categories[0]['id'] : 0;

        Flight::render('products/form', [
            'product'    => [
                'nom'         => '',
                'category_id' => $defaultCategoryId,
                'prix'        => '',
                'stock'       => '0',
                'stock_min'   => '0',
            ],
            'categories' => $categories,
            'errors'     => [],
            'isEdit'     => false,
        ], 'content');
        Flight::render('layout', ['title' => 'Nouvel article']);
    }

    public static function store(): void
    {
        Auth::requireRole(['gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $repo = new ProductRepository(Flight::db());
        $validation = self::validateInput(self::postData(), $repo);
        $data = $validation['data'];
        $errors = $validation['errors'];

        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger les erreurs du formulaire.');
            }

            Flight::render('products/form', [
                'product'    => $data,
                'categories' => $repo->allCategories(),
                'errors'     => $errors,
                'isEdit'     => false,
            ], 'content');
            Flight::render('layout', ['title' => 'Nouvel article']);
            return;
        }

        $newId = $repo->create($data);

        if (class_exists('Flash')) {
            Flash::set('success', "L'article a bien été créé.");
        }

        Flight::redirect('/products/' . $newId);
    }

    public static function editForm(string $id): void
    {
        Auth::requireRole(['gerant', 'admin']);

        $productId = (int) $id;
        $repo = new ProductRepository(Flight::db());
        $product = $repo->findById($productId);

        if ($product === null) {
            self::renderNotFound($productId);
            return;
        }

        Flight::render('products/form', [
            'product'    => $product,
            'categories' => $repo->allCategories(),
            'errors'     => [],
            'isEdit'     => true,
        ], 'content');
        Flight::render('layout', ['title' => 'Modifier un article']);
    }

    public static function update(string $id): void
    {
        Auth::requireRole(['gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $productId = (int) $id;
        $repo = new ProductRepository(Flight::db());
        $existing = $repo->findById($productId);

        if ($existing === null) {
            self::renderNotFound($productId);
            return;
        }

        $validation = self::validateInput(self::postData(), $repo);
        $data = $validation['data'];
        $errors = $validation['errors'];

        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger les erreurs du formulaire.');
            }

            Flight::render('products/form', [
                'product'    => array_merge($data, ['id' => $productId]),
                'categories' => $repo->allCategories(),
                'errors'     => $errors,
                'isEdit'     => true,
            ], 'content');
            Flight::render('layout', ['title' => 'Modifier un article']);
            return;
        }

        $repo->update($productId, $data);

        if (class_exists('Flash')) {
            Flash::set('success', "L'article a bien été mis à jour.");
        }

        Flight::redirect('/products/' . $productId);
    }

    /**
     * @return array<string, mixed>
     */
    private static function postData(): array
    {
        $raw = Flight::request()->data->getData();

        return is_array($raw) ? $raw : $_POST;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *   data: array{nom: string, category_id: int, prix: int, stock: int, stock_min: int},
     *   errors: array<string, string>
     * }
     */
    private static function validateInput(array $input, ProductRepository $repo): array
    {
        $nom = trim((string) ($input['nom'] ?? ''));
        $rawCategory = trim((string) ($input['category_id'] ?? ''));
        $rawPrix = trim((string) ($input['prix'] ?? ''));
        $rawStock = trim((string) ($input['stock'] ?? ''));
        $rawStockMin = trim((string) ($input['stock_min'] ?? '0'));

        $errors = [];

        if ($nom === '') {
            $errors['nom'] = "Le nom de l'article est obligatoire.";
        } elseif (mb_strlen($nom) > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        $categoryId = ctype_digit($rawCategory) ? (int) $rawCategory : 0;
        if ($categoryId <= 0 || !$repo->categoryExists($categoryId)) {
            $errors['category_id'] = 'Veuillez sélectionner une catégorie existante.';
        }

        $prixValid = filter_var($rawPrix, FILTER_VALIDATE_INT);
        $prix = $prixValid !== false ? (int) $prixValid : 0;
        if ($prixValid === false || $prix <= 0) {
            $errors['prix'] = 'Le prix doit être un entier strictement positif (en Ar).';
        }

        $stockValid = filter_var($rawStock, FILTER_VALIDATE_INT);
        $stock = $stockValid !== false ? (int) $stockValid : 0;
        if ($stockValid === false || $stock < 0) {
            $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
        }

        $stockMinValid = filter_var($rawStockMin, FILTER_VALIDATE_INT);
        $stockMin = $stockMinValid !== false ? (int) $stockMinValid : 0;
        if ($stockMinValid === false || $stockMin < 0) {
            $errors['stock_min'] = "Le seuil d'alerte doit être un entier positif ou nul.";
        }

        return [
            'data' => [
                'nom'         => $nom,
                'category_id' => $categoryId,
                'prix'        => $prix,
                'stock'       => $stock,
                'stock_min'   => $stockMin,
            ],
            'errors' => $errors,
        ];
    }

    private static function renderNotFound(int $productId): void
    {
        $path = '/products/' . $productId;
        Flight::response()->status(404);
        Flight::render('errors/404', ['path' => $path], 'content');
        Flight::render('layout', ['title' => '404 — Article introuvable']);
    }
}