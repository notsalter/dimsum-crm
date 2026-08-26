<?php

require_once __DIR__ . '/helpers.php';

// The token lives in the session, so reaching $_SESSION has to be enough to
// include this file. Shared with the session flash.php and auth.php use.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// One token per session, per PRD §2.1 — it is not rotated per form, so a client
// with two tabs open can submit either of them.
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $submitted = $_POST['_csrf'] ?? '';

    // hash_equals compares in constant time; is_string guards against a
    // _csrf[]= array, which would make hash_equals throw rather than fail.
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit("403 Forbidden — token CSRF tidak valid.\n");
    }
}
