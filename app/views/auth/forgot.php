<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header text-center"><h4>Mot de passe oublié</h4></div>
      <div class="card-body">
        <p class="text-muted">Saisissez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
        <form method="post" action="/forgot-password">
          <?= csrf_field() ?>
          <?= idempotency_field() ?>
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" class="form-control" value="<?= e($email) ?>" required autofocus>
          </div>
          <button class="btn btn-primary w-100" type="submit">Envoyer le lien</button>
        </form>
        <p class="text-center mt-3 mb-0"><a href="/login">Retour à la connexion</a></p>
      </div>
    </div>
  </div>
</div>