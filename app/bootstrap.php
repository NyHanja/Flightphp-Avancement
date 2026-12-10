<?php

// Mode développement : affiche le détail des erreurs (à mettre à false pour le rendu final).
Flight::set('flight.debug', true);
Flight::set('flight.log_errors', true);

// Base SQLite : Flight::db() renvoie la connexion unique créée par Db::get().
Flight::map('db', function () {
    return Db::get();
});
require_once __DIR__ . '/helpers.php';

// Dossier des vues
Flight::set('flight.views.path', __DIR__ . '/views');

// Sécurité : toute requête POST doit contenir le bon jeton CSRF.
require_once __DIR__ . '/core/Csrf.php';
Csrf::check();

// Routes
require_once __DIR__ . '/routes.php';