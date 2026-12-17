<?php

declare(strict_types=1);

/** @var array<string, mixed> $order */
/** @var array<int, array<string, mixed>> $lines */
/** @var array<int, array<string, mixed>> $products */
/** @var bool $isManager */

$order = $order ?? [];
$lines = $lines ?? [];
$products = $products ?? [];
$isManager = !empty($isManager);

$id = (int) ($order['id'] ?? 0);
$statut = (string) ($order['statut'] ?? 'draft');
$total = (int) ($order['total'] ?? 0);
$isDraft = ($statut === 'draft');

$statutBadges = [
    'draft'     => ['Brouillon', 'text-bg-secondary'],
    'validated' => ['Validée', 'text-bg-primary'],
    'delivered' => ['Livrée', 'text-bg-success'],
    'cancelled' => ['Annulée', 'text-bg-danger'],
];
[$statutLabel, $badgeClass] = $statutBadges[$statut] ?? [$statut, 'text-bg-light'];

$fmtAr = static fn(int $amount): string => number_format($amount, 0, ',', ' ') . ' Ar';
?>

<?php if (function_exists('breadcrumb')): ?>
    <?= breadcrumb([
    'Accueil' => '/',
    'Commandes' => '/orders',
    'Commande #' . (int) ($order['id'] ?? 0) => null,
]) ?>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Commande #<?= $id ?></h1>
        <span class="badge <?= e($badgeClass) ?>"><?= e($statutLabel) ?></span>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="/orders" class="btn btn-outline-secondary">← Retour aux commandes</a>

        <?php if ($statut === 'draft'): ?>
            <form method="post" action="/orders/<?= $id ?>/statut" class="d-inline">
                <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field() ?>
                <?php endif; ?>
                <input type="hidden" name="statut" value="validated">
                <button type="submit" class="btn btn-primary" data-disable-on-submit>Valider</button>
            </form>
        <?php elseif ($statut === 'validated'): ?>
            <form method="post" action="/orders/<?= $id ?>/statut" class="d-inline">
                <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field() ?>
                <?php endif; ?>
                <input type="hidden" name="statut" value="delivered">
                <button type="submit" class="btn btn-success" data-disable-on-submit>Marquer livrée</button>
            </form>
        <?php endif; ?>

        <?php if ($isManager && $statut !== 'delivered' && $statut !== 'cancelled'): ?>
            <form method="post" action="/orders/<?= $id ?>/statut" class="d-inline" onsubmit="return confirm('Annuler cette commande ?');">
                <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field() ?>
                <?php endif; ?>
                <input type="hidden" name="statut" value="cancelled">
                <button type="submit" class="btn btn-outline-danger" data-disable-on-submit>Annuler la commande</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3 text-muted">Client</dt>
            <dd class="col-sm-9"><?= e((string) ($order['customer_nom'] ?? '')) ?></dd>

            <dt class="col-sm-3 text-muted">Vendeur</dt>
            <dd class="col-sm-9"><?= e(trim((string) ($order['user_prenom'] ?? '') . ' ' . (string) ($order['user_nom'] ?? ''))) ?></dd>

            <dt class="col-sm-3 text-muted">Date</dt>
            <dd class="col-sm-9"><?= e((string) ($order['date_commande'] ?? '')) ?></dd>

            <dt class="col-sm-3 text-muted">Total commande</dt>
            <dd class="col-sm-9 fw-bold fs-5 mb-0"><?= e($fmtAr($total)) ?></dd>
        </dl>
    </div>
</div>

<h2 class="h5 mb-3">Lignes de commande</h2>

<?php if ($lines === []): ?>
    <?php if (function_exists('empty_state')): ?>
        <?= empty_state('Aucune ligne sur cette commande.') ?>
    <?php else: ?>
        <div class="alert alert-light border">Aucune ligne sur cette commande.</div>
    <?php endif; ?>
<?php else: ?>
    <div class="table-responsive mb-4">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Article</th>
                    <th>Catégorie</th>
                    <th class="text-end">Prix unitaire</th>
                    <th style="width: 210px;">Quantité</th>
                    <th class="text-end">Sous-total</th>
                    <?php if ($isDraft): ?>
                        <th class="text-end">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <?php
                    $lineId = (int) $line['id'];
                    $qty = (int) $line['quantite'];
                    $unitPrice = (int) $line['prix_unitaire'];
                    $lineTotal = (int) $line['line_total'];
                    ?>
                    <tr>
                        <td class="fw-semibold"><?= e((string) $line['product_nom']) ?></td>
                        <td><span class="badge text-bg-light border"><?= e((string) $line['categorie_nom']) ?></span></td>
                        <td class="text-end"><?= e($fmtAr($unitPrice)) ?></td>
                        <td>
                            <?php if ($isDraft): ?>
                                <form method="post" action="/orders/<?= $id ?>/lines/<?= $lineId ?>/update" class="d-flex gap-1">
                                    <?php if (function_exists('csrf_field')): ?>
                                        <?= csrf_field() ?>
                                    <?php endif; ?>
                                    <input
                                        type="number"
                                        name="quantite"
                                        min="1"
                                        step="1"
                                        value="<?= $qty ?>"
                                        class="form-control form-control-sm"
                                        style="width: 85px;"
                                        required
                                    >
                                    <button type="submit" class="btn btn-sm btn-outline-primary" data-disable-on-submit>OK</button>
                                </form>
                            <?php else: ?>
                                <?= $qty ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold"><?= e($fmtAr($lineTotal)) ?></td>
                        <?php if ($isDraft): ?>
                            <td class="text-end">
                                <form method="post" action="/orders/<?= $id ?>/lines/<?= $lineId ?>/delete" class="d-inline" onsubmit="return confirm('Supprimer cette ligne ?');">
                                    <?php if (function_exists('csrf_field')): ?>
                                        <?= csrf_field() ?>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" data-disable-on-submit>Supprimer</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="<?= $isDraft ? 4 : 4 ?>" class="text-end">Total :</th>
                    <th class="text-end fs-6"><?= e($fmtAr($total)) ?></th>
                    <?php if ($isDraft): ?>
                        <th></th>
                    <?php endif; ?>
                </tr>
            </tfoot>
        </table>
    </div>
<?php endif; ?>

<?php if ($isDraft): ?>
    <div class="card card-body">
        <h3 class="h6 mb-3">Ajouter un article</h3>
        <form method="post" action="/orders/<?= $id ?>/lines" class="row g-2 align-items-end">
            <?php if (function_exists('csrf_field')): ?>
                <?= csrf_field() ?>
            <?php endif; ?>

            <div class="col-md-7">
                <label for="add-line-product" class="form-label">Article</label>
                <select id="add-line-product" name="product_id" class="form-select" required>
                    <option value="">— Choisir un article —</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>">
                            <?= e((string) $p['nom']) ?> — <?= e($fmtAr((int) $p['prix'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="add-line-qty" class="form-label">Quantité</label>
                <input type="number" id="add-line-qty" name="quantite" min="1" step="1" value="1" class="form-control" required>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100" data-disable-on-submit>Ajouter</button>
            </div>
        </form>
    </div>
<?php endif; ?>