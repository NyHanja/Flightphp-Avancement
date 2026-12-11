<?php
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header text-center"><h4>Connexion</h4></div>
      <div class="card-body">

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/login">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" class="form-control" value="<?= e($email) ?>" required autofocus>
          </div>

          <div class="mb-3">
            <label for="password" class="form-label">Mot de passe</label>
            <input id="password" name="password" type="password" class="form-control" required>
            
          </div>

          <p class="text-end small"><a href="/forgot-password">Mot de passe oublié ?</a></p>
          
          <button class="btn btn-primary w-100" type="submit">Se connecter</button>
        </form>

        <p class="text-center mt-3 mb-0">
          Pas encore de compte ? <a href="/register">S'inscrire</a>
        </p>
      </div>
    </div>
  </div>
</div>