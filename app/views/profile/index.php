<?php
// Page profil. Variables : $user (données en base), $values (saisie), $infoErrors, $pwdErrors.
?>

<?= breadcrumb(['Accueil' => '/', 'Mon profil' => null]) ?>
<h1 class="h3 mb-3">Mon profil</h1>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h2 class="h5 mb-0">Mes informations</h2></div>
      <div class="card-body">
        <p class="text-muted">
          Rôle : <strong><?= e($user['role']) ?></strong>
          (modifiable uniquement par un administrateur)
        </p>

        <form method="post" action="/profile" novalidate>
          <?= csrf_field() ?>
          <?= idempotency_field() ?>

          <div class="mb-3">
            <label for="nom" class="form-label">Nom</label>
            <input id="nom" name="nom" class="form-control <?= cls_invalid($infoErrors, 'nom') ?>" value="<?= e($values['nom'] ?? '') ?>">
            <div class="invalid-feedback"><?= e($infoErrors['nom'] ?? '') ?></div>
          </div>

          <div class="mb-3">
            <label for="prenom" class="form-label">Prénom</label>
            <input id="prenom" name="prenom" class="form-control <?= cls_invalid($infoErrors, 'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>">
            <div class="invalid-feedback"><?= e($infoErrors['prenom'] ?? '') ?></div>
          </div>

          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" class="form-control <?= cls_invalid($infoErrors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
            <div class="invalid-feedback"><?= e($infoErrors['email'] ?? '') ?></div>
            <?php if (!empty($user['pending_email'])): ?>
              <div class="form-text">En attente de confirmation : <strong><?= e($user['pending_email']) ?></strong></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label for="telephone" class="form-label">Téléphone</label>
            <input id="telephone" name="telephone" class="form-control <?= cls_invalid($infoErrors, 'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>">
            <div class="invalid-feedback"><?= e($infoErrors['telephone'] ?? '') ?></div>
          </div>

          <div class="mb-3">
            <label for="info_password" class="form-label">Mot de passe actuel</label>
            <input id="info_password" name="current_password" type="password" class="form-control <?= cls_invalid($infoErrors, 'current_password') ?>">
            <div class="form-text">Obligatoire seulement si vous changez d'email.</div>
            <div class="invalid-feedback"><?= e($infoErrors['current_password'] ?? '') ?></div>
          </div>

          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h2 class="h5 mb-0">Changer de mot de passe</h2></div>
      <div class="card-body">
        <form method="post" action="/profile/password" novalidate>
          <?= csrf_field() ?>
          <?= idempotency_field() ?>

          <div class="mb-3">
            <label for="current_password" class="form-label">Mot de passe actuel</label>
            <input id="current_password" name="current_password" type="password" class="form-control <?= cls_invalid($pwdErrors, 'current_password') ?>">
            <div class="invalid-feedback"><?= e($pwdErrors['current_password'] ?? '') ?></div>
          </div>

          <div class="mb-3">
            <label for="new_password" class="form-label">Nouveau mot de passe</label>
            <input id="new_password" name="new_password" type="password" class="form-control <?= cls_invalid($pwdErrors, 'new_password') ?>">
            <div class="invalid-feedback"><?= e($pwdErrors['new_password'] ?? '') ?></div>
          </div>

          <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirmation</label>
            <input id="confirm_password" name="confirm_password" type="password" class="form-control <?= cls_invalid($pwdErrors, 'confirm_password') ?>">
            <div class="invalid-feedback"><?= e($pwdErrors['confirm_password'] ?? '') ?></div>
          </div>

          <button type="submit" class="btn btn-primary">Changer le mot de passe</button>
        </form>
      </div>
    </div>
  </div>
</div>