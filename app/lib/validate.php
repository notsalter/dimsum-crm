<?php

// Trimmed, and a string whatever arrived: a field submitted as name[]= would
// otherwise reach the validators as an array.
function post_string(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value) ? trim($value) : '';
}

function v_required(string $value): bool
{
    return $value !== '';
}

function v_email(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

// Character counts, not bytes, to match the VARCHAR(n) limits in db/schema.sql.
// Without these the database rejects the insert in strict mode and the client
// gets a fatal error instead of a message.
function v_max(string $value, int $max): bool
{
    return mb_strlen($value) <= $max;
}

function v_min(string $value, int $min): bool
{
    return mb_strlen($value) >= $min;
}

function v_phone(string $value): bool
{
    // Indonesian numbers get typed with a +62 prefix and assorted separators.
    return preg_match('/^[0-9+\-. ()]{7,30}$/', $value) === 1;
}
