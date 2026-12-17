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

// Chargement automatique des classes (core, models, controllers)
Flight::path(dirname(__DIR__) . '/app/core');
Flight::path(dirname(__DIR__) . '/app/models');
Flight::path(dirname(__DIR__) . '/app/controllers');


// Page 404 : JSON pour l'API, page aux couleurs de la charte pour le site.
Flight::map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur("Route introuvable", 404);
    }
    Flight::render('errors/404', [], 'content');
    Flight::halt(404, Flight::view()->fetch('layout', ['title' => 'Page introuvable']));
});

// API : un verbe non prévu sur une route existante répond 405 en JSON.
Flight::map('methodNotFound', function ($route) {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Flight::response()->header('Allow', implode(', ', $route->methods));
        Reponse::erreur('Méthode non autorisée sur cette route', 405);
    }
    Flight::halt(405, 'Méthode non autorisée');
});

// Rendu final : page d'erreur simple, le détail n'est écrit que dans le journal du serveur.
if (!$debug) {
    Flight::map('error', function (Throwable $e) {
        error_log((string)$e);
        Flight::render('errors/500', [], 'content');
        Flight::halt(500, Flight::view()->fetch('layout', ['title' => 'Erreur']));
    });
}

// Sécurité : clé d'API pour /api, protections du site (CSRF, e-mail vérifié, doublons) pour le reste.
$isApi = str_starts_with(Flight::request()->url, '/api');

if ($isApi) {
    ApiAuth::check();
} else {
    Csrf::check();
    Auth::blockUnverifiedWrites();
    Idempotency::check();
}

// Routes
require_once __DIR__ . '/routes.php';