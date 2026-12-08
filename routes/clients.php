<?php

// Routes des clients : fichier du MEMBRE 1.
// Forme attendue :
//
// Flight::route('GET /clients', function () {
//     Auth::requireRole(['vendeur', 'gerant', 'admin']);
//     $clients = Flight::db()->query('SELECT * FROM customers')->fetchAll();
//     Flight::render('clients/index', ['clients' => $clients], 'content');
//     Flight::render('layout', ['title' => 'Clients']);
// });