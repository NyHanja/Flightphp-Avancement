<?php

declare(strict_types=1);

$client = $client ?? [];
$orders = $orders ?? [];
$linesByOrder = $linesByOrder ?? [];
$totalsByOrder = $totalsByOrder ?? [];
$flash = $flash ?? null;

$e = static fn(?string $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fmtAr = static fn(int $amount): string => number_format($amount, 0, ',', ' ') . ' Ar';

$clientId = (int) ($client['id'] ?? 0);

$typeLabels = [
    'ecole' => 'École',
    'bureau' => 'Bureau',
    'particulier' => 'Particulier',
];

$statutLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
];

$rawType = (string) ($client['type'] ?? '');
$typeLabel = $typeLabels[$rawType] ?? $rawType;
?>

<section class="client-detail-page">
    <?php if (is_array($flash) && !empty($flash['message'])): ?>
        <div class="flash flash--<?= $e((string) ($flash['type'] ?? 'info')) ?>">
            <?= $e((string) $flash['message']) ?>
        </div>
    <?php endif; ?>

    <header class="page-header">
        <h1><?= $e((string) ($client['nom'] ?? 'Client')) ?></h1>
        <div class="header-actions">
            <a href="/clients">← Retour à la liste</a>
            <a href="/clients/<?= $clientId ?>/edit">Modifier</a>
            <form
                method="post"
                action="/clients/<?= $clientId ?>/delete"
                class="inline-form"
                onsubmit="return confirm('Confirmer la suppression de ce client ?');"
            >
                <?php if (class_exists('Csrf')): ?>
                    <input type="hidden" name="_csrf" value="<?= $e(Csrf::token()) ?>">
                <?php endif; ?>
                <button type="submit" class="btn-danger">Supprimer</button>
            </form>
        </div>
    </header>

    <div class="client-info">
        <p><strong>Type :</strong> <?= $e($typeLabel) ?></p>
        <p><strong>Téléphone :</strong> <?= !empty($client['telephone']) ? $e((string) $client['telephone']) : '—' ?></p>
        <p><strong>E-mail :</strong> <?= !empty($client['email']) ? $e((string) $client['email']) : '—' ?></p>
        <p><strong>Adresse :</strong> <?= !empty($client['adresse']) ? $e((string) $client['adresse']) : '—' ?></p>
        <p><strong>Créé le :</strong> <?= $e((string) ($client['created_at'] ?? '')) ?></p>
    </div>

    <section class="client-orders">
        <h2>Commandes du client (<?= count($orders) ?>)</h2>

        <?php if ($orders === []): ?>
            <p class="empty-state">Aucune commande enregistrée pour ce client.</p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <?php
                $orderId = (int) $order['id'];
                $lines = $linesByOrder[$orderId] ?? [];
                $total = (int) ($totalsByOrder[$orderId] ?? 0);
                $rawStatut = (string) ($order['statut'] ?? '');
                $statutLabel = $statutLabels[$rawStatut] ?? $rawStatut;
                ?>
                <article class="order-card">
                    <h3>
                        Commande #<?= $orderId ?> —
                        <span><?= $e((string) ($order['date_commande'] ?? '')) ?></span> —
                        <strong><?= $e($statutLabel) ?></strong>
                    </h3>

                    <?php if ($lines !== []): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Article</th>
                                    <th>Quantité</th>
                                    <th>Prix unitaire</th>
                                    <th>Sous-total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lines as $line): ?>
                                    <?php
                                    $qty = (int) $line['quantite'];
                                    $unitPrice = (int) $line['prix_unitaire'];
                                    $subtotal = $qty * $unitPrice;
                                    ?>
                                    <tr>
                                        <td><?= $e((string) $line['produit_nom']) ?></td>
                                        <td><?= $qty ?></td>
                                        <td><?= $e($fmtAr($unitPrice)) ?></td>
                                        <td><?= $e($fmtAr($subtotal)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <p class="order-total">
                        <strong>Total commande :</strong> <?= $e($fmtAr($total)) ?>
                    </p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</section>