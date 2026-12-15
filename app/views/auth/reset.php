<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header text-center"><h4>Nouveau mot de passe</h4></div>
      <div class="card-body">
        <form method="post" action="/reset-password/<?= e($token) ?>" novalidate>
          <?= csrf_field() ?>
          <?= idempotency_field() ?>
          <div class="mb-3">
            <label for="password" class="form-label">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" class="form-control <?= cls_invalid($errors, 'password') ?>" required autofocus>
            <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
          </div>
          <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirmation</label>
            <input id="confirm_password" name="confirm_password" type="password" class="form-control <?= cls_invalid($errors, 'confirm_password') ?>" required>
            <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? '') ?></div>
          </div>
          <button class="btn btn-primary w-100" type="submit">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>
</div>