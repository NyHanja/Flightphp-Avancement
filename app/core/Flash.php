<?php
class Flash
{
    public static function set(string $type, string $message): void
    {
        if ($type === 'info' && !Preferences::notificationsEnabled()) {
            return;
        }
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function get(): ?array
    {
        if (empty($_SESSION['flash'])) {
            return null;
        }
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
}