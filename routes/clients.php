<?php

declare(strict_types=1);
Flight::route('GET /clients', function (): void {
   Auth::requireRole(['vendeur', 'gerant', 'admin']);

    $pdo = Db::get();

    $perPage = 10;
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, [
        'options' => ['default' => 1, 'min_range' => 1],
    ]);
    $page = is_int($page) ? $page : 1;

    $countStmt = $pdo->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL');
    $totalItems = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalItems / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare(
        'SELECT id, nom, telephone, email, adresse, type, created_at
         FROM customers
         WHERE deleted_at IS NULL
         ORDER BY nom ASC, id ASC
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $flash = class_exists('Flash') ? Flash::get() : null;

    Flight::set('clients', $clients);
    Flight::set('page', $page);
    Flight::set('totalPages', $totalPages);
    Flight::set('totalItems', $totalItems);
    Flight::set('flash', $flash);

    Flight::render('users/index');
});

