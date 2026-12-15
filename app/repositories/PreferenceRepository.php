<?php
class PreferenceRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function get(int $userId): array {
    $st = $this->pdo->prepare("SELECT locale, notifications FROM user_preferences WHERE user_id = ?");
    $st->execute([$userId]);
    $row = $st->fetch();
    return $row ?: ['locale' => 'fr', 'notifications' => 1];
  }

  public function save(int $userId, string $locale, int $notifications): void {
    $st = $this->pdo->prepare(
      "INSERT INTO user_preferences (user_id, locale, notifications, updated_at)
       VALUES (?, ?, ?, datetime('now'))
       ON CONFLICT(user_id) DO UPDATE SET
         locale = excluded.locale,
         notifications = excluded.notifications,
         updated_at = excluded.updated_at"
    );
    $st->execute([$userId, $locale, $notifications]);
  }
}