<?= breadcrumb([t('Accueil') => '/', t('Préférences') => null]) ?>

<h1 class="h3 mb-3"><?= e(t('Préférences')) ?></h1>

<div class="card" style="max-width: 32rem">
  <div class="card-body">
    <form method="post" action="/preferences">
      <?= csrf_field() ?>
      <?= idempotency_field() ?>

      <div class="mb-3">
        <label for="locale" class="form-label"><?= e(t('Langue')) ?></label>
        <select id="locale" name="locale" class="form-select">
          <?php foreach ($locales as $code => $name): ?>
            <option value="<?= e($code) ?>" <?= $prefs['locale'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <fieldset class="mb-3">
        <legend class="form-label fs-6"><?= e(t('Notifications')) ?></legend>
        <div class="form-check">
          <input id="notifications" name="notifications" type="checkbox" value="1" class="form-check-input" <?= $prefs['notifications'] ? 'checked' : '' ?>>
          <label for="notifications" class="form-check-label"><?= e(t("Afficher les messages d'information (bienvenue, conseils)")) ?></label>
        </div>
      </fieldset>

      <button type="submit" class="btn btn-primary"><?= e(t('Enregistrer')) ?></button>
    </form>
  </div>
</div>