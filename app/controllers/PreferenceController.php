<?php
class PreferenceController {

  private const ROLES = ['vendeur', 'gerant', 'admin'];

  public static function show() {
    Auth::requireRole(self::ROLES);
    $prefs = (new PreferenceRepository(Flight::db()))->get(Auth::user()['id']);

    Flight::render('preferences/index', [
      'locales' => Lang::SUPPORTED,
      'prefs'   => $prefs,
    ], 'content');
    Flight::render('layout', ['title' => t('Préférences')]);
  }

  public static function save() {
    Auth::requireRole(self::ROLES);

    $data = Flight::request()->data;
    $locale = (string)$data->locale;
    if (!array_key_exists($locale, Lang::SUPPORTED)) {
      $locale = 'fr';
    }
    $notifications = ((string)$data->notifications === '1') ? 1 : 0;

    $userId = Auth::user()['id'];
    (new PreferenceRepository(Flight::db()))->save($userId, $locale, $notifications);
    Preferences::load($userId);

    Flash::set('success', t('Vos préférences ont été enregistrées.'));
    Flight::redirect('/preferences');
  }
}