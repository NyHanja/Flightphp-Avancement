<?php

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function cls_invalid(array $errors, string $field): string
{
    return ($errors[$field] ?? '') !== '' ? 'is-invalid' : '';
}