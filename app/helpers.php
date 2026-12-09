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