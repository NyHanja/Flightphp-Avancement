<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $categories */
/** @var bool $canWrite */
/** @var array<string, string> $errors */
/** @var string $formNom */

$categories = $categories ?? [];
$canWrite = !empty($canWrite);
$errors = $errors ?? [];
$formNom = (string) ($formNom ?? '');
?>

<?php if (function_exists('breadcrumb')): ?>
    <?= breadcrumb([
        'Accueil' => '/',
        'Articles' => '/products',
        'Catégories' => null,
    ]) ?>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0">Catégories</h1>
    <a href="/products" class="btn btn-outline-secondary">← Retour aux articles</a>
</div>

<div class="row g-4">
    <?php if ($canWrite): ?>
        <div class="col-md-4">
            <div class="card card-body">
                <h2 class="h5 mb-3">Ajouter une catégorie</h2>
                <form method="post" action="/categories">
                    <?php if (function_exists('csrf_field')): ?>
                        <?= csrf_field() ?>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="cat-nom" class="form-label">Nom de la catégorie *</label>
                        <input
                            type="text"
                            id="cat-nom"
                            name="nom"
                            maxlength="100"
                            required
                            class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                            value="<?= e($formNom) ?>"
                        >
                        <?php if (isset($errors['nom'])): ?>
                            <div class="invalid-feedback"><?= e($errors['nom']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary" data-disable-on-submit>Ajouter</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="<?= $canWrite ? 'col-md-8' : 'col-12' ?>">
        <?php if ($categories === []): ?>
            <?php if (function_exists('empty_state')): ?>
                <?= empty_state('Aucune catégorie enregistrée pour le moment.') ?>
            <?php else: ?>
                <div class="alert alert-light border">Aucune catégorie enregistrée pour le moment.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nom</th>
                            <th class="text-end">Articles actifs</th>
                            <?php if ($canWrite): ?>
                                <th class="text-end">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <?php $catId = (int) $cat['id']; ?>
                            <tr>
                                <td class="fw-semibold"><?= e((string) $cat['nom']) ?></td>
                                <td class="text-end">
                                    <a href="/products?category=<?= $catId ?>" class="text-decoration-none">
                                        <?= (int) ($cat['nb_produits'] ?? 0) ?>
                                    </a>
                                </td>
                                <?php if ($canWrite): ?>
                                    <td class="text-end">
                                        <a href="/categories/<?= $catId ?>/edit" class="btn btn-sm btn-outline-primary">
                                            Modifier
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>