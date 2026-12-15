<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email) {
    $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
    $st->execute([(string)$email]);
    return (bool)$st->fetchColumn();
  }

  public function create($nom, $prenom, $email, $hash, $telephone) {
    $st = $this->pdo->prepare("
      INSERT INTO users(nom, prenom, email, password_hash, telephone)
      VALUES(?,?,?,?,?)
    ");
    $st->execute([(string)$nom, (string)$prenom, (string)$email, (string)$hash, (string)$telephone]);
    return $this->pdo->lastInsertId();
  }

  public function findByEmail($email) {
    $st = $this->pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $st->execute([(string)$email]);
    $user = $st->fetch();
    return $user ?: null;
  }

  public function search(ListQuery $q): array {
    $where  = [];
    $params = [];

    if ($q->search !== '') {
      $where[] = '(nom LIKE :s OR prenom LIKE :s OR email LIKE :s)';
      $params['s'] = '%' . $q->search . '%';
    }
    if ($q->filter('role') !== null) {
      $where[] = 'role = :role';
      $params['role'] = $q->filter('role');
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $st = $this->pdo->prepare("SELECT COUNT(*) FROM users $sqlWhere");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $st = $this->pdo->prepare(
      "SELECT id, nom, prenom, email, telephone, role, created_at
       FROM users $sqlWhere
       ORDER BY {$q->orderBy()}
       LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
      $st->bindValue($key, $value);
    }
    $st->bindValue('limit', $q->limit(), PDO::PARAM_INT);
    $st->bindValue('offset', $q->offset(), PDO::PARAM_INT);
    $st->execute();

    return ['rows' => $st->fetchAll(), 'total' => $total];
  }

    /** Un utilisateur sans son mot de passe haché, ou null. */
  public function findById(int $id) {
    $st = $this->pdo->prepare("SELECT id, nom, prenom, email, telephone, role, created_at, email_verified_at, pending_email FROM users WHERE id = ?");
    $st->execute([$id]);
    $user = $st->fetch();
    return $user ?: null;
  }

  /** Le mot de passe haché d'un utilisateur (seulement pour password_verify). */
  public function getPasswordHash(int $id): string {
    $st = $this->pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $st->execute([$id]);
    return (string)$st->fetchColumn();
  }

  /** Vrai si l'email appartient déjà à un AUTRE utilisateur. */
  public function emailUsedByOther(string $email, int $id): bool {
    $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1");
    $st->execute([$email, $id]);
    return (bool)$st->fetchColumn();
  }

  /** Met à jour le profil : seulement ces 4 colonnes, jamais le rôle. */
  public function updateProfile(int $id, array $values): void {
    $st = $this->pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?");
    $st->execute([$values['nom'], $values['prenom'], $values['email'], $values['telephone'], $id]);
  }

  /** Enregistre un nouveau mot de passe (déjà haché). */
  public function updatePassword(int $id, string $hash): void {
    $st = $this->pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $st->execute([$hash, $id]);
  }

    /** Change le rôle d'un utilisateur (réservé à l'administrateur, vérifié dans le contrôleur). */
  public function updateRole(int $id, string $role): void {
    $st = $this->pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $st->execute([$role, $id]);
  }

    public function setPendingEmail(int $id, ?string $email): void {
    $st = $this->pdo->prepare("UPDATE users SET pending_email = ? WHERE id = ?");
    $st->execute([$email, $id]);
  }

  public function confirmEmail(int $id, string $email): void {
    $st = $this->pdo->prepare(
      "UPDATE users SET email = ?, email_verified_at = datetime('now'), pending_email = NULL WHERE id = ?"
    );
    $st->execute([$email, $id]);
  }
}
