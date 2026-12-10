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

Flight::route('GET /clients/@id:[0-9]+', function (string $id): void {
    Auth::requireRole(['vendeur', 'gerant', 'admin']);

    $clientId = (int) $id;
    $pdo = Db::get();

    $clientStmt = $pdo->prepare(
        'SELECT id, nom, telephone, email, adresse, type, created_at
         FROM customers
         WHERE id = :id AND deleted_at IS NULL'
    );
    $clientStmt->execute([':id' => $clientId]);
    $client = $clientStmt->fetch(PDO::FETCH_ASSOC);

    if ($client === false) {
        Flight::set('title', '404 — Client introuvable');
        Flight::set('path', '/clients/' . $clientId);

        if (is_file(dirname(__DIR__) . '/app/views/errors/404.php') && is_file(dirname(__DIR__) . '/app/views/layout.php')) {
            Flight::render('errors/404', ['path' => '/clients/' . $clientId], 'content');
            Flight::halt(404, Flight::view()->fetch('layout', ['title' => '404 — Client introuvable']));
            return;
        }

        Flight::response()->status(404);
        Flight::render('errors/404', ['path' => '/clients/' . $clientId]);
        return;
    }

    $ordersStmt = $pdo->prepare(
        'SELECT id, date_commande, statut, user_id
         FROM orders
         WHERE customer_id = :customer_id
         ORDER BY date_commande DESC, id DESC'
    );
    $ordersStmt->execute([':customer_id' => $clientId]);
    $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

    $linesByOrder = [];
    $totalsByOrder = [];

    if ($orders !== []) {
        $orderIds = array_map(static fn(array $row): int => (int) $row['id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

        $linesStmt = $pdo->prepare(
            "SELECT ol.order_id, ol.quantite, ol.prix_unitaire, p.nom AS produit_nom
             FROM order_lines ol
             INNER JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id IN ($placeholders)
             ORDER BY ol.id ASC"
        );
        $linesStmt->execute($orderIds);

        foreach ($linesStmt->fetchAll(PDO::FETCH_ASSOC) as $line) {
            $oid = (int) $line['order_id'];
            $subtotal = (int) $line['quantite'] * (int) $line['prix_unitaire'];
            $linesByOrder[$oid][] = $line;
            $totalsByOrder[$oid] = ($totalsByOrder[$oid] ?? 0) + $subtotal;
        }
    }

    $flash = class_exists('Flash') ? Flash::get() : null;

    Flight::set('client', $client);
    Flight::set('orders', $orders);
    Flight::set('linesByOrder', $linesByOrder);
    Flight::set('totalsByOrder', $totalsByOrder);
    Flight::set('flash', $flash);

    Flight::render('clients/show');
});