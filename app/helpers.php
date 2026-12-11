<?php

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function cls_invalid(array $errors, string $field): string
{
    return ($errors[$field] ?? '') !== '' ? 'is-invalid' : '';
}

/**
 * Bloc a afficher quand une liste est vide (ou qu'une recherche ne trouve rien).
 */
function empty_state(string $message, ?string $url = null, ?string $label = null): string
{
    $html  = '<div class="empty-state">';
    $html .= '<div class="empty-state-icon" aria-hidden="true">📭</div>';
    $html .= '<p class="lead mb-3">' . e($message) . '</p>';
    if ($url !== null && $label !== null) {
        $html .= '<a class="btn btn-primary" href="' . e($url) . '">' . e($label) . '</a>';
    }
    return $html . '</div>';
}

/** Champ caché à mettre dans CHAQUE formulaire POST : <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/**
 * Fil d'Ariane. Le dernier élément est la page actuelle (sans lien).
 * Exemple : <?= breadcrumb(['Accueil' => '/', 'Clients' => '/clients', 'École Saint-Michel' => null]) ?>
 */
function breadcrumb(array $items): string
{
    $html = '<nav aria-label="Fil d\'Ariane"><ol class="breadcrumb">';
    $last = array_key_last($items);

    foreach ($items as $label => $url) {
        if ($label === $last || $url === null) {
            $html .= '<li class="breadcrumb-item active" aria-current="page">' . e($label) . '</li>';
        } else {
            $html .= '<li class="breadcrumb-item"><a href="' . e($url) . '">' . e($label) . '</a></li>';
        }
    }
    return $html . '</ol></nav>';
}

/**
 * VERSION PROVISOIRE (membre 2, étape 3) : traduction d'un texte.
 * La clé est le texte français lui-même : t('Clients') affiche « Clients ».
 */
function t(string $text): string
{
    return $text;
}

/**
 * VERSION PROVISOIRE (membre 2, étape 4) : champ caché anti-doublon.
 * À placer dans chaque formulaire de création : <?= idempotency_field() ?>
 */
function idempotency_field(): string
{
    return '';
}