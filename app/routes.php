<?php

declare(strict_types=1);

// Page d'accueil (commune)
Flight::route('GET /', function () {
    Flight::render('home', [], 'content');
    Flight::render('layout', ['title' => 'Accueil']);
});

if (is_dir(__DIR__ . '/api')) {
    Flight::path(__DIR__ . '/api');
    Flight::path(__DIR__ . '/api/v1');
    Flight::path(__DIR__ . '/api/v2');
}

if (is_file(__DIR__ . '/api/routes.php')) {
    require __DIR__ . '/api/routes.php';
}

// Routes de chaque membre : chacun ne modifie que son fichier.
require_once __DIR__ . '/../routes/auth.php';     // membre 2
require_once __DIR__ . '/../routes/clients.php';  // membre 1
require_once __DIR__ . '/../routes/products.php';  // membre 1
require_once __DIR__ . '/../routes/orders.php';  // membre 1
require_once __DIR__ . '/../routes/admin.php';  // membre 1
