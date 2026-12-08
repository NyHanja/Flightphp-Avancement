<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/papeterie.sqlite';

if (!is_file($dbPath)) {
    fwrite(STDERR, "La base n'existe pas encore. Lancez d'abord database/init.php.\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec('PRAGMA foreign_keys = ON;');

$accounts = [
    [
        'nom' => 'Vendeur Demo',
        'email' => 'vendeur@papeterie.local',
        'password' => 'Vendeur123!',
        'role' => 'utilisateur', // ou 'vendeur' selon le libellé exact retenu dans schema.sql
    ],
    [
        'nom' => 'Gérant Demo',
        'email' => 'gerant@papeterie.local',
        'password' => 'Gerant123!',
        'role' => 'gestionnaire', // ou 'gerant' selon schema.sql
    ],
    [
        'nom' => 'Admin Demo',
        'email' => 'admin@papeterie.local',
        'password' => 'Admin123!',
        'role' => 'administrateur', // ou 'admin' selon schema.sql
    ],
];

$sql = 'INSERT OR IGNORE INTO users (nom, email, password_hash, role) VALUES (:nom, :email, :password_hash, :role)';
$stmt = $pdo->prepare($sql);

foreach ($accounts as $account) {
    $stmt->execute([
        ':nom' => $account['nom'],
        ':email' => $account['email'],
        ':password_hash' => password_hash($account['password'], PASSWORD_DEFAULT),
        ':role' => $account['role'],
    ]);
}

echo "Comptes utilisateurs vérifiés/créés avec succès.\n";