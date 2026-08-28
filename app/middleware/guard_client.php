<?php

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/db.php';

if (!auth_check()) {
    redirect('/login.php');
}

if (auth_role() !== 'client') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("403 Forbidden — halaman ini hanya untuk klien.\n");
}

// Guard against stale session if database was reseeded or account removed
$stmt = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'client' LIMIT 1");
$stmt->execute([(int) auth_user()['id']]);
if ($stmt->fetch() === false) {
    auth_logout();
    redirect('/login.php');
}
