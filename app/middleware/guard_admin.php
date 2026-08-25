<?php

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/helpers.php';

// Anonymous visitors are sent to log in; a logged-in client is refused outright.
// Telling them to log in would be a lie — no account of theirs can see this.
if (!auth_check()) {
    redirect('/login.php');
}

if (!auth_is_admin()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("403 Forbidden — halaman ini hanya untuk admin.\n");
}
