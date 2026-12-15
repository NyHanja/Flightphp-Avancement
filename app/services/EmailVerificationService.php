<?php
class EmailVerificationService {

  public const MAX_PER_HOUR = 3;

  public static function sendLink(int $userId, string $prenom, string $email): bool {
    $repo = new EmailVerificationRepository(Flight::db());
    if ($repo->countLastHour($userId) >= self::MAX_PER_HOUR) {
      return false;
    }

    $repo->invalidateAll($userId);
    $token = bin2hex(random_bytes(32));
    $repo->create($userId, $email, hash('sha256', $token));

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