<?php

// Mode développement : affiche le détail des erreurs (à mettre à false pour le rendu final).
Flight::set('flight.debug', true);
Flight::set('flight.log_errors', true);

// Base SQLite : Flight::db() renvoie la connexion unique créée par Db::get().
Flight::map('db', function () {
    return Db::get();
});
require_once __DIR__ . '/helpers.php';

Flight::map('notFound', function (): void {
    $rawUri = (string) (Flight::request()->url ?? $_SERVER['REQUEST_URI'] ?? '');
    $path = parse_url($rawUri, PHP_URL_PATH);
    $cleanPath = is_string($path) ? $path : '';

    // Si le projet est dans un sous-dossier, Flight::request()->url gère déjà le chemin relatif à la base
    Flight::set('title', '404 — Page introuvable');
    Flight::set('path', $cleanPath);

    // Rendu selon le mécanisme de vue de votre projet :
    // Cas A : si vous utilisez layout.php avec une variable/zone de contenu :
    if (is_file(dirname(__DIR__) . '/app/views/errors/404.php') && is_file(dirname(__DIR__) . '/app/views/layout.php')) {
        Flight::render('errors/404', ['path' => $cleanPath], 'content');
        Flight::halt(404, Flight::view()->fetch('layout', ['title' => '404 — Page introuvable']));
        return;
    }

    // Cas B : rendu direct de la vue 404 avec code HTTP 404
    Flight::response()->status(404);
    Flight::render('errors/404', ['path' => $cleanPath]);
});

// Dossier des vues
Flight::set('flight.views.path', __DIR__ . '/views');

// Sécurité : toute requête POST doit contenir le bon jeton CSRF.
require_once __DIR__ . '/core/Csrf.php';
Csrf::check();

// Routes
require_once __DIR__ . '/routes.php';