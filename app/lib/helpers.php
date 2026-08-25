<?php

function e(mixed $value): string
{
    // ENT_SUBSTITUTE: without it a single malformed UTF-8 byte makes the whole
    // string return empty, and the field silently vanishes from the page.
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function rupiah(mixed $amount): string
{
    // Cast to float for display only. Money is DECIMAL and arrives from PDO as a
    // string; arithmetic and comparisons must not go through this function.
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function old(string $field, string $default = ''): string
{
    static $input = null;

    if ($input === null) {
        // Lifted out of the session on first read so the values repopulate the
        // form once, rather than reappearing over a later corrected submission.
        $input = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }

    return (string) ($input[$field] ?? $default);
}
