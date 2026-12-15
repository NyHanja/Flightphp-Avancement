<?php
class DashboardController {

  /** Périodes proposées : clé dans l'adresse => [libellé, nombre de jours]. */
  private const PERIODS = [
    'jour'    => ["Aujourd'hui", 1],
    'semaine' => ['7 derniers jours', 7],
    'mois'    => ['30 derniers jours', 30],
  ];

  public static function index() {
    Auth::requireRole(['gerant', 'admin']);

    // Période lue dans l'adresse (?periode=mois), seulement parmi les valeurs prévues.
    $periode = (string)Flight::request()->query->periode;
    if (!array_key_exists($periode, self::PERIODS)) {
      $periode = 'semaine';
    }
    [$label, $days] = self::PERIODS[$periode];

    $model  = new DashboardModel(Flight::db());
    $start = $model->startDate($days);
    $sales = $model->salesSince($start);

    Flight::render('dashboard/index', [
      'periods'     => self::PERIODS,
      'periode'     => $periode,
      'label'       => $label,
      'start'       => $start,
      'ordersToday' => $model->ordersToday(),
      'pending'     => $model->pendingOrders(),
      'ca'          => $sales['ca'],
      'nbSold'      => $sales['nb'],
      'byDay'       => $model->salesByDay($start),
    ], 'content');
    Flight::render('layout', ['title' => 'Tableau de bord']);
  }
}