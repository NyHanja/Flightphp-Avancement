<?php

declare(strict_types=1);

/** @var array<string, mixed> $category */
/** @var array<string, string> $errors */

$category = $category ?? [];
$errors = $errors ?? [];

$id = (int) ($category['id'] ?? 0);
$nom = (string) ($category['nom'] ?? '');
?>

<?php if (function_exists('breadcrumb')): ?>
    <?= breadcrumb([
        ['label' => 'Articles', 'url' => '/products'],
        ['label' => 'Catégories', 'url' => '/categories'],
        ['label' => 'Modifier'],
    ]) ?>
<?php endif; ?>

<h1 class="h3 mb-4">Modifier la catégorie</h1>

<form method="post" action="/categories/<?= $id ?>" class="card card-body">
    <?php if (function_exists('csrf_field')): ?>
        <?= csrf_field() ?>
    <?php endif; ?>

    <div class="mb-3">
        <label for="cat-edit-nom" class="form-label">Nom de la catégorie *</label>
        <input
            type="text"
            id="cat-edit-nom"
            name="nom"
            maxlength="100"
            required
            class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
            value="<?= e($nom) ?>"
        >
        <?php if (isset($errors['nom'])): ?>
            <div class="invalid-feedback"><?= e($errors['nom']) ?></div>
        <?php endif; ?>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary" data-disable-on-submit>Enregistrer</button>
        <a href="/categories" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>