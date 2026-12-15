<?php

// Mode développement : true pendant le travail, false pour le rendu final.
// En false, aucune trace technique n'est affichée : l'erreur est écrite dans le journal du serveur.
$debug = true;

Flight::set('flight.debug', $debug);
Flight::set('flight.log_errors', true);

// Base SQLite : Flight::db() renvoie la connexion unique créée par Db::get().
Flight::map('db', function () {
    return Db::get();
});

// Fonctions d'affichage communes (e(), cls_invalid(), empty_state(), csrf_field(), breadcrumb())
require_once __DIR__ . '/helpers.php';

// Dossier des vues
Flight::set('flight.views.path', __DIR__ . '/views');

// Chargement automatique des classes (core, repositories, controllers)
Flight::path(dirname(__DIR__) . '/app/core');
Flight::path(dirname(__DIR__) . '/app/repositories');
Flight::path(dirname(__DIR__) . '/app/controllers');
Flight::path(dirname(__DIR__) . '/app/services');


// Page 404 aux couleurs de la charte (adresse inexistante, ou Flight::notFound() dans un contrôleur).
Flight::map('notFound', function () {
    Flight::render('errors/404', [], 'content');
    Flight::halt(404, Flight::view()->fetch('layout', ['title' => 'Page introuvable']));
});

// Rendu final : page d'erreur simple, le détail n'est écrit que dans le journal du serveur.
if (!$debug) {
    Flight::map('error', function (Throwable $e) {
        error_log((string)$e);
        Flight::render('errors/500', [], 'content');
        Flight::halt(500, Flight::view()->fetch('layout', ['title' => 'Erreur']));
    });
}

// Sécurité : toute requête POST doit contenir le bon jeton CSRF.
Csrf::check();

Auth::blockUnverifiedWrites();

Idempotency::check();

// Routes
require_once __DIR__ . '/routes.php';