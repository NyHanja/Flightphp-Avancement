<?php
$flash = Flash::get();
$user  = Auth::user();
$flashStyles = [
    'success' => ['success', '✔', t('Succès :')],
    'error'   => ['danger', '✖', t('Erreur :')],
    'info'    => ['info', 'ℹ', t('Information :')],
];
?>
<!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Papeterie') ?> · Papeterie</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body data-msg-offline="<?= e(t("Vous êtes hors ligne : les envois sont suspendus jusqu'au retour de la connexion.")) ?>"
      data-msg-failed="<?= e(t('Envoi impossible : la connexion au serveur a échoué. Votre saisie est conservée.')) ?>"
      data-msg-retry="<?= e(t('Réessayer')) ?>"
      data-msg-sending="<?= e(t('Envoi en cours…')) ?>">
    <nav class="navbar navbar-expand-md navbar-dark navbar-pap mb-4">
        <div class="container">
            <a class="navbar-brand" href="/">Papeterie</a>

            <?php if ($user): ?>
                <ul class="navbar-nav me-auto">
                    <?php if (Auth::hasRole(['gerant', 'admin'])): ?>
                        <li class="nav-item"><a class="nav-link" href="/dashboard"><?= e(t('Tableau de bord')) ?></a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="/clients"><?= e(t('Clients')) ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="/products"><?= e(t('Articles')) ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="/orders"><?= e(t('Commandes')) ?></a></li>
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
                    <a class="navbar-text text-white text-decoration-none" href="/profile">
                        <?= e($user['prenom'] . ' ' . $user['nom']) ?> (<?= e($user['role']) ?>)
                    </a>
                    <a class="nav-link text-white" href="/preferences"><?= e(t('Préférences')) ?></a>
                    <form method="post" action="/logout" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-light btn-sm"><?= e(t('Déconnexion')) ?></button>
                    </form>
                <?php else: ?>
                    <a class="nav-link text-white" href="/login"><?= e(t('Connexion')) ?></a>
                    <a class="nav-link text-white" href="/register"><?= e(t('Inscription')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container">
        <?php if ($user && !$user['email_verified']): ?>
            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
                <span><strong><?= e(t('Adresse e-mail non confirmée :')) ?></strong> <?= e(t('ouvrez le lien reçu par e-mail pour pouvoir créer ou modifier des données.')) ?></span>
                <form method="post" action="/verify-email/resend" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><?= e(t('Renvoyer le lien')) ?></button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($flash): [$color, $icon, $label] = $flashStyles[$flash['type']] ?? $flashStyles['info']; ?>
            <div class="alert alert-<?= $color ?> d-flex align-items-center gap-2" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <span aria-hidden="true"><?= $icon ?></span>
                <span><strong><?= e($label) ?></strong> <?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>