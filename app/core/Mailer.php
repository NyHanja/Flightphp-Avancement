<?php

class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        $dir  = __DIR__ . '/../../storage';
        $file = $dir . '/mail.log';

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $entry = str_repeat('=', 50) . PHP_EOL
               . 'Date    : ' . date('Y-m-d H:i:s') . PHP_EOL
               . 'À       : ' . $to . PHP_EOL
               . 'Sujet   : ' . $subject . PHP_EOL
               . PHP_EOL
               . $body . PHP_EOL
               . PHP_EOL;

        file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
    }
}