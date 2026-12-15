<?php
class EmailVerificationController {

  public static function show($token) {
    $verification = (new EmailVerificationRepository(Flight::db()))->findValid(hash('sha256', (string)$token));

    if (!$verification) {
      self::render('auth/verify_invalid', [], 'Lien expiré');
      return;
    }
    self::render('auth/verify', ['token' => $token, 'email' => $verification['email']], 'Confirmer mon adresse');
  }

  public static function confirm($token) {
    $verifications = new EmailVerificationRepository(Flight::db());
    $verification = $verifications->findValid(hash('sha256', (string)$token));

    if (!$verification) {
      self::render('auth/verify_invalid', [], 'Lien expiré');
      return;
    }

    $userId = (int)$verification['user_id'];
    $users = new UserRepository(Flight::db());

    if ($users->emailUsedByOther($verification['email'], $userId)) {
      $verifications->invalidateAll($userId);
      $users->setPendingEmail($userId, null);
      Flash::set('error', 'Cette adresse est déjà utilisée par un autre compte.');
      Flight::redirect(Auth::user() ? '/profile' : '/login');
      return;
    }

    $users->confirmEmail($userId, $verification['email']);
    $verifications->invalidateAll($userId);
    Audit::log('email_verified', 'user', $userId);

    $current = Auth::user();
    if ($current && $current['id'] === $userId) {
      Auth::login($users->findById($userId));
    }

    Flash::set('success', 'Votre adresse e-mail est confirmée.');
    Flight::redirect($current ? '/' : '/login');
  }

  public static function resend() {
    Auth::requireRole(['vendeur', 'gerant', 'admin']);
    $user = (new UserRepository(Flight::db()))->findById(Auth::user()['id']);

    if ($user['email_verified_at'] !== null && $user['pending_email'] === null) {
      Flash::set('success', 'Votre adresse e-mail est déjà confirmée.');
      Flight::redirect('/');
      return;
    }

    $email = $user['pending_email'] ?? $user['email'];
    if (EmailVerificationService::sendLink((int)$user['id'], $user['prenom'], $email)) {
      Flash::set('success', 'Un nouveau lien de confirmation a été envoyé à ' . $email . '.');
    } else {
      Flash::set('error', 'Trop de demandes. Réessayez dans une heure.');
    }
    Flight::redirect('/');
  }

  private static function render(string $view, array $data, string $title): void {
    Flight::render($view, $data, 'content');
    Flight::render('layout', ['title' => $title]);
  }
}