<?php

declare(strict_types=1);

/** @var array<string, mixed> $product */
/** @var array<int, array<string, mixed>> $categories */
/** @var array<string, string> $errors */
/** @var bool $isEdit */

$product = $product ?? [];
$categories = $categories ?? [];
$errors = $errors ?? [];
$isEdit = !empty($isEdit);

$id = isset($product['id']) ? (int) $product['id'] : 0;
$nom = (string) ($product['nom'] ?? '');
$categoryId = (int) ($product['category_id'] ?? 0);
$prix = (string) ($product['prix'] ?? '');
$stock = (string) ($product['stock'] ?? '0');
$stockMin = (string) ($product['stock_min'] ?? '0');

$actionUrl = $isEdit ? '/products/' . $id : '/products';
$titleHeading = $isEdit ? 'Modifier un article' : 'Nouvel article';
?>

<?php if (function_exists('breadcrumb')): ?>
    <?= breadcrumb($isEdit
        ? ['Accueil' => '/', 'Articles' => '/products', ($nom !== '' ? $nom : 'Article #' . $id) => '/products/' . $id, $titleHeading => null]
        : ['Accueil' => '/', 'Articles' => '/products', $titleHeading => null]
    ) ?>
<?php endif; ?>

<h1 class="h3 mb-4"><?= e($titleHeading) ?></h1>

<form method="post" action="<?= e($actionUrl) ?>" class="card card-body">
    <?php if (function_exists('csrf_field')): ?>
        <?= csrf_field() ?>
    <?php endif; ?>

    <div class="mb-3">
        <label for="nom" class="form-label">Nom de l'article *</label>
        <input
            type="text"
            id="nom"
            name="nom"
            maxlength="150"
            required
            class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
            value="<?= e($nom) ?>"
        >
        <?php if (isset($errors['nom'])): ?>
            <div class="invalid-feedback"><?= e($errors['nom']) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="category_id" class="form-label">Catégorie *</label>
        <select
            id="category_id"
            name="category_id"
            required
            class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>"
        >
            <option value="">— Choisir une catégorie —</option>
            <?php foreach ($categories as $cat): ?>
                <?php $catId = (int) $cat['id']; ?>
                <option value="<?= $catId ?>" <?= $categoryId === $catId ? 'selected' : '' ?>>
                    <?= e((string) $cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?>
            <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label for="prix" class="form-label">Prix unitaire (Ar) *</label>
            <input
                type="number"
                id="prix"
                name="prix"
                min="1"
                step="1"
                required
                class="form-control <?= isset($errors['prix']) ? 'is-invalid' : '' ?>"
                value="<?= e($prix) ?>"
            >
            <?php if (isset($errors['prix'])): ?>
                <div class="invalid-feedback"><?= e($errors['prix']) ?></div>
            <?php endif; ?>
        </div>

        <div class="col-md-4">
            <label for="stock" class="form-label">Stock disponible *</label>
            <input
                type="number"
                id="stock"
                name="stock"
                min="0"
                step="1"
                required
                class="form-control <?= isset($errors['stock']) ? 'is-invalid' : '' ?>"
                value="<?= e($stock) ?>"
            >
            <?php if (isset($errors['stock'])): ?>
                <div class="invalid-feedback"><?= e($errors['stock']) ?></div>
            <?php endif; ?>
        </div>

        <div class="col-md-4">
            <label for="stock_min" class="form-label">Seuil d'alerte stock</label>
            <input
                type="number"
                id="stock_min"
                name="stock_min"
                min="0"
                step="1"
                class="form-control <?= isset($errors['stock_min']) ? 'is-invalid' : '' ?>"
                value="<?= e($stockMin) ?>"
            >
            <?php if (isset($errors['stock_min'])): ?>
                <div class="invalid-feedback"><?= e($errors['stock_min']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary" data-disable-on-submit>
            <?= $isEdit ? 'Enregistrer les modifications' : "Créer l'article" ?>
        </button>
        <a href="<?= $isEdit ? '/products/' . $id : '/products' ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>