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
}
