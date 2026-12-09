<?php

require __DIR__ . '/../vendor/autoload.php';

$pdo   = Db::get();
$hash  = password_hash('test1234', PASSWORD_DEFAULT); // un seul hachage pour aller vite
$roles = ['vendeur', 'gerant', 'admin'];

$pdo->beginTransaction();
$st = $pdo->prepare(
    'INSERT INTO users (nom, prenom, email, password_hash, telephone, role) VALUES (?, ?, ?, ?, ?, ?)'
);
for ($i = 1; $i <= 5000; $i++) {
    $st->execute(["Test$i", "Compte$i", "test$i@papeterie.mg", $hash, '0340000000', $roles[$i % 3]]);
}
$pdo->commit();

echo "5000 comptes ajoutés\n";