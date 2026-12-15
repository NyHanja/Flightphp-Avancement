<?php
// Applique les migrations de database/migrations/ qui n'ont pas encore été appliquées.
// Utilisation : composer migrate   (ou : php database/migrate.php)

require_once __DIR__ . '/../vendor/autoload.php';

$pdo = Db::get();

// Table qui retient les migrations déjà appliquées.
$pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
    name TEXT PRIMARY KEY,
    applied_at TEXT NOT NULL DEFAULT (datetime('now'))
)");
$done = $pdo->query("SELECT name FROM migrations")->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);   // 001, 002, 003... dans l'ordre

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $done, true)) {
        continue;   // déjà appliquée
    }
    $pdo->exec(file_get_contents($file));
    $pdo->prepare("INSERT INTO migrations (name) VALUES (?)")->execute([$name]);
    echo "$name appliquée\n";
}

echo "Base à jour.\n";