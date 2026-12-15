<?php

declare(strict_types=1);

final class CategoryController
{
    public static function index(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $model = new CategoryModel(Flight::db());

        Flight::render('categories/index', [
            'categories' => $model->allWithProductCount(),
            'canWrite'   => Auth::hasRole(['gerant', 'admin']),
            'errors'     => [],
            'formNom'    => '',
        ], 'content');
        Flight::render('layout', ['title' => 'Catégories']);
    }

    public static function store(): void
    {
        Auth::requireRole(['gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $model = new CategoryModel(Flight::db());
        $raw = Flight::request()->data->getData();
        $input = is_array($raw) ? $raw : $_POST;
        $nom = trim((string) ($input['nom'] ?? ''));

        $errors = self::validateName($nom, $model, null);
        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger le nom de la catégorie.');
            }

            Flight::render('categories/index', [
                'categories' => $model->allWithProductCount(),
                'canWrite'   => true,
                'errors'     => $errors,
                'formNom'    => $nom,
            ], 'content');
            Flight::render('layout', ['title' => 'Catégories']);
            return;
        }

        $model->create($nom);

        if (class_exists('Flash')) {
            Flash::set('success', 'La catégorie a bien été ajoutée.');
        }

        Flight::redirect('/categories');
    }

    public static function editForm(string $id): void
    {
        Auth::requireRole(['gerant', 'admin']);

        $categoryId = (int) $id;
        $model = new CategoryModel(Flight::db());
        $category = $model->findById($categoryId);

        if ($category === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['path' => '/categories/' . $categoryId . '/edit'], 'content');
            Flight::render('layout', ['title' => '404 — Catégorie introuvable']);
            return;
        }

        Flight::render('categories/edit', [
            'category' => $category,
            'errors'   => [],
        ], 'content');
        Flight::render('layout', ['title' => 'Modifier une catégorie']);
    }

    public static function update(string $id): void
    {
        Auth::requireRole(['gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $categoryId = (int) $id;
        $model = new CategoryModel(Flight::db());
        $category = $model->findById($categoryId);

        if ($category === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['path' => '/categories/' . $categoryId], 'content');
            Flight::render('layout', ['title' => '404 — Catégorie introuvable']);
            return;
        }

        $raw = Flight::request()->data->getData();
        $input = is_array($raw) ? $raw : $_POST;
        $nom = trim((string) ($input['nom'] ?? ''));

        $errors = self::validateName($nom, $model, $categoryId);
        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger le nom de la catégorie.');
            }

            Flight::render('categories/edit', [
                'category' => ['id' => $categoryId, 'nom' => $nom],
                'errors'   => $errors,
            ], 'content');
            Flight::render('layout', ['title' => 'Modifier une catégorie']);
            return;
        }

        $model->update($categoryId, $nom);

        if (class_exists('Flash')) {
            Flash::set('success', 'La catégorie a bien été modifiée.');
        }

        Flight::redirect('/categories');
    }

    /**
     * @return array<string, string>
     */
    private static function validateName(string $nom, CategoryModel $model, ?int $ignoreId): array
    {
        if ($nom === '') {
            return ['nom' => 'Le nom de la catégorie est obligatoire.'];
        }
        if (mb_strlen($nom) > 100) {
            return ['nom' => 'Le nom ne doit pas dépasser 100 caractères.'];
        }
        if ($model->nameExists($nom, $ignoreId)) {
            return ['nom' => 'Une catégorie avec ce nom existe déjà.'];
        }

        return [];
    }
}