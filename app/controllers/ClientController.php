<?php

declare(strict_types=1);

final class ClientController
{
/**
     * @param array<string, mixed> $data
     */
    private function renderPage(string $view, string $title, array $data = []): void
    {
        foreach ($data as $key => $value) {
            Flight::set($key, $value);
        }

        Flight::set('title', $title);
        Flight::render($view, $data, 'content');
        Flight::render('layout', ['title' => $title]);
    }

    public function index(): void
    {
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

        $this->renderPage('clients/index', 'Clients', [
            'clients' => $clients,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
        ]);
    }

    public function show(string $id): void
    {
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
            $this->renderClientNotFound($clientId);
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

        $this->renderPage('clients/show', (string) $client['nom'], [
            'client' => $client,
            'orders' => $orders,
            'linesByOrder' => $linesByOrder,
            'totalsByOrder' => $totalsByOrder,
        ]);
    }

    public function createForm(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $clientData = [
            'nom' => '',
            'telephone' => '',
            'email' => '',
            'adresse' => '',
            'type' => 'particulier',
        ];
        $errors = [];

        $this->renderPage('clients/form', 'Nouveau client', [
            'client' => $clientData,
            'errors' => $errors,
            'isEdit' => false,
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $validation = $this->validateInput($this->getPostData());
        $data = $validation['data'];
        $errors = $validation['errors'];

        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger les erreurs du formulaire.');
            }

            $clientData = [
                'nom' => $data['nom'] ?? '',
                'telephone' => $data['telephone'] ?? '',
                'email' => $data['email'] ?? '',
                'adresse' => $data['adresse'] ?? '',
                'type' => $data['type'] ?? 'particulier',
            ];

            $this->renderPage('clients/form', 'Nouveau client', [
                'client' => $clientData,
                'errors' => $errors,
                'isEdit' => false,
            ]);
            return;
        }

        $pdo = Db::get();
        $stmt = $pdo->prepare(
            'INSERT INTO customers (nom, telephone, email, adresse, type, created_at, deleted_at)
             VALUES (:nom, :telephone, :email, :adresse, :type, datetime(\'now\'), NULL)'
        );
        $stmt->execute([
            ':nom' => $data['nom'],
            ':telephone' => $data['telephone'],
            ':email' => $data['email'],
            ':adresse' => $data['adresse'],
            ':type' => $data['type'],
        ]);

        if (class_exists('Flash')) {
            Flash::set('success', 'Le client a bien été créé.');
        }

        Flight::redirect('/clients');
    }

    public function editForm(string $id): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $clientId = (int) $id;
        $pdo = Db::get();

        $stmt = $pdo->prepare(
            'SELECT id, nom, telephone, email, adresse, type
             FROM customers
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client === false) {
            $this->renderClientNotFound($clientId);
            return;
        }

        $this->renderPage('clients/form', 'Modifier le client', [
            'client' => $client,
            'errors' => [],
            'isEdit' => true,
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $clientId = (int) $id;
        $pdo = Db::get();

        $checkStmt = $pdo->prepare('SELECT id FROM customers WHERE id = :id AND deleted_at IS NULL');
        $checkStmt->execute([':id' => $clientId]);
        if ($checkStmt->fetchColumn() === false) {
            $this->renderClientNotFound($clientId);
            return;
        }

        $validation = $this->validateInput($this->getPostData());
        $data = $validation['data'];
        $errors = $validation['errors'];

        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger les erreurs du formulaire.');
            }

            $clientData = [
                'id' => $clientId,
                'nom' => $data['nom'] ?? '',
                'telephone' => $data['telephone'] ?? '',
                'email' => $data['email'] ?? '',
                'adresse' => $data['adresse'] ?? '',
                'type' => $data['type'] ?? 'particulier',
            ];

            $this->renderPage('clients/form', 'Modifier le client', [
                'client' => $clientData,
                'errors' => $errors,
                'isEdit' => true,
            ]);
            return;
        }

        $updateStmt = $pdo->prepare(
            'UPDATE customers
             SET nom = :nom,
                 telephone = :telephone,
                 email = :email,
                 adresse = :adresse,
                 type = :type
             WHERE id = :id AND deleted_at IS NULL'
        );
        $updateStmt->execute([
            ':id' => $clientId,
            ':nom' => $data['nom'],
            ':telephone' => $data['telephone'],
            ':email' => $data['email'],
            ':adresse' => $data['adresse'],
            ':type' => $data['type'],
        ]);

        if (class_exists('Flash')) {
            Flash::set('success', 'Les informations du client ont bien été mises à jour.');
        }

        Flight::redirect('/clients/' . $clientId);
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $clientId = (int) $id;
        $pdo = Db::get();

        $stmt = $pdo->prepare(
            'UPDATE customers
             SET deleted_at = datetime(\'now\')
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $clientId]);

        if ($stmt->rowCount() === 0) {
            $this->renderClientNotFound($clientId);
            return;
        }

        if (class_exists('Flash')) {
            Flash::set('success', 'Le client a bien été supprimé (archivage logique).');
        }

        Flight::redirect('/clients');
    }

    /**
     * @return array<string, mixed>
     */
    private function getPostData(): array
    {
        $rawInput = Flight::request()->data->getData();
        return is_array($rawInput) ? $rawInput : $_POST;
    }

    /**
     * Valide et normalise les données d'un formulaire client.
     *
     * @param array<string, mixed> $input
     * @return array{data: array<string, ?string>, errors: array<string, string>}
     */
    private function validateInput(array $input): array
    {
        $nom = trim((string) ($input['nom'] ?? ''));
        $telephoneRaw = trim((string) ($input['telephone'] ?? ''));
        $emailRaw = trim((string) ($input['email'] ?? ''));
        $adresseRaw = trim((string) ($input['adresse'] ?? ''));
        $type = trim((string) ($input['type'] ?? ''));

        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom du client est obligatoire.';
        } elseif (mb_strlen($nom) > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        $allowedTypes = ['ecole', 'bureau', 'particulier'];
        if (!in_array($type, $allowedTypes, true)) {
            $errors['type'] = 'Le type de client doit être école, bureau ou particulier.';
        }

        $email = null;
        if ($emailRaw !== '') {
            if (mb_strlen($emailRaw) > 150 || filter_var($emailRaw, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
            } else {
                $email = $emailRaw;
            }
        }

        $telephone = null;
        if ($telephoneRaw !== '') {
            $digitsOnly = preg_replace('/\D+/', '', $telephoneRaw) ?? '';
            $validChars = (bool) preg_match('/^[0-9+\s().-]{8,20}$/', $telephoneRaw);
            if (!$validChars || strlen($digitsOnly) < 7) {
                $errors['telephone'] = 'Veuillez saisir un numéro de téléphone valide.';
            } else {
                $telephone = $telephoneRaw;
            }
        }

        $adresse = $adresseRaw !== '' ? $adresseRaw : null;
        if ($adresse !== null && mb_strlen($adresse) > 255) {
            $errors['adresse'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }

        return [
            'data' => [
                'nom' => $nom,
                'telephone' => $telephone,
                'email' => $email,
                'adresse' => $adresse,
                'type' => $type,
            ],
            'errors' => $errors,
        ];
    }

    private function renderClientNotFound(int $clientId): void
    {
        $path = '/clients/' . $clientId;
        Flight::set('title', '404 — Client introuvable');
        Flight::set('path', $path);

        $rootDir = dirname(__DIR__, 2);
        if (is_file($rootDir . '/app/views/errors/404.php') && is_file($rootDir . '/app/views/layout.php')) {
            Flight::render('errors/404', ['path' => $path], 'content');
            Flight::halt(404, Flight::view()->fetch('layout', ['title' => '404 — Client introuvable']));
            return;
        }

        Flight::response()->status(404);
        Flight::render('errors/404', ['path' => $path]);
    }
}