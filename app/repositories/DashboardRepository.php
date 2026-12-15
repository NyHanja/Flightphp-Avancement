<?php

class DashboardRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  /** Date de début (AAAA-MM-JJ) d'une période de $days jours qui finit aujourd'hui. */
  public function startDate(int $days): string {
    $st = $this->pdo->prepare("SELECT date('now', ?)");
    $st->execute(['-' . ($days - 1) . ' days']);
    return (string)$st->fetchColumn();
  }

  /** Commandes passées aujourd'hui (hors annulées). */
  public function ordersToday(): int {
    return (int)$this->pdo->query(
      "SELECT COUNT(*) FROM orders
        WHERE date(date_commande) = date('now') AND statut <> 'cancelled'"
    )->fetchColumn();
  }

  /** Chiffre d'affaires et nombre de commandes vendues (validées ou livrées) depuis $start. */
  public function salesSince(string $start): array {
    $st = $this->pdo->prepare(
      "SELECT COUNT(*) AS nb, COALESCE(SUM(total), 0) AS ca
         FROM orders
        WHERE statut IN ('validated', 'delivered') AND date(date_commande) >= ?"
    );
    $st->execute([$start]);
    $row = $st->fetch();
    return ['nb' => (int)$row['nb'], 'ca' => (int)$row['ca']];
  }

  /** Commandes en attente : brouillons pas encore validés. */
  public function pendingOrders(): int {
    return (int)$this->pdo->query("SELECT COUNT(*) FROM orders WHERE statut = 'draft'")->fetchColumn();
  }

  /** Chiffre d'affaires par jour depuis $start : ['2026-12-09' => 30000, ...] (jours vides inclus à 0). */
  public function salesByDay(string $start): array {
    $st = $this->pdo->prepare(
      "SELECT date(date_commande) AS jour, SUM(total) AS ca
         FROM orders
        WHERE statut IN ('validated', 'delivered') AND date(date_commande) >= ?
        GROUP BY jour
        ORDER BY jour"
    );
    $st->execute([$start]);
    $found = $st->fetchAll(PDO::FETCH_KEY_PAIR);

    // On ajoute les jours sans vente, pour que la courbe ne saute pas de jours.
    $days  = [];
    $day   = new DateTime($start, new DateTimeZone('UTC'));
    $today = new DateTime('today', new DateTimeZone('UTC'));
    while ($day <= $today) {
      $key = $day->format('Y-m-d');
      $days[$key] = (int)($found[$key] ?? 0);
      $day->modify('+1 day');
    }
    return $days;
  }
}