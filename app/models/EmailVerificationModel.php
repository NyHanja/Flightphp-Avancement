<?php
class EmailVerificationModel {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function create(int $userId, string $email, string $tokenHash): void {
    $st = $this->pdo->prepare(
      "INSERT INTO email_verifications (user_id, email, token_hash, expires_at)
       VALUES (?, ?, ?, datetime('now', '+24 hours'))"
    );
    $st->execute([$userId, $email, $tokenHash]);
  }

  public function findValid(string $tokenHash) {
    $st = $this->pdo->prepare(
      "SELECT * FROM email_verifications
        WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now')"
    );
    $st->execute([$tokenHash]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public function invalidateAll(int $userId): void {
    $st = $this->pdo->prepare(
      "UPDATE email_verifications SET used_at = datetime('now')
        WHERE user_id = ? AND used_at IS NULL"
    );
    $st->execute([$userId]);
  }

  public function countLastHour(int $userId): int {
    $st = $this->pdo->prepare(
      "SELECT COUNT(*) FROM email_verifications
        WHERE user_id = ? AND created_at > datetime('now', '-1 hour')"
    );
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
  }

  /* ---------- Envoi du lien de vérification ---------- */


  public const MAX_PER_HOUR = 3;

  public static function sendLink(int $userId, string $prenom, string $email): bool {
    $model = new EmailVerificationModel(Flight::db());
    if ($model->countLastHour($userId) >= self::MAX_PER_HOUR) {
      return false;
    }

    $model->invalidateAll($userId);
    $token = bin2hex(random_bytes(32));
    $model->create($userId, $email, hash('sha256', $token));

    $config = require __DIR__ . '/../config.php';
    $link = $config['app_url'] . '/verify-email/' . $token;

    Mailer::send(
      $email,
      'Confirmez votre adresse e-mail',
      "Bonjour " . $prenom . ",\n\n"
      . "Pour confirmer votre adresse e-mail, ouvrez ce lien (valable 24 heures) :\n"
      . $link . "\n\n"
      . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message."
    );
    return true;
  }
}
