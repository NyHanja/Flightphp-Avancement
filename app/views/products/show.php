<?php

declare(strict_types=1);

/** @var array<string, mixed> $product */
/** @var bool $canWrite */

$product = $product ?? [];
$canWrite = !empty($canWrite);

$id = (int) ($product['id'] ?? 0);
$nom = (string) ($product['nom'] ?? '');
$categorieNom = (string) ($product['categorie_nom'] ?? '');
$prix = (int) ($product['prix'] ?? 0);
$stock = (int) ($product['stock'] ?? 0);
$stockMin = (int) ($product['stock_min'] ?? 0);
$isLowStock = $stock <= $stockMin;

$fmtAr = static fn(int $amount): string => number_format($amount, 0, ',', ' ') . ' Ar';
?>

<?php if (function_exists('breadcrumb')): ?>
  <?= breadcrumb([
    'Accueil' => '/',
    'Articles' => '/products',
    ($nom !== '' ? $nom : 'Article #' . $id) => null,
]) ?>
<?php else: ?>
    <nav aria-label="Fil d'Ariane" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/products">Articles</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($nom) ?></li>
        </ol>
    </nav>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><?= e($nom) ?></h1>
        <span class="badge text-bg-light border"><?= e($categorieNom) ?></span>
    </div>

    <div class="d-flex gap-2">
        <a href="/products" class="btn btn-outline-secondary">← Retour aux articles</a>
        <?php if ($canWrite): ?>
            <a href="/products/<?= $id ?>/edit" class="btn btn-primary">Modifier</a>
            <a href="/products/<?= $id ?>/delete" class="btn btn-outline-danger">Supprimer</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isLowStock): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2" role="status">
        <span aria-hidden="true">⚠</span>
        <span><strong>Stock bas :</strong> <?= $stock ?> unité(s) restante(s) (seuil d'alerte : <?= $stockMin ?>).</span>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4 text-muted">Référence</dt>
            <dd class="col-sm-8">#<?= $id ?></dd>

            <dt class="col-sm-4 text-muted">Nom de l'article</dt>
            <dd class="col-sm-8"><?= e($nom) ?></dd>

            <dt class="col-sm-4 text-muted">Catégorie</dt>
            <dd class="col-sm-8"><?= e($categorieNom) ?></dd>

            <dt class="col-sm-4 text-muted">Prix unitaire</dt>
            <dd class="col-sm-8 fw-semibold"><?= e($fmtAr($prix)) ?></dd>

            <dt class="col-sm-4 text-muted">Stock disponible</dt>
            <dd class="col-sm-8">
                <span class="badge <?= $isLowStock ? 'text-bg-warning' : 'text-bg-success' ?>">
                    <?= $stock ?> unité(s)
                </span>
            </dd>

            <dt class="col-sm-4 text-muted">Seuil d'alerte stock</dt>
            <dd class="col-sm-8 mb-0"><?= $stockMin ?> unité(s)</dd>
        </dl>
    </div>
</div>