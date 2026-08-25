<?php

// Flash data and old input survive a redirect in the session, so including this
// file has to be enough to reach $_SESSION. The auth layer shares this session.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flash_take(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $messages;
}

// Paired with old() in helpers.php: stash the rejected submission so the form
// can be redisplayed with the client's own values after a validation redirect.
function flash_old(array $input): void
{
    $_SESSION['_old'] = $input;
}
