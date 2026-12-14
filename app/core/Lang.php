<?php
class Lang
{
    public const SUPPORTED = ['fr' => 'Français', 'mg' => 'Malagasy'];

    private static ?array $texts = null;

    public static function current(): string
    {
        return $_SESSION['locale'] ?? 'fr';
    }

    public static function set(string $locale): void
    {
        if (array_key_exists($locale, self::SUPPORTED)) {
            $_SESSION['locale'] = $locale;
            self::$texts = null;
        }
    }

    public static function translate(string $text): string
    {
        $locale = self::current();
        if ($locale === 'fr') {
            return $text;
        }

        if (self::$texts === null) {
            $file = __DIR__ . '/../lang/' . $locale . '.php';
            self::$texts = is_file($file) ? require $file : [];
        }

        return self::$texts[$text] ?? $text;
    }
}