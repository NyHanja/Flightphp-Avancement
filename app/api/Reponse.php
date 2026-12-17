<?php
class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::jsonHalt(['erreur' => $message], $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
    }
}