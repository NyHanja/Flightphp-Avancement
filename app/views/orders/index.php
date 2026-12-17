<?php

declare(strict_types=1);

/** @var ListQuery $q */
/** @var array<int, array<string, mixed>> $orders */
/** @var int $total */
/** @var array<string, mixed>|null $currentUser */
/** @var bool $isManager */

$orders = $orders ?? [];
$total = (int) ($total ?? 0);
$currentUser = $currentUser ?? [];
$currentUserId = (int) ($currentUser['id'] ?? 0);
$isManager = !empty($isManager);

$selectedStatus = $q->filter('status') ?? '';
$selectedDate = $q->filter('date') ?? '';

$statusLabels = [
    'draft'     => ['draft', 'text-bg-secondary'],
    'validated' => ['validated', 'text-bg-primary'],
    'delivered' => ['delivered', 'text-bg-success'],
    'cancelled' => ['cancelled', 'text-bg-danger'],
];

$fmtAr = static fn(int $amount): string => number_format($amount, 0, ',', ' ') . ' Ar';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Commandes</h1>
        <p class="text-muted mb-0"><?= $total ?> commande(s) trouvée(s)</p>
    </div>

    <a href="/orders/create" class="btn btn-primary">+ Nouvelle commande</a>
</div>

<form method="get" action="/orders" class="row g-2 align-items-end mb-4">
    <?= $q->hiddenSortFields() ?>

    <div class="col-md-4">
        <label for="order-search" class="form-label">Recherche</label>
        <input
            type="search"
            id="order-search"
            name="q"
            class="form-control"
            placeholder="N°, client ou vendeur..."
            value="<?= e($q->search) ?>"
            data-auto-submit
        >
    </div>

    <div class="col-md-3">
        <label for="order-status" class="form-label">Statut</label>
        <select id="order-status" name="status" class="form-select" data-auto-submit>
            <option value="">Tous les statuts</option>
            <?php foreach ($statusLabels as $code => [$label, $_badge]): ?>
                <option value="<?= e($code) ?>" <?= $selectedStatus === $code ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-3">
        <label for="order-date" class="form-label">Date</label>
        <input
            type="date"
            id="order-date"
            name="date"
            class="form-control"
            value="<?= e($selectedDate) ?>"
            data-auto-submit
        >
    </div>

    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary">Filtrer</button>
        <?php if ($q->isFiltered()): ?>
            <a href="/orders" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($orders === []): ?>
    <?php if (function_exists('empty_state')): ?>
        <?= empty_state(
            $q->isFiltered()
                ? 'Aucune commande ne correspond aux filtres sélectionnés.'
                : 'Aucune commande enregistrée pour le moment.',
            !$q->isFiltered() ? '/orders/create' : null,
            !$q->isFiltered() ? 'Créer une commande' : null
        ) ?>
    <?php else: ?>
        <div class="alert alert-light border text-center py-4">
            <p class="mb-2">
                <?= $q->isFiltered()
                    ? 'Aucune commande ne correspond aux filtres sélectionnés.'
                    : 'Aucune commande enregistrée pour le moment.' ?>
            </p>
            <?php if (!$q->isFiltered()): ?>
                <a href="/orders/create" class="btn btn-primary btn-sm">Créer une commande</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>N°</th>
                    <th><?= $q->sortLink('date', 'Date') ?></th>
                    <th><?= $q->sortLink('client', 'Client') ?></th>
                    <th>Vendeur</th>
                    <th><?= $q->sortLink('status', 'Statut') ?></th>
                    <th class="text-end"><?= $q->sortLink('total', 'Total') ?></th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $id = (int) $order['id'];
                    $status = (string) ($order['status'] ?? 'draft');
                    [$statusLabel, $badgeClass] = $statusLabels[$status] ?? [$status, 'text-bg-light'];
                    $ownerId = (int) ($order['user_id'] ?? 0);
                    $canOpen = $isManager || $ownerId === $currentUserId;
                    ?>
                    <tr>
                        <td class="fw-semibold">#<?= $id ?></td>
                        <td><?= e((string) ($order['date_commande'] ?? '')) ?></td>
                        <td><?= e((string) ($order['customer_nom'] ?? '')) ?></td>
                        <td><?= e(trim((string) ($order['user_prenom'] ?? '') . ' ' . (string) ($order['user_nom'] ?? ''))) ?></td>
                        <td><span class="badge <?= e($badgeClass) ?>"><?= e($statusLabel) ?></span></td>
                        <td class="text-end fw-semibold"><?= e($fmtAr((int) ($order['total'] ?? 0))) ?></td>
                        <td class="text-end">
                            <?php if ($canOpen): ?>
                                <a href="/orders/<?= $id ?>" class="btn btn-sm btn-outline-secondary">Détail</a>
                            <?php else: ?>
                                <span class="text-muted small">Autre vendeur</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $q->pagination($total) ?>
<?php endif; ?>