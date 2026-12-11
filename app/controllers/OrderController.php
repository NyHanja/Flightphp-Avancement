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
                'statut' => 'o.statut',
            ],
            'date',
            ['statut', 'date']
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

    public static function show(string $id): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);

        $orderId = (int) $id;
        $repo = new OrderRepository(Flight::db());
        $order = $repo->findById($orderId);

        if ($order === null) {
            self::renderOrderNotFound('/orders/' . $orderId);
            return;
        }

        if (!self::canAccessOrder($order)) {
            self::renderForbidden();
            return;
        }

        Flight::render('orders/show', [
            'order'     => $order,
            'lines'     => $repo->getLines($orderId),
            'products'  => $repo->activeProducts(),
            'isManager' => Auth::hasRole(['gerant', 'admin']),
        ], 'content');
        Flight::render('layout', ['title' => 'Commande #' . $orderId]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function postData(): array
    {
        $raw = Flight::request()->data->getData();

        return is_array($raw) ? $raw : $_POST;
    }
    public static function addLine(string $id): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $orderId = (int) $id;
        $repo = new OrderRepository(Flight::db());
        $order = $repo->findById($orderId);

        if ($order === null) {
            self::renderOrderNotFound('/orders/' . $orderId . '/lines');
            return;
        }

        if (!self::canAccessOrder($order)) {
            self::renderForbidden();
            return;
        }

        if (($order['statut'] ?? '') !== 'draft') {
            if (class_exists('Flash')) {
                Flash::set('error', 'Les lignes ne peuvent être modifiées que sur un brouillon.');
            }
            Flight::redirect('/orders/' . $orderId);
            return;
        }

        $input = self::postData();
        $prodId = ctype_digit(trim((string) ($input['product_id'] ?? ''))) ? (int) trim((string) $input['product_id']) : 0;
        $qtyValid = filter_var($input['quantity'] ?? '', FILTER_VALIDATE_INT);
        $qty = $qtyValid !== false ? (int) $qtyValid : 0;

        if ($prodId <= 0 || $qty <= 0) {
            if (class_exists('Flash')) {
                Flash::set('error', 'Choisissez un article et une quantité supérieure à 0.');
            }
            Flight::redirect('/orders/' . $orderId);
            return;
        }

        try {
            $repo->addLine($orderId, $prodId, $qty);
            if (class_exists('Flash')) {
                Flash::set('success', 'Ligne ajoutée et total recalculé.');
            }
        } catch (Throwable $e) {
            if (class_exists('Flash')) {
                Flash::set('error', $e->getMessage());
            }
        }

        Flight::redirect('/orders/' . $orderId);
    }

    public static function updateLine(string $id, string $lineId): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $orderId = (int) $id;
        $targetLineId = (int) $lineId;
        $repo = new OrderRepository(Flight::db());
        $order = $repo->findById($orderId);

        if ($order === null) {
            self::renderOrderNotFound('/orders/' . $orderId);
            return;
        }

        if (!self::canAccessOrder($order)) {
            self::renderForbidden();
            return;
        }

        if (($order['statut'] ?? '') !== 'draft') {
            if (class_exists('Flash')) {
                Flash::set('error', 'Les lignes ne peuvent être modifiées que sur un brouillon.');
            }
            Flight::redirect('/orders/' . $orderId);
            return;
        }

        $input = self::postData();
        $qtyValid = filter_var($input['quantity'] ?? '', FILTER_VALIDATE_INT);
        $qty = $qtyValid !== false ? (int) $qtyValid : 0;

        if ($qty <= 0) {
            if (class_exists('Flash')) {
                Flash::set('error', 'La quantité doit être un entier strictement positif.');
            }
            Flight::redirect('/orders/' . $orderId);
            return;
        }

        $repo->updateLineQuantite($orderId, $targetLineId, $qty);
        if (class_exists('Flash')) {
            Flash::set('success', 'Quantité mise à jour et total recalculé.');
        }

        Flight::redirect('/orders/' . $orderId);
    }

    public static function deleteLine(string $id, string $lineId): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $orderId = (int) $id;
        $targetLineId = (int) $lineId;
        $repo = new OrderRepository(Flight::db());
        $order = $repo->findById($orderId);

        if ($order === null) {
            self::renderOrderNotFound('/orders/' . $orderId);
            return;
        }

        if (!self::canAccessOrder($order)) {
            self::renderForbidden();
            return;
        }

        if (($order['statut'] ?? '') !== 'draft') {
            if (class_exists('Flash')) {
                Flash::set('error', 'Les lignes ne peuvent être supprimées que sur un brouillon.');
            }
            Flight::redirect('/orders/' . $orderId);
            return;
        }

        $repo->deleteLine($orderId, $targetLineId);
        if (class_exists('Flash')) {
            Flash::set('success', 'Ligne supprimée et total recalculé.');
        }

        Flight::redirect('/orders/' . $orderId);
    }

    public static function changeStatut(string $id): void
    {
        Auth::requireRole(['vendeur', 'gerant', 'admin']);
        if (class_exists('Csrf')) {
            Csrf::check();
        }

        $orderId = (int) $id;
        $repo = new OrderRepository(Flight::db());
        $order = $repo->findById($orderId);

        if ($order === null) {
            self::renderOrderNotFound('/orders/' . $orderId . '/statut');
            return;
        }

        if (!self::canAccessOrder($order)) {
            self::renderForbidden();
            return;
        }

        $input = self::postData();
        $nextStatut = trim((string) ($input['statut'] ?? ''));
        $currentStatut = (string) ($order['statut'] ?? 'draft');
        $isManager = Auth::hasRole(['gerant', 'admin']);

        if ($nextStatut === 'cancelled') {
            if (!$isManager) {
                self::renderForbidden();
                return;
            }
            if ($currentStatut === 'delivered' || $currentStatut === 'cancelled') {
                if (class_exists('Flash')) {
                    Flash::set('error', 'Une commande déjà livrée ne peut pas être annulée.');
                }
                Flight::redirect('/orders/' . $orderId);
                return;
            }
        } else {
            $allowedTransitions = [
                'draft'     => ['validated'],
                'validated' => ['delivered'],
                'delivered' => [],
                'cancelled' => [],
            ];
            if (!in_array($nextStatut, $allowedTransitions[$currentStatut] ?? [], true)) {
                if (class_exists('Flash')) {
                    Flash::set('error', 'Transition de statut non autorisée.');
                }
                Flight::redirect('/orders/' . $orderId);
                return;
            }
        }

        $repo->updateStatut($orderId, $nextStatut);

        Audit::log('order_status_changed', 'order', 1, 'test');

        if (class_exists('Audit')) {
            Audit::log(
                'order_status_changed',
                'order',
                $orderId,
                "statut: {$currentStatut} -> {$nextStatut}"
            );
        }

        if (class_exists('Flash')) {
            Flash::set('success', 'Statut de la commande mis à jour.');
        }

        Flight::redirect('/orders/' . $orderId);
    }

    /**
     * @param array<string, mixed> $order
     */
    private static function canAccessOrder(array $order): bool
    {
        if (Auth::hasRole(['gerant', 'admin'])) {
            return true;
        }

        $user = Auth::user();
        $currentUserId = (int) ($user['id'] ?? 0);

        return $currentUserId > 0 && (int) ($order['user_id'] ?? 0) === $currentUserId;
    }

    private static function renderOrderNotFound(string $path): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['path' => $path], 'content');
        Flight::render('layout', ['title' => '404 — Commande introuvable']);
    }

    private static function renderForbidden(): void
    {
        Flight::response()->status(403);
        if (file_exists(dirname(__DIR__) . '/views/errors/403.php')) {
            Flight::render('errors/403', [], 'content');
            Flight::render('layout', ['title' => '403 — Accès interdit']);
        } else {
            echo '<h1>403 — Accès interdit</h1><p>Vous n\'avez pas les droits pour cette action.</p>';
        }
    }
}