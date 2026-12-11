<?php

declare(strict_types=1);

$currentAction = is_object($q) && method_exists($q, 'filter') ? (string) ($q->filter('action') ?? '') : '';
$currentUserId = is_object($q) && method_exists($q, 'filter') ? (string) ($q->filter('user_id') ?? '') : '';
$currentDate   = is_object($q) && method_exists($q, 'filter') ? (string) ($q->filter('date') ?? '') : '';
$currentSearch = is_object($q) && property_exists($q, 'search') ? (string) $q->search : '';
$currentPage   = is_object($q) && property_exists($q, 'page') ? max(1, (int) $q->page) : 1;
$perPage       = is_object($q) && method_exists($q, 'limit') ? max(1, (int) $q->limit()) : 20;
$totalPages    = max(1, (int) ceil(((int) ($total ?? 0)) / $perPage));
$esc           = static fn ($v): string => function_exists('e') ? e((string) $v) : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$buildUrl = static function (array $overrides = []) use ($currentAction, $currentUserId, $currentDate, $currentSearch, $currentPage, $q): string {
    $params = array_filter([
        'q'       => $currentSearch,
        'action'  => $currentAction,
        'user_id' => $currentUserId,
        'date'    => $currentDate,
        'sort'    => is_object($q) && property_exists($q, 'sort') ? (string) $q->sort : '',
        'dir'     => is_object($q) && property_exists($q, 'dir') ? (string) $q->dir : '',
        'page'    => $currentPage,
    ], static fn ($v): bool => $v !== '' && $v !== null);

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    $qs = http_build_query($params);

    return '/admin/journal' . ($qs !== '' ? '?' . $qs : '');
};
?>

<div class="container py-4">
    <?php if (function_exists('breadcrumb')): ?>
        <?= breadcrumb([
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Journal des actions'],
        ]) ?>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Journal des actions sensibles</h1>
            <p class="text-muted mb-0"><?= (int) ($total ?? 0) ?> événement(s) enregistré(s)</p>
        </div>
    </div>

    <form method="get" action="/admin/journal" class="card card-body mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="filter-search" class="form-label">Recherche</label>
                <input
                    type="text"
                    id="filter-search"
                    name="q"
                    value="<?= $esc($currentSearch) ?>"
                    class="form-control"
                    placeholder="Action, entité, IP, détail..."
                >
            </div>

            <div class="col-md-3">
                <label for="filter-action" class="form-label">Action</label>
                <select id="filter-action" name="action" class="form-select">
                    <option value="">Toutes les actions</option>
                    <?php foreach (($actions ?? []) as $act): ?>
                        <option value="<?= $esc($act) ?>" <?= $currentAction === (string) $act ? 'selected' : '' ?>>
                            <?= $esc($act) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="filter-user" class="form-label">Utilisateur</label>
                <select id="filter-user" name="user_id" class="form-select">
                    <option value="">Tous les utilisateurs</option>
                    <?php foreach (($users ?? []) as $u): ?>
                        <?php
                            $uid = (string) ($u['id'] ?? '');
                            $label = trim((string) (($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')));
                            $displayUser = $label !== '' ? $label . ' (' . ($u['email'] ?? '') . ')' : (string) ($u['email'] ?? ('#' . $uid));
                        ?>
                        <option value="<?= $esc($uid) ?>" <?= $currentUserId === $uid ? 'selected' : '' ?>>
                            <?= $esc($displayUser) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="filter-date" class="form-label">Date</label>
                <input
                    type="date"
                    id="filter-date"
                    name="date"
                    value="<?= $esc($currentDate) ?>"
                    class="form-control"
                >
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="/admin/journal" class="btn btn-outline-secondary">Réinitialiser</a>
            </div>
        </div>
    </form>

    <?php if (empty($logs)): ?>
        <?php if (function_exists('empty_state')): ?>
            <?= empty_state('Aucune entrée dans le journal', 'Modifiez vos filtres ou revenez plus tard.') ?>
        <?php else: ?>
            <div class="alert alert-info">Aucune entrée trouvée dans le journal pour ces critères.</div>
        <?php endif; ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th><a href="<?= $esc($buildUrl(['sort' => 'date', 'dir' => 'desc', 'page' => 1])) ?>">Date</a></th>
                        <th><a href="<?= $esc($buildUrl(['sort' => 'action', 'dir' => 'asc', 'page' => 1])) ?>">Action</a></th>
                        <th><a href="<?= $esc($buildUrl(['sort' => 'user_id', 'dir' => 'asc', 'page' => 1])) ?>">Utilisateur</a></th>
                        <th><a href="<?= $esc($buildUrl(['sort' => 'entity', 'dir' => 'asc', 'page' => 1])) ?>">Élément</a></th>
                        <th>Détails</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $row): ?>
                        <?php
                            $fullName = trim((string) (($row['user_prenom'] ?? '') . ' ' . ($row['user_nom'] ?? '')));
                            $userLabel = $fullName !== ''
                                ? $fullName
                                : (!empty($row['user_email']) ? (string) $row['user_email'] : (isset($row['user_id']) ? 'Utilisateur #' . (int) $row['user_id'] : 'Système / Invité'));
                        ?>
                        <tr>
                            <td class="text-nowrap"><?= $esc($row['created_at'] ?? '') ?></td>
                            <td><code><?= $esc($row['action'] ?? '') ?></code></td>
                            <td><?= $esc($userLabel) ?></td>
                            <td>
                                <?php if (!empty($row['entity'])): ?>
                                    <?= $esc($row['entity']) ?><?= isset($row['entity_id']) && $row['entity_id'] !== null ? ' #' . (int) $row['entity_id'] : '' ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $esc($row['details'] ?? '—') ?></td>
                            <td class="text-nowrap"><code><?= $esc($row['ip'] ?? '') ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Pagination du journal" class="mt-3">
                <ul class="pagination">
                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $esc($buildUrl(['page' => max(1, $currentPage - 1)])) ?>">Précédent</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $esc($buildUrl(['page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $esc($buildUrl(['page' => min($totalPages, $currentPage + 1)])) ?>">Suivant</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>