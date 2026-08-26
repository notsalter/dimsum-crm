<?php

require_once __DIR__ . '/../app/lib/auth.php';
require_once __DIR__ . '/../app/lib/csrf.php';
require_once __DIR__ . '/../app/lib/flash.php';
require_once __DIR__ . '/../app/lib/helpers.php';

// Logging out changes state, so it is not reachable by a link, a prefetch or an
// image tag on someone else's page.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/plain; charset=utf-8');
    exit("405 Method Not Allowed — gunakan tombol Keluar.\n");
}

csrf_verify();

// Order matters: auth_logout() empties the session, so the message has to be
// flashed after it, not before.
auth_logout();
flash('Anda telah keluar.');

redirect('/login.php');
