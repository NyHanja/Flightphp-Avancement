<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header text-center"><h4>Confirmer mon adresse</h4></div>
      <div class="card-body text-center">
        <p>Vous allez confirmer l'adresse <strong><?= e($email) ?></strong>.</p>
        <form method="post" action="/verify-email/<?= e($token) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-primary" type="submit">Confirmer cette adresse</button>
        </form>
      </div>
    </div>
  </div>
</div>