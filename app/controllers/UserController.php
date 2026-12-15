<?php
class UserController {

  /** Liste des comptes (réservée à l'administrateur). */
  public static function index() {
    Auth::requireRole(['admin']);

    $q = new ListQuery(
      ['nom' => 'nom', 'email' => 'email', 'role' => 'role', 'date' => 'created_at'],
      'nom',
      ['role']
    );
    $repo   = new UserRepository(Flight::db());
    $result = $repo->search($q);

    Flight::render('users/index', [
      'q'     => $q,
      'users' => $result['rows'],
      'total' => $result['total'],
      'roles' => ['vendeur', 'gerant', 'admin'],
    ], 'content');
    Flight::render('layout', ['title' => 'Comptes']);
  }

    /** Rôles qu'un administrateur peut attribuer. */
  private const ROLES = ['vendeur', 'gerant', 'admin'];

  /** Change le rôle d'un compte (POST, réservé à l'administrateur). */
  public static function changeRole($id) {
    Auth::requireRole(['admin']);

    $id   = (int)$id;
    $role = (string)Flight::request()->data->role;
    $repo = new UserRepository(Flight::db());
    $user = $repo->findById($id);

    // Retour vers la liste avec les mêmes filtres (seulement une adresse de /users).
    $back = (string)Flight::request()->data->back;
    if (!str_starts_with($back, '/users')) {
      $back = '/users';
    }

    if ($user === null) {
      Flight::notFound();
      return;
    }
    if ($id === Auth::user()['id']) {
      // Pour ne jamais bloquer l'application sans administrateur.
      Flash::set('error', 'Vous ne pouvez pas modifier votre propre rôle.');
    } elseif (!in_array($role, self::ROLES, true)) {
      Flash::set('error', 'Ce rôle n\'existe pas.');
    } else {
      $repo->updateRole($id, $role);
      Flash::set('success', 'Rôle de ' . $user['prenom'] . ' ' . $user['nom'] . ' changé en « ' . $role . ' ».');
    }

    Flight::redirect($back);
  }
}