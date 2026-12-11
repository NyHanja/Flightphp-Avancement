<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $customers */
/** @var array<int, array<string, mixed>> $products */
/** @var int $customerId */
/** @var array<int, array{product_id: int, quantite: int}> $lines */
/** @var array<string, mixed> $errors */

$customers = $customers ?? [];
$products = $products ?? [];
$customerId = (int) ($customerId ?? 0);
$lines = $lines !== [] ? $lines : [['product_id' => 0, 'quantite' => 1]];
$errors = $errors ?? [];
$lineErrors = $errors['lines'] ?? [];

$priceMap = [];
foreach ($products as $p) {
    $priceMap[(int) $p['id']] = (int) $p['prix'];
}
?>

<?php if (function_exists('breadcrumb')): ?>
    <?= breadcrumb([
    'Accueil' => '/',
    'Commandes' => '/orders',
    'Commande #' . (int) ($order['id'] ?? 0) => null,
]) ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Nouvelle commande</h1>
    <a href="/orders" class="btn btn-outline-secondary">← Retour aux commandes</a>
</div>

<?php if ($lineErrors !== []): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($lineErrors as $msg): ?>
                <li><?= e((string) $msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="/orders" class="card card-body" id="order-create-form">
    <?php if (function_exists('csrf_field')): ?>
        <?= csrf_field() ?>
    <?php endif; ?>

    <div class="mb-4">
        <label for="customer_id" class="form-label">Client *</label>
        <select
            id="customer_id"
            name="customer_id"
            required
            class="form-select <?= isset($errors['customer_id']) ? 'is-invalid' : '' ?>"
        >
            <option value="">— Choisir un client —</option>
            <?php foreach ($customers as $c): ?>
                <?php $cId = (int) $c['id']; ?>
                <option value="<?= $cId ?>" <?= $customerId === $cId ? 'selected' : '' ?>>
                    <?= e((string) $c['nom']) ?> (<?= e((string) ($c['type'] ?? 'client')) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['customer_id'])): ?>
            <div class="invalid-feedback"><?= e((string) $errors['customer_id']) ?></div>
        <?php endif; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0">Lignes de commande</h2>
        <button type="button" class="btn btn-sm btn-outline-primary" id="add-order-line">+ Ajouter une ligne</button>
    </div>

    <div class="table-responsive mb-3">
        <table class="table align-middle" id="order-lines-table">
            <thead class="table-light">
                <tr>
                    <th style="width: 50%;">Article</th>
                    <th style="width: 20%;">Quantité</th>
                    <th class="text-end" style="width: 20%;">Sous-total estimé</th>
                    <th class="text-end" style="width: 10%;">Action</th>
                </tr>
            </thead>
            <tbody id="order-lines-body">
                <?php foreach ($lines as $line): ?>
                    <?php
                    $selectedProdId = (int) ($line['product_id'] ?? 0);
                    $qty = max(1, (int) ($line['quantite'] ?? 1));
                    $subTotal = ($priceMap[$selectedProdId] ?? 0) * $qty;
                    ?>
                    <tr class="order-line-row">
                        <td>
                            <select name="product_id[]" class="form-select order-product-select" required>
                                <option value="" data-price="0">— Choisir un article —</option>
                                <?php foreach ($products as $p): ?>
                                    <?php
                                    $pId = (int) $p['id'];
                                    $pPrix = (int) $p['prix'];
                                    ?>
                                    <option
                                        value="<?= $pId ?>"
                                        data-price="<?= $pPrix ?>"
                                        <?= $selectedProdId === $pId ? 'selected' : '' ?>
                                    >
                                        <?= e((string) $p['nom']) ?> — <?= number_format($pPrix, 0, ',', ' ') ?> Ar (stock: <?= (int) $p['stock'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <input
                                type="number"
                                name="quantite[]"
                                min="1"
                                step="1"
                                required
                                class="form-control order-qty-input"
                                value="<?= $qty ?>"
                            >
                        </td>
                        <td class="text-end fw-semibold order-line-subtotal">
                            <?= number_format($subTotal, 0, ',', ' ') ?> Ar
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-order-line" title="Supprimer la ligne">
                                ×
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2" class="text-end">Total estimé (recalculé côté serveur) :</th>
                    <th class="text-end fs-6" id="order-estimated-total">0 Ar</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary" data-disable-on-submit>Enregistrer la commande</button>
        <a href="/orders" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('order-lines-body');
    const addBtn = document.getElementById('add-order-line');
    const totalEl = document.getElementById('order-estimated-total');

    const formatAr = (n) => new Intl.NumberFormat('fr-FR').format(Math.max(0, Math.round(n))) + ' Ar';

    const recalculate = () => {
        let grandTotal = 0;
        tbody.querySelectorAll('.order-line-row').forEach((row) => {
            const select = row.querySelector('.order-product-select');
            const qtyInput = row.querySelector('.order-qty-input');
            const subEl = row.querySelector('.order-line-subtotal');

            const opt = select?.selectedOptions?.[0];
            const price = opt ? Number(opt.dataset.price || 0) : 0;
            const qty = Math.max(0, parseInt(qtyInput?.value || '0', 10) || 0);
            const sub = price * qty;

            grandTotal += sub;
            if (subEl) {
                subEl.textContent = formatAr(sub);
            }
        });
        if (totalEl) {
            totalEl.textContent = formatAr(grandTotal);
        }
    };

    addBtn?.addEventListener('click', () => {
        const firstRow = tbody.querySelector('.order-line-row');
        if (!firstRow) return;
        const clone = firstRow.cloneNode(true);
        const select = clone.querySelector('.order-product-select');
        const qtyInput = clone.querySelector('.order-qty-input');
        if (select) select.value = '';
        if (qtyInput) qtyInput.value = '1';
        tbody.appendChild(clone);
        recalculate();
    });

    tbody?.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-order-line');
        if (!btn) return;
        const rows = tbody.querySelectorAll('.order-line-row');
        if (rows.length > 1) {
            btn.closest('.order-line-row')?.remove();
            recalculate();
        }
    });

    tbody?.addEventListener('change', recalculate);
    tbody?.addEventListener('input', recalculate);
    recalculate();
});
</script>