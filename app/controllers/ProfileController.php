<?php
class ProfileController {

  /** Tous les rôles connectés ont un profil. */
  private const ROLES = ['vendeur', 'gerant', 'admin'];

  /** Affiche la page profil (avec, si besoin, la saisie et les erreurs d'un formulaire). */
  private static function render(array $data = []): void {
    $repo = new UserRepository(Flight::db());
    $user = $repo->findById(Auth::user()['id']);

    Flight::render('profile/index', $data + [
      'user'       => $user,
      'values'     => $user,
      'infoErrors' => [],
      'pwdErrors'  => [],
    ], 'content');
    Flight::render('layout', ['title' => 'Mon profil']);
  }

  public static function show() {
    Auth::requireRole(self::ROLES);
    self::render();
  }

  /** Modification du nom, du prénom, de l'email et du téléphone. */
  public static function updateInfo() {
    Auth::requireRole(self::ROLES);

    $id   = Auth::user()['id'];
    $repo = new UserRepository(Flight::db());
    $data = Flight::request()->data;

    // On ne lit QUE ces champs : un champ « role » ajouté à la main est ignoré.
    $input = [
      'nom'       => $data->nom,
      'prenom'    => $data->prenom,
      'email'     => $data->email,
      'telephone' => $data->telephone,
    ];
    $res = Validator::validateProfile($input, $repo, $id);

    // Changer d'email est sensible : on demande le mot de passe actuel.
    $current = $repo->findById($id);
    if ($res['ok'] && $res['values']['email'] !== $current['email']
        && !password_verify((string)$data->current_password, $repo->getPasswordHash($id))) {
      $res['ok'] = false;
      $res['errors']['current_password'] = "Mot de passe incorrect : il est demandé pour changer d'email.";
    }

    if (!$res['ok']) {
      self::render(['values' => $res['values'], 'infoErrors' => $res['errors']]);
      return;
    }

    $newEmail = $res['values']['email'];
    $res['values']['email'] = $current['email'];
    $repo->updateProfile($id, $res['values']);

    $message = 'Vos informations ont été mises à jour.';
    if ($newEmail !== $current['email']) {
      $repo->setPendingEmail($id, $newEmail);
      if (EmailVerificationService::sendLink($id, $res['values']['prenom'], $newEmail)) {
        $message .= ' Un lien de confirmation a été envoyé à ' . $newEmail . ' : votre adresse actuelle reste utilisée jusqu\'à la confirmation.';
      } else {
        $message .= ' Trop de demandes de confirmation : réessayez dans une heure.';
      }
    }

    Auth::login($repo->findById($id));
    Flash::set('success', $message);
    Flight::redirect('/profile');
  }

  /** Changement de mot de passe avec saisie de l'ancien. */
  public static function updatePassword() {
    Auth::requireRole(self::ROLES);

    $id   = Auth::user()['id'];
    $repo = new UserRepository(Flight::db());
    $data = Flight::request()->data;

    $input = [
      'current_password' => $data->current_password,
      'new_password'     => $data->new_password,
      'confirm_password' => $data->confirm_password,
    ];
    $res = Validator::validatePassword($input);

    if ($res['ok'] && !password_verify((string)$input['current_password'], $repo->getPasswordHash($id))) {
      $res['ok'] = false;
      $res['errors']['current_password'] = "Le mot de passe actuel est incorrect.";
    }

    if (!$res['ok']) {
      self::render(['pwdErrors' => $res['errors']]);
      return;
    }

    $repo->updatePassword($id, password_hash((string)$input['new_password'], PASSWORD_DEFAULT));
    Auth::login($repo->findById($id));   // nouvel identifiant de session après un changement sensible

    Flash::set('success', 'Votre mot de passe a été modifié.');
    Flight::redirect('/profile');
  }
}