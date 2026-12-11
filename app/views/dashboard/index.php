<?php
// Tableau de bord. Variables : $periods, $periode, $label, $start, $ordersToday, $pending, $ca, $nbSold, $byDay.
$ar = fn(int $n) => number_format($n, 0, ',', ' ') . ' Ar';
?>
<?= breadcrumb(['Accueil' => '/', 'Tableau de bord' => null]) ?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <h1 class="h3 mb-0">Tableau de bord</h1>

  <form method="get" action="/dashboard" class="d-flex align-items-end gap-2">
    <div>
      <label for="periode" class="form-label mb-1">Période</label>
      <select id="periode" name="periode" class="form-select" data-autosubmit>
        <?php foreach ($periods as $key => [$text, $nb]): ?>
          <option value="<?= e($key) ?>" <?= $key === $periode ? 'selected' : '' ?>><?= e($text) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript><button type="submit" class="btn btn-primary">Afficher</button></noscript>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <p class="text-muted mb-1">Commandes du jour</p>
      <p class="display-6 mb-0"><?= $ordersToday ?></p>
      <small class="text-muted">hors commandes annulées</small>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <p class="text-muted mb-1">Chiffre d'affaires · <?= e($label) ?></p>
      <p class="display-6 mb-0"><?= e($ar($ca)) ?></p>
      <small class="text-muted"><?= $nbSold ?> commande(s) validée(s) ou livrée(s) depuis le <?= e($start) ?></small>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <p class="text-muted mb-1">Commandes en attente</p>
      <p class="display-6 mb-0"><?= $pending ?></p>
      <small class="text-muted">brouillons à valider</small>
    </div></div>
  </div>
</div>

<?php if (is_file(__DIR__ . '/_alerts.php')) include __DIR__ . '/_alerts.php'; ?>

<div class="card">
  <div class="card-header"><h2 class="h5 mb-0">Évolution du chiffre d'affaires · <?= e($label) ?></h2></div>
  <div class="card-body">
    <?php if ($ca === 0): ?>
      <?= empty_state('Aucune vente validée ou livrée sur cette période.') ?>
    <?php else: ?>
      <canvas id="salesChart" height="110" role="img"
              aria-label="Courbe du chiffre d'affaires par jour, <?= e($label) ?>"></canvas>

      <details class="mt-3">
        <summary>Voir les données sous forme de tableau</summary>
        <table class="table table-sm mt-2">
          <thead><tr><th>Jour</th><th class="text-end">Chiffre d'affaires</th></tr></thead>
          <tbody>
            <?php foreach ($byDay as $day => $amount): ?>
              <tr><td><?= e($day) ?></td><td class="text-end"><?= e($ar($amount)) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </details>

      <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
      <script>
        // Données préparées par le serveur (json_encode protège contre l'injection de code).
        const salesData = <?= json_encode(['labels' => array_keys($byDay), 'values' => array_values($byDay)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        window.addEventListener('DOMContentLoaded', function () {
          new Chart(document.getElementById('salesChart'), {
            type: 'line',
            data: {
              labels: salesData.labels,
              datasets: [{
                label: "Chiffre d'affaires (Ar)",
                data: salesData.values,
                borderColor: '#1F3A6E',
                backgroundColor: 'rgba(31, 58, 110, 0.1)',
                fill: true,
                tension: 0.2
              }]
            },
            options: {
              scales: { y: { beginAtZero: true } },
              plugins: { legend: { display: false } }
            }
          });
        });
      </script>
    <?php endif; ?>
  </div>
</div>