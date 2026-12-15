<?php

// Page d'accueil (commune)
Flight::route('GET /', function () {
    Flight::render('home', [], 'content');
    Flight::render('layout', ['title' => 'Accueil']);
});

// Routes de chaque membre : chacun ne modifie que son fichier.
require_once __DIR__ . '/../routes/auth.php';     // membre 2
require_once __DIR__ . '/../routes/clients.php';  // membre 1
require_once __DIR__ . '/../routes/products.php';  // membre 1
require_once __DIR__ . '/../routes/orders.php';  // membre 1
require_once __DIR__ . '/../routes/admin.php';  // membre 1
