<?php

declare(strict_types=1);

/** @var ListQuery $q */
/** @var array<int, array<string, mixed>> $products */
/** @var int $total */
/** @var array<int, array<string, mixed>> $categories */
/** @var bool $canWrite */

$products = $products ?? [];
$total = (int) ($total ?? 0);
$categories = $categories ?? [];
$canWrite = !empty($canWrite);
$selectedCategory = $q->filter('category') ?? '';

$fmtAr = static fn(int $amount): string => number_format($amount, 0, ',', ' ') . ' Ar';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Articles</h1>
        <p class="text-muted mb-0"><?= $total ?> article(s) trouvé(s)</p>
    </div>

    <?php if ($canWrite): ?>
        <div class="d-flex gap-2">
            <a href="/categories" class="btn btn-outline-secondary">Catégories</a>
            <a href="/products/create" class="btn btn-primary">+ Nouvel article</a>
        </div>
    <?php endif; ?>
</div>

<form method="get" action="/products" class="row g-2 align-items-end mb-4">
    <?= $q->hiddenSortFields() ?>

    <div class="col-md-5">
        <label for="search-q" class="form-label">Recherche</label>
        <input
            type="search"
            id="search-q"
            name="q"
            class="form-control"
            placeholder="Nom de l'article ou de la catégorie..."
            value="<?= e($q->search) ?>"
            data-auto-submit
        >
    </div>

    <div class="col-md-4">
        <label for="filter-category" class="form-label">Catégorie</label>
        <select id="filter-category" name="category" class="form-select" data-auto-submit>
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $cat): ?>
                <?php $catId = (string) $cat['id']; ?>
                <option value="<?= e($catId) ?>" <?= $selectedCategory === $catId ? 'selected' : '' ?>>
                    <?= e((string) $cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary">Filtrer</button>
        <?php if ($q->isFiltered()): ?>
            <a href="/products" class="btn btn-outline-secondary">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($products === []): ?>
    <?php if (function_exists('empty_state')): ?>
        <?= empty_state(
            $q->isFiltered()
                ? 'Aucun article ne correspond à votre recherche ou au filtre sélectionné.'
                : 'Aucun article enregistré pour le moment.',
            $canWrite && !$q->isFiltered() ? '/products/create' : null,
            $canWrite && !$q->isFiltered() ? 'Ajouter un article' : null
        ) ?>
    <?php else: ?>
        <div class="alert alert-light border text-center py-4">
            <p class="mb-2">
                <?= $q->isFiltered()
                    ? 'Aucun article ne correspond à votre recherche ou au filtre sélectionné.'
                    : 'Aucun article enregistré pour le moment.' ?>
            </p>
            <?php if ($canWrite && !$q->isFiltered()): ?>
                <a href="/products/create" class="btn btn-primary btn-sm">Ajouter un article</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th><?= $q->sortLink('nom', 'Article') ?></th>
                    <th><?= $q->sortLink('categorie', 'Catégorie') ?></th>
                    <th class="text-end"><?= $q->sortLink('prix', 'Prix unitaire') ?></th>
                    <th class="text-end"><?= $q->sortLink('stock', 'Stock') ?></th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php
                    $id = (int) $product['id'];
                    $prix = (int) $product['prix'];
                    $stock = (int) $product['stock'];
                    $stockMin = (int) ($product['stock_min'] ?? 0);
                    $isLowStock = $stock <= $stockMin;
                    ?>
                    <tr>
                        <td>
                            <a href="/products/<?= $id ?>" class="fw-semibold text-decoration-none">
                                <?= e((string) $product['nom']) ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge text-bg-light border">
                                <?= e((string) $product['categorie_nom']) ?>
                            </span>
                        </td>
                        <td class="text-end"><?= e($fmtAr($prix)) ?></td>
                        <td class="text-end">
                            <span class="badge <?= $isLowStock ? 'text-bg-warning' : 'text-bg-success' ?>">
                                <?= $stock ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="/products/<?= $id ?>" class="btn btn-sm btn-outline-secondary">Détail</a>
                                <?php if ($canWrite): ?>
                                    <a href="/products/<?= $id ?>/edit" class="btn btn-sm btn-outline-primary">Modifier</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $q->pagination($total) ?>
<?php endif; ?>