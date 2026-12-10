<?php
// Liste des comptes. Variables : $q (ListQuery), $users, $total, $roles.
?>
<?= breadcrumb(['Accueil' => '/', 'Comptes' => null]) ?>
<h1 class="h3 mb-3">Comptes</h1>

<form method="get" action="/users" class="row g-2 align-items-end mb-3" role="search">
  <div class="col-md-6">
    <label for="q" class="form-label">Rechercher</label>
    <input id="q" name="q" type="search" class="form-control" value="<?= e($q->search) ?>"
           placeholder="Nom, prénom ou email" data-search>
  </div>
  <div class="col-md-3">
    <label for="role" class="form-label">Rôle</label>
    <select id="role" name="role" class="form-select" data-autosubmit>
      <option value="">Tous</option>
      <?php foreach ($roles as $role): ?>
        <option value="<?= e($role) ?>" <?= $q->filter('role') === $role ? 'selected' : '' ?>><?= e($role) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3 d-flex gap-2">
    <?= $q->hiddenSortFields() ?>
    <button type="submit" class="btn btn-primary">Filtrer</button>
    <?php if ($q->isFiltered()): ?>
      <a href="/users" class="btn btn-outline-secondary">Effacer</a>
    <?php endif; ?>
  </div>
</form>

<?php if ($total === 0): ?>
  <?= $q->isFiltered()
        ? empty_state('Aucun compte ne correspond à votre recherche.', '/users', 'Effacer la recherche')
        : empty_state('Aucun compte pour le moment.') ?>
<?php else: ?>
  <p class="text-muted"><?= $total ?> compte(s)</p>
  <div class="table-responsive">
    <table class="table table-striped align-middle bg-white">
      <thead>
        <tr>
          <th><?= $q->sortLink('nom', 'Nom') ?></th>
          <th>Prénom</th>
          <th><?= $q->sortLink('email', 'Email') ?></th>
          <th><?= $q->sortLink('role', 'Rôle') ?></th>
          <th><?= $q->sortLink('date', 'Créé le') ?></th>
          <th>Changer le rôle</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= e($u['nom']) ?></td>
            <td><?= e($u['prenom']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['role']) ?></td>
            <td><?= e($u['created_at']) ?></td>
            <td>
              <?php if ((int)$u['id'] === Auth::user()['id']): ?>
                <span class="text-muted">(vous)</span>
              <?php else: ?>
                <form method="post" action="/users/<?= (int)$u['id'] ?>/role" class="d-flex gap-2 m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="back" value="<?= e($q->url()) ?>">
                  <label class="visually-hidden" for="role-<?= (int)$u['id'] ?>">Nouveau rôle</label>
                  <select id="role-<?= (int)$u['id'] ?>" name="role" class="form-select form-select-sm">
                    <?php foreach ($roles as $role): ?>
                      <option value="<?= e($role) ?>" <?= $u['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-outline-secondary btn-sm">Changer</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= $q->pagination($total) ?>
<?php endif; ?>