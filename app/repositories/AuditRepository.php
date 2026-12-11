<?php

declare(strict_types=1);

final class AuditRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Enregistre une ligne dans le journal d'audit.
     */
    public function insert(
        ?int $userId,
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $details = null,
        string $ip = ''
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip, created_at)
             VALUES (:user_id, :action, :entity, :entity_id, :details, :ip, datetime('now'))"
        );

        $stmt->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':action', $action, PDO::PARAM_STR);
        $stmt->bindValue(':entity', $entity, $entity === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':entity_id', $entityId, $entityId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':details', $details, $details === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Liste paginée, triée et filtrée du journal (du plus récent au plus ancien par défaut).
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function search(ListQuery $q): array
    {
        $where = [];
        $params = [];

        if ($q->search !== '') {
            $where[] = '(a.action LIKE :search OR a.entity LIKE :search OR a.details LIKE :search OR a.ip LIKE :search OR u.email LIKE :search OR u.nom LIKE :search)';
            $params[':search'] = '%' . $q->search . '%';
        }

        $action = $q->filter('action');
        if ($action !== null && $action !== '') {
            $where[] = 'a.action = :action';
            $params[':action'] = $action;
        }

        $userFilter = $q->filter('user_id');
        if ($userFilter !== null && ctype_digit($userFilter)) {
            $where[] = 'a.user_id = :user_id';
            $params[':user_id'] = (int) $userFilter;
        }

        $date = $q->filter('date');
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where[] = 'date(a.created_at) = :created_date';
            $params[':created_date'] = $date;
        }

        $sqlWhere = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             $sqlWhere"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    a.id,
                    a.user_id,
                    a.action,
                    a.entity,
                    a.entity_id,
                    a.details,
                    a.ip,
                    a.created_at,
                    u.prenom AS user_prenom,
                    u.nom AS user_nom,
                    u.email AS user_email
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                $sqlWhere
                ORDER BY {$q->orderBy()}, a.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':user_id') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }
        $stmt->bindValue(':limit', $q->limit(), PDO::PARAM_INT);
        $stmt->bindValue(':offset', $q->offset(), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * Liste des actions distinctes présentes dans le journal pour alimenter le filtre.
     *
     * @return array<int, string>
     */
    public function distinctActions(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC');

        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Liste des utilisateurs pour le filtre du journal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listUsers(): array
    {
        $stmt = $this->pdo->query('SELECT id, prenom, nom, email FROM users ORDER BY nom ASC, prenom ASC');

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}