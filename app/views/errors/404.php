<?php

declare(strict_types=1);

$requestedPath = htmlspecialchars((string) ($path ?? ''), ENT_QUOTES, 'UTF-8');
?>
<section class="error-page">
    <h1>404 — Page introuvable</h1>
    <p>La page demandée n'existe pas ou a été déplacée.</p>
    <?php if ($requestedPath !== ''): ?>
        <p>Adresse consultée : <code><?= $requestedPath ?></code></p>
    <?php endif; ?>
    <p><a href="/clients">Retour à la liste des clients</a></p>
</section>