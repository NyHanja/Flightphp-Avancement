<?php

declare(strict_types=1);

$client = $client ?? [];
$errors = $errors ?? [];
$isEdit = !empty($isEdit);
$flash = $flash ?? null;

$e = static fn(?string $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$clientId = isset($client['id']) ? (int) $client['id'] : 0;
$actionUrl = $isEdit ? '/clients/' . $clientId : '/clients';
$currentType = (string) ($client['type'] ?? 'particulier');
?>

<section class="client-form-page">
    <h1><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h1>

    <?php if (is_array($flash) && !empty($flash['message'])): ?>
        <div class="flash flash--<?= $e((string) ($flash['type'] ?? 'info')) ?>">
            <?= $e((string) $flash['message']) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($actionUrl) ?>">
        <?php if (class_exists('Csrf')): ?>
            <input type="hidden" name="_csrf" value="<?= $e(Csrf::token()) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="nom">Nom *</label>
            <input
                type="text"
                id="nom"
                name="nom"
                required
                maxlength="150"
                value="<?= $e((string) ($client['nom'] ?? '')) ?>"
            >
            <?php if (!empty($errors['nom'])): ?>
                <p class="form-error"><?= $e($errors['nom']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="type">Type de client *</label>
            <select id="type" name="type" required>
                <option value="ecole" <?= $currentType === 'ecole' ? 'selected' : '' ?>>École</option>
                <option value="bureau" <?= $currentType === 'bureau' ? 'selected' : '' ?>>Bureau</option>
                <option value="particulier" <?= $currentType === 'particulier' ? 'selected' : '' ?>>Particulier</option>
            </select>
            <?php if (!empty($errors['type'])): ?>
                <p class="form-error"><?= $e($errors['type']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="telephone">Téléphone</label>
            <input
                type="text"
                id="telephone"
                name="telephone"
                maxlength="20"
                placeholder="ex. 034 12 345 67"
                value="<?= $e((string) ($client['telephone'] ?? '')) ?>"
            >
            <?php if (!empty($errors['telephone'])): ?>
                <p class="form-error"><?= $e($errors['telephone']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">E-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                placeholder="ex. contact@exemple.mg"
                value="<?= $e((string) ($client['email'] ?? '')) ?>"
            >
            <?php if (!empty($errors['email'])): ?>
                <p class="form-error"><?= $e($errors['email']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="adresse">Adresse</label>
            <input
                type="text"
                id="adresse"
                name="adresse"
                maxlength="255"
                placeholder="ex. Analakely, Antananarivo"
                value="<?= $e((string) ($client['adresse'] ?? '')) ?>"
            >
            <?php if (!empty($errors['adresse'])): ?>
                <p class="form-error"><?= $e($errors['adresse']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le client' ?></button>
            <a href="<?= $isEdit ? '/clients/' . $clientId : '/clients' ?>">Annuler</a>
        </div>
    </form>
</section>