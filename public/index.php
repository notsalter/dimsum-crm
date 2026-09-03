<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/auth.php';
require_once __DIR__ . '/../app/lib/helpers.php';
require_once __DIR__ . '/../app/lib/flash.php';
require_once __DIR__ . '/../app/services/products.php';

$db = db();

$allProducts = products_all($db);
$paxProduct  = null;
$gedeProduct = null;
foreach ($allProducts as $p) {
    if ($p['name'] === 'Kotak Pax Isi Lengkap') {
        $paxProduct = $p;
    } elseif ($p['name'] === 'Kotak Gede (Platter)') {
        $gedeProduct = $p;
    }
}

if (auth_check()) {
    $orderUrl   = auth_is_admin() ? '/admin/orders/create.php' : '/klien/checkout.php';
    $orderLabel = auth_is_admin() ? 'Catat Pesanan Walk-in' : 'Mulai Pesan Katering (BYOB)';
} else {
    $orderUrl   = '/register.php';
    $orderLabel = 'Pesan Sekarang & Rancang Menu';
}

$title = 'Katering Dimsum Jakarta — Solusi Katering Korporat & Acara Kantor';

ob_start();
require __DIR__ . '/../app/views/home/index.php';
$content = ob_get_clean();

require __DIR__ . '/../app/views/layouts/main.php';
