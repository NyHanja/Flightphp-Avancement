<?php

declare(strict_types=1);

$clients = $clients ?? [];
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$totalItems = (int) ($totalItems ?? count($clients));
$flash = $flash ?? null;

$e = static fn(?string $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$typeLabels = [
    'ecole' => 'École',
    'bureau' => 'Bureau',
    'particulier' => 'Particulier',
];
?>

<section class="clients-index-page">
    <header class="page-header">
        <h1>Clients</h1>
        <p>Total : <?= $totalItems ?> client(s) actif(s)</p>
        <a href="/clients/create" class="btn btn-primary">+ Nouveau client</a>
    </header>

    <?php if (is_array($flash) && !empty($flash['message'])): ?>
        <div class="flash flash--<?= $e((string) ($flash['type'] ?? 'info')) ?>">
            <?= $e((string) $flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($clients === []): ?>
        <div class="empty-state">
            <p>Aucun client enregistré pour le moment.</p>
            <a href="/clients/create">Créer le premier client</a>
        </div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Téléphone</th>
                    <th>E-mail</th>
                    <th>Adresse</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                    <?php
                    $id = (int) $client['id'];
                    $rawType = (string) ($client['type'] ?? '');
                    $typeLabel = $typeLabels[$rawType] ?? $rawType;
                    ?>
                    <tr>
                        <td>
                            <a href="/clients/<?= $id ?>"><?= $e((string) $client['nom']) ?></a>
                        </td>
                        <td><?= $e($typeLabel) ?></td>
                        <td><?= $client['telephone'] !== null && $client['telephone'] !== '' ? $e((string) $client['telephone']) : '—' ?></td>
                        <td><?= $client['email'] !== null && $client['email'] !== '' ? $e((string) $client['email']) : '—' ?></td>
                        <td><?= $client['adresse'] !== null && $client['adresse'] !== '' ? $e((string) $client['adresse']) : '—' ?></td>
                        <td class="actions">
                            <a href="/clients/<?= $id ?>">Détail</a>
                            <a href="/clients/<?= $id ?>/edit">Modifier</a>
                            <form
                                method="post"
                                action="/clients/<?= $id ?>/delete"
                                class="inline-form"
                                onsubmit="return confirm('Confirmer la suppression de ce client ?');"
                            >
                                <?php if (class_exists('Csrf')): ?>
                                    <input type="hidden" name="_csrf" value="<?= $e(Csrf::token()) ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pagination des clients">
                <?php if ($page > 1): ?>
                    <a href="/clients?page=<?= $page - 1 ?>">Précédent</a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="current" aria-current="page"><?= $p ?></span>
                    <?php else: ?>
                        <a href="/clients?page=<?= $p ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="/clients?page=<?= $page + 1 ?>">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>