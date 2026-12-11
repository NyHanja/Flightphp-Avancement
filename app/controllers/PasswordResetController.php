<?php
class PasswordResetController {

  private const MAX_PER_HOUR = 3;
  private const GENERIC_MESSAGE = "Si un compte existe avec cette adresse, un lien de réinitialisation vient d'être envoyé. Il est valable 30 minutes.";

  public static function showForgot() {
    Auth::requireGuest();
    self::render('auth/forgot', ['email' => ''], 'Mot de passe oublié');
  }

  public static function postForgot() {
    Auth::requireGuest();

    $email = trim((string)Flight::request()->data->email);
    $users = new UserRepository(Flight::db());
    $resets = new PasswordResetRepository(Flight::db());
    $user = $users->findByEmail($email);

    if ($user && $resets->countLastHour((int)$user['id']) < self::MAX_PER_HOUR) {
      $token = bin2hex(random_bytes(32));
      $resets->create((int)$user['id'], hash('sha256', $token));

      $config = require __DIR__ . '/../config.php';
      $link = $config['app_url'] . '/reset-password/' . $token;

      Mailer::send(
        $user['email'],
        'Réinitialisation de votre mot de passe',
        "Bonjour " . $user['prenom'] . ",\n\n"
        . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 30 minutes) :\n"
        . $link . "\n\n"
        . "Si vous n'avez rien demandé, ignorez ce message."
      );
      Audit::log('password_reset_requested', 'user', (int)$user['id']);
    }

    Flash::set('success', self::GENERIC_MESSAGE);
    Flight::redirect('/login');
  }

  public static function showReset($token) {
    Auth::requireGuest();
    $reset = (new PasswordResetRepository(Flight::db()))->findValid(hash('sha256', (string)$token));

    if (!$reset) {
      self::render('auth/reset_invalid', [], 'Lien expiré');
      return;
    }
    self::render('auth/reset', ['token' => $token, 'errors' => []], 'Nouveau mot de passe');
  }

  public static function postReset($token) {
    Auth::requireGuest();
    $resets = new PasswordResetRepository(Flight::db());
    $reset = $resets->findValid(hash('sha256', (string)$token));

    if (!$reset) {
      self::render('auth/reset_invalid', [], 'Lien expiré');
      return;
    }

    $data = Flight::request()->data;
    $password = (string)$data->password;
    $confirm = (string)$data->confirm_password;
    $errors = ['password' => '', 'confirm_password' => ''];

    if (strlen($password) < 8) $errors['password'] = "Le mot de passe doit contenir au moins 8 caractères.";
    if ($confirm !== $password) $errors['confirm_password'] = "Les mots de passe ne correspondent pas.";

    if ($errors['password'] !== '' || $errors['confirm_password'] !== '') {
      self::render('auth/reset', ['token' => $token, 'errors' => $errors], 'Nouveau mot de passe');
      return;
    }

    $userId = (int)$reset['user_id'];
    (new UserRepository(Flight::db()))->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
    $resets->invalidateAll($userId);
    Audit::log('password_reset_done', 'user', $userId);

    Flash::set('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
    Flight::redirect('/login');
  }

  private static function render(string $view, array $data, string $title): void {
    Flight::render($view, $data, 'content');
    Flight::render('layout', ['title' => $title]);
  }
}