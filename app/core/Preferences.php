<?php
class Preferences
{
    public static function load(int $userId): void
    {
        $prefs = (new PreferenceModel(Flight::db()))->get($userId);
        Lang::set($prefs['locale']);
        $_SESSION['notifications'] = (bool)$prefs['notifications'];
    }

    public static function notificationsEnabled(): bool
    {
        return $_SESSION['notifications'] ?? true;
    }
}