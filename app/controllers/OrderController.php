<?php

declare(strict_types=1);

final class OrderController
{
    public static function createForm(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $repo = new OrderRepository(Flight::db());

        Flight::render('orders/create', [
            'customers' => $repo->activeCustomers(),
            'products'  => $repo->activeProducts(),
            'customerId' => 0,
            'lines'     => [
                ['product_id' => 0, 'quantite' => 1],
            ],
            'errors'    => [],
        ], 'content');
        Flight::render('layout', ['title' => 'Nouvelle commande']);
    }

    public static function store(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $pdo = Flight::db();
        $repo = new OrderRepository($pdo);
        $raw = Flight::request()->data->getData();
        $input = is_array($raw) ? $raw : $_POST;

        $rawCustomerId = trim((string) ($input['customer_id'] ?? ''));
        $customerId = ctype_digit($rawCustomerId) ? (int) $rawCustomerId : 0;

        $rawProductIds = isset($input['product_id']) && is_array($input['product_id']) ? $input['product_id'] : [];
        $rawQuantities = isset($input['quantite']) && is_array($input['quantite']) ? $input['quantite'] : [];

        $lines = [];
        $errors = [];

        if ($customerId <= 0 || !$repo->customerExists($customerId)) {
            $errors['customer_id'] = 'Veuillez sélectionner un client valide.';
        }

        $maxRows = max(count($rawProductIds), count($rawQuantities));
        for ($i = 0; $i < $maxRows; $i++) {
            $rawProd = trim((string) ($rawProductIds[$i] ?? ''));
            $rawQty = trim((string) ($rawQuantities[$i] ?? ''));

            $prodId = ctype_digit($rawProd) ? (int) $rawProd : 0;
            $qtyValid = filter_var($rawQty, FILTER_VALIDATE_INT);
            $qty = $qtyValid !== false ? (int) $qtyValid : 0;

            // Ignorer les lignes totalement vides sauf si aucune ligne valide n'est fournie
            if ($prodId === 0 && ($rawQty === '' || $qty <= 0)) {
                continue;
            }

            if ($prodId <= 0) {
                $errors['lines'][] = 'Ligne ' . ($i + 1) . ' : veuillez choisir un article.';
            }

            if ($qtyValid === false || $qty <= 0) {
                $errors['lines'][] = 'Ligne ' . ($i + 1) . ' : la quantité doit être un entier strictement positif.';
            }

            $lines[] = [
                'product_id' => $prodId,
                'quantite'   => $qty > 0 ? $qty : 1,
            ];
        }

        if ($lines === []) {
            $errors['lines'][] = 'Ajoutez au moins un article avec une quantité supérieure à 0.';
            $lines[] = ['product_id' => 0, 'quantite' => 1];
        }

        if ($errors !== []) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Veuillez corriger les erreurs de la commande.');
            }

            Flight::render('orders/create', [
                'customers'  => $repo->activeCustomers(),
                'products'   => $repo->activeProducts(),
                'customerId' => $customerId,
                'lines'      => $lines,
                'errors'     => $errors,
            ], 'content');
            Flight::render('layout', ['title' => 'Nouvelle commande']);
            return;
        }

        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);

        try {
            $orderId = $repo->createWithLines($customerId, $userId, $lines);
        } catch (Throwable $e) {
            if (class_exists('Flash')) {
                Flash::set('error', "Impossible d'enregistrer la commande : " . $e->getMessage());
            }

            Flight::render('orders/create', [
                'customers'  => $repo->activeCustomers(),
                'products'   => $repo->activeProducts(),
                'customerId' => $customerId,
                'lines'      => $lines,
                'errors'     => ['lines' => [$e->getMessage()]],
            ], 'content');
            Flight::render('layout', ['title' => 'Nouvelle commande']);
            return;
        }

        if (class_exists('Flash')) {
            Flash::set('success', 'La commande #' . $orderId . ' a bien été créée.');
        }

        Flight::redirect('/orders/' . $orderId);
    }

    public static function index(): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $q = new ListQuery(
            [
                'date'   => 'o.date_commande',
                'client' => 'c.nom',
                'total'  => 'o.total',
                'status' => 'o.status',
            ],
            'date',
            ['status', 'date']
        );
        // Par défaut, afficher les commandes les plus récentes en premier si aucun tri n'est précisé
        if (!isset(Flight::request()->query->getData()['dir'])) {
            $q->dir = 'desc';
        }

        $repo = new OrderRepository(Flight::db());
        $result = $repo->search($q);

        Flight::render('orders/index', [
            'q'           => $q,
            'orders'      => $result['rows'],
            'total'       => $result['total'],
            'currentUser' => Auth::user(),
            'isManager'   => Auth::hasRole(['gerant', 'admin']),
        ], 'content');
        Flight::render('layout', ['title' => 'Commandes']);
    }
}