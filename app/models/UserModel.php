<?php
class UserModel {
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

  /** Crée un compte : hache le mot de passe puis insère l'utilisateur. Renvoie son identifiant. */
  public function register(array $values, $plainPassword) {
    $hash = password_hash((string)$plainPassword, PASSWORD_DEFAULT);
    return $this->create(
      $values['nom'], $values['prenom'], $values['email'], $hash, $values['telephone']
    );
  }

  /* ---------- Validation des données d'un compte ---------- */


  public static function normalizeTelephone($tel)
  {
    return preg_replace('/\s+/', '', trim((string)$tel));
  }

  public static function validateRegister(array $input, ?UserModel $model = null)
  {
    $errors = [
      'nom' => '',
      'prenom' => '',
      'email' => '',
      'password' => '',
      'confirm_password' => '',
      'telephone' => ''
    ];

    $values = [
      'nom' => trim((string)($input['nom'] ?? '')),
      'prenom' => trim((string)($input['prenom'] ?? '')),
      'email' => trim((string)($input['email'] ?? '')),
      'telephone' => self::normalizeTelephone($input['telephone'] ?? ''),
    ];

    $password = (string)($input['password'] ?? '');
    $confirm  = (string)($input['confirm_password'] ?? '');

    if (mb_strlen($values['nom']) < 2) $errors['nom'] = "Le nom doit contenir au moins 2 caractères.";
    if (mb_strlen($values['prenom']) < 2) $errors['prenom'] = "Le prénom doit contenir au moins 2 caractères.";

    if ($values['email'] === '') $errors['email'] = "L'email est obligatoire.";
    elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL))
      $errors['email'] = "L'email n'est pas valide (ex: nom@domaine.com).";

    if (strlen($password) < 8) $errors['password'] = "Le mot de passe doit contenir au moins 8 caractères.";

    if (strlen($confirm) < 8) $errors['confirm_password'] = "Veuillez confirmer le mot de passe (min 8 caractères).";
    elseif ($password !== $confirm) {
      $errors['confirm_password'] = "Les mots de passe ne correspondent pas.";
      if ($errors['password'] === '') $errors['password'] = "Vérifiez le mot de passe et sa confirmation.";
    }

    $tel = $values['telephone'];
    if (strlen($tel) < 8 || strlen($tel) > 15) $errors['telephone'] = "Le téléphone doit contenir entre 8 et 15 chiffres.";
    elseif (!preg_match('/^[0-9]+$/', $tel)) $errors['telephone'] = "Le téléphone ne doit contenir que des chiffres.";

    if ($model && $errors['email'] === '' && $model->emailExists($values['email'])) {
      $errors['email'] = "Cet email est déjà utilisé.";
    }

    $ok = true;
    foreach ($errors as $m) {
      if ($m !== '') {
        $ok = false;
        break;
      }
    }

    return ['ok' => $ok, 'errors' => $errors, 'values' => $values];
  }

    /** Validation du profil : nom, prénom, email (unique, sauf le sien), téléphone. */
  public static function validateProfile(array $input, UserModel $model, int $userId) {
    $errors = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'current_password' => ''];

    $values = [
      'nom' => trim((string)($input['nom'] ?? '')),
      'prenom' => trim((string)($input['prenom'] ?? '')),
      'email' => trim((string)($input['email'] ?? '')),
      'telephone' => self::normalizeTelephone($input['telephone'] ?? ''),
    ];

    if (mb_strlen($values['nom']) < 2) $errors['nom'] = "Le nom doit contenir au moins 2 caractères.";
    if (mb_strlen($values['prenom']) < 2) $errors['prenom'] = "Le prénom doit contenir au moins 2 caractères.";

    if ($values['email'] === '') $errors['email'] = "L'email est obligatoire.";
    elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL))
      $errors['email'] = "L'email n'est pas valide (ex: nom@domaine.com).";
    elseif ($model->emailUsedByOther($values['email'], $userId))
      $errors['email'] = "Cet email est déjà utilisé.";

    $tel = $values['telephone'];
    if (strlen($tel) < 8 || strlen($tel) > 15) $errors['telephone'] = "Le téléphone doit contenir entre 8 et 15 chiffres.";
    elseif (!preg_match('/^[0-9]+$/', $tel)) $errors['telephone'] = "Le téléphone ne doit contenir que des chiffres.";

    $ok = true;
    foreach ($errors as $m) { if ($m !== '') { $ok = false; break; } }

    return ['ok' => $ok, 'errors' => $errors, 'values' => $values];
  }

  /** Validation du changement de mot de passe (l'ancien est vérifié dans le contrôleur). */
  public static function validatePassword(array $input) {
    $errors = ['current_password' => '', 'new_password' => '', 'confirm_password' => ''];

    $current = (string)($input['current_password'] ?? '');
    $new     = (string)($input['new_password'] ?? '');
    $confirm = (string)($input['confirm_password'] ?? '');

    if ($current === '') $errors['current_password'] = "Saisissez votre mot de passe actuel.";
    if (strlen($new) < 8) $errors['new_password'] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
    elseif ($new === $current) $errors['new_password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
    if ($confirm !== $new) $errors['confirm_password'] = "Les mots de passe ne correspondent pas.";

    $ok = true;
    foreach ($errors as $m) { if ($m !== '') { $ok = false; break; } }

    return ['ok' => $ok, 'errors' => $errors];
  }
}
