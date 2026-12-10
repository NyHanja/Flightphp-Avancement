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

    Flight::set('title', '404 — Page introuvable');
    Flight::set('path', $cleanPath);

    if (is_file(dirname(__DIR__) . '/app/views/errors/404.php') && is_file(dirname(__DIR__) . '/app/views/layout.php')) {
        Flight::render('errors/404', ['path' => $cleanPath], 'content');
        Flight::halt(404, Flight::view()->fetch('layout', ['title' => '404 — Page introuvable']));
        return;
    }

    Flight::response()->status(404);
    Flight::render('errors/404', ['path' => $cleanPath]);
});

// Dossier des vues
Flight::set('flight.views.path', __DIR__ . '/views');

// Sécurité : toute requête POST doit contenir le bon jeton CSRF.
Flight::path(dirname(__DIR__) . '/app/core');
Csrf::check();

// Routes
Flight::path(dirname(__DIR__) . '/app/repositories');
Flight::path(dirname(__DIR__) . '/app/controllers');
require_once __DIR__ . '/routes.php';