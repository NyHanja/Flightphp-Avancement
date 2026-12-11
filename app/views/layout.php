<?php
// Gabarit commun à toutes les pages.
// $title : titre de la page ; $content : HTML préparé par Flight::render(..., 'content')
$flash = Flash::get();
$user  = Auth::user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Papeterie') ?> · Papeterie</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
    <nav class="navbar navbar-expand-md navbar-dark navbar-pap mb-4">
        <div class="container">
            <a class="navbar-brand" href="/">Papeterie</a>

            <?php if ($user): ?>
                <ul class="navbar-nav me-auto">
                    <?php if (Auth::hasRole(['gerant', 'admin'])): ?>
                        <li class="nav-item"><a class="nav-link" href="/dashboard">Tableau de bord</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="/clients">Clients</a></li>
                    <li class="nav-item"><a class="nav-link" href="/products">Articles</a></li>
                    <li class="nav-item"><a class="nav-link" href="/orders">Commandes</a></li>
                    <?php if (Auth::hasRole(['admin'])): ?>
                        <li class="nav-item"><a class="nav-link" href="/users">Comptes</a></li>
                        <li class="nav-item">
                            <a class="nav-link" href="/admin/journal">Journal</a>
                        </li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>

            <div class="d-flex align-items-center gap-3">
                <?php if ($user): ?>
                    <a class="navbar-text text-white text-decoration-none" href="/profile" title="Mon profil">
                        <?= e($user['prenom'] . ' ' . $user['nom']) ?> (<?= e($user['role']) ?>)
                    </a>
                    <form method="post" action="/logout" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-light btn-sm">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link text-white" href="/login">Connexion</a>
                    <a class="nav-link text-white" href="/register">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container">
        <?php if ($user && !$user['email_verified']): ?>
            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
                <span><strong>Adresse e-mail non confirmée :</strong> ouvrez le lien reçu par e-mail pour pouvoir créer ou modifier des données.</span>
                <form method="post" action="/verify-email/resend" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Renvoyer le lien</button>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($flash): $ok = $flash['type'] === 'success'; ?>
            <div class="alert alert-<?= $ok ? 'success' : 'danger' ?> d-flex align-items-center gap-2"
                 role="<?= $ok ? 'status' : 'alert' ?>">
                <span aria-hidden="true"><?= $ok ? '✔' : '✖' ?></span>
                <span><strong><?= $ok ? 'Succès :' : 'Erreur :' ?></strong> <?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>