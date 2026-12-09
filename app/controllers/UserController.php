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
}