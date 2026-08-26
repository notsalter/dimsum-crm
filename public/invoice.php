<?php require_once __DIR__ . '/../app/lib/auth.php';

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/helpers.php';
require_once __DIR__ . '/../app/services/invoice.php';

if (!auth_check()) {
    redirect('/login.php');
}

$user    = auth_user();
$isAdmin = auth_is_admin();
$userId  = (int) $user['id'];

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($orderId === false || $orderId === null) {
    $orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

if ($orderId === false || $orderId === null) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Invoice Tidak Ditemukan</title></head><body style="font-family: sans-serif; padding: 40px; text-align: center;"><h1>404</h1><p>ID Pesanan tidak valid.</p><a href="/">Kembali</a></body></html>';
    exit;
}

$invoice = invoice_assemble(db(), $orderId, $userId, $isAdmin);

if ($invoice === null) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Invoice Tidak Ditemukan</title></head><body style="font-family: sans-serif; padding: 40px; text-align: center;"><h1>404</h1><p>Invoice pesanan tidak ditemukan atau Anda tidak memiliki akses ke pesanan ini.</p><a href="/">Kembali</a></body></html>';
    exit;
}

require __DIR__ . '/../app/views/invoice/print.php';

