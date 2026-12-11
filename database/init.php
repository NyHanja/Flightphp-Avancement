<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/papeterie.sqlite';
$schemaPath = __DIR__ . '/schema.sql';
$seedPath = __DIR__ . '/seed.sql';

if (!is_file($schemaPath)) {
    fwrite(STDERR, "Fichier schema.sql introuvable.\n");
    exit(1);
}


if (is_file($dbPath) && !unlink($dbPath)) {
    fwrite(STDERR, "Impossible de supprimer l'ancienne base SQLite.\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec('PRAGMA foreign_keys = ON;');

$schemaSql = file_get_contents($schemaPath);
if ($schemaSql === false) {
    fwrite(STDERR, "Impossible de lire schema.sql.\n");
    exit(1);
}
$pdo->exec($schemaSql);

if (is_file($seedPath)) {
    $seedSql = file_get_contents($seedPath);
    if ($seedSql === false) {
        fwrite(STDERR, "Impossible de lire seed.sql.\n");
        exit(1);
    }
    $pdo->exec($seedSql);
}

// Migrations (modifications ajoutées après coup au schéma).
require __DIR__ . '/migrate.php';

echo "Base SQLite initialisée avec succès : {$dbPath}\n";