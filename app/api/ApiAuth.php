<?php
class ApiAuth
{
    public static function check(): void
    {
        $file = __DIR__ . '/../config.local.php';
        $config = is_file($file) ? require $file : [];
        $expected = (string)($config['api']['key'] ?? '');
        $sent = (string)($_SERVER['HTTP_X_API_KEY'] ?? '');

        if ($expected === '' || $expected === 'CHANGE_ME_LOCAL_API_KEY' || !hash_equals($expected, $sent)) {
            Reponse::erreur("Clé d'API absente ou invalide", 401);
        }
    }
}