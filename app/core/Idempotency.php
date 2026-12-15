<?php
class Idempotency
{
    public static function newKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function check(): void
    {
        if (Flight::request()->method !== 'POST') {
            return;
        }

        $key = (string)(Flight::request()->data->_idem ?? '');
        if ($key === '') {
            return;
        }

        $pdo = Flight::db();
        $pdo->exec("DELETE FROM idempotency_keys WHERE created_at < datetime('now', '-1 day')");

        try {
            $st = $pdo->prepare("INSERT INTO idempotency_keys (idem_key, user_id) VALUES (?, ?)");
            $st->execute([$key, Auth::user()['id'] ?? null]);
        } catch (PDOException $e) {
            Flash::set('success', t('Cette action a déjà été prise en compte.'));
            Flight::redirect(self::backPath());
            exit;
        }
    }

    private static function backPath(): string
    {
        $path = parse_url((string)Flight::request()->referrer, PHP_URL_PATH);
        return (is_string($path) && str_starts_with($path, '/') && !str_starts_with($path, '//')) ? $path : '/';
    }
}