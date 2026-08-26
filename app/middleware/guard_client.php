<?php

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/helpers.php';

if (!auth_check()) {
    redirect('/login.php');
}

if (auth_role() !== 'client') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("403 Forbidden — halaman ini hanya untuk klien.\n");
}
