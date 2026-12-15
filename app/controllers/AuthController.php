<?php
class AuthController {

  private static function emptyForm(): array {
    return [
      'values' => ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''],
      'errors' => ['nom'=>'','prenom'=>'','email'=>'','password'=>'','confirm_password'=>'','telephone'=>''],
    ];
  }

  private static function renderRegister(array $data): void {
    Flight::render('auth/register', $data, 'content');
    Flight::render('layout', ['title' => 'Inscription']);
  }

  private static function readInput(): array {
    $req = Flight::request();
    return [
      'nom' => $req->data->nom,
      'prenom' => $req->data->prenom,
      'email' => $req->data->email,
      'password' => $req->data->password,
      'confirm_password' => $req->data->confirm_password,
      'telephone' => $req->data->telephone,
    ];
  }

  public static function showRegister() {
    Auth::requireGuest();
    self::renderRegister(self::emptyForm());
  }

  public static function validateRegisterAjax() {
    try {
      $model = new UserModel(Flight::db());
      $res = UserModel::validateRegister(self::readInput(), $model);

      Flight::json([
        'ok' => $res['ok'],
        'errors' => $res['errors'],
        'values' => $res['values'],
      ]);
    } catch (Throwable $e) {
      Flight::json([
        'ok' => false,
        'errors' => ['_global' => 'Erreur serveur lors de la validation.'],
        'values' => []
      ], 500);
    }
  }

  public static function postRegister() {
    Auth::requireGuest();

    $model  = new UserModel(Flight::db());
    $input = self::readInput();

    $res = UserModel::validateRegister($input, $model);

    if (!$res['ok']) {
      self::renderRegister(['values' => $res['values'], 'errors' => $res['errors']]);
      return;
    }

    $userId = (int)$model->register($res['values'], (string)$input['password']);
    EmailVerificationModel::sendLink($userId, $res['values']['prenom'], $res['values']['email']);

    Flash::set('success', 'Compte créé. Un lien de confirmation a été envoyé à votre adresse e-mail. Vous pouvez maintenant vous connecter.');
    Flight::redirect('/login');
  }

  public static function showLogin() {
    Auth::requireGuest();
    Flight::render('auth/login', ['email' => '', 'error' => ''], 'content');
    Flight::render('layout', ['title' => 'Connexion']);
  }

  public static function postLogin() {
    Auth::requireGuest();

    $req      = Flight::request();
    $email    = trim((string)$req->data->email);
    $password = (string)$req->data->password;

    $model = new UserModel(Flight::db());
    $user = $model->findByEmail($email);

    if (!$user || !password_verify($password, $user['password_hash'])) {
      Audit::log('login_failed', 'user', $user ? (int)$user['id'] : null, 'email saisi : ' . $email);
      Flight::render('auth/login', [
        'email' => $email,
        'error' => 'Email ou mot de passe incorrect.',
      ], 'content');
      Flight::render('layout', ['title' => 'Connexion']);
      return;
    }

    Auth::login($user);
    Preferences::load((int)$user['id']);
    Flash::set('info', t('Bienvenue') . ', ' . $user['prenom'] . ' !');
    Flight::redirect('/');
  }

  public static function logout() {
    Auth::logout();
    Flash::set('success', 'Vous êtes déconnecté.');
    Flight::redirect('/login');
  }
}