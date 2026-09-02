<?php require_once __DIR__ . '/../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../app/lib/csrf.php';
require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';
require_once __DIR__ . '/../../app/lib/upload.php';
require_once __DIR__ . '/../../app/lib/validate.php';
require_once __DIR__ . '/../../app/lib/db.php';
require_once __DIR__ . '/../../app/services/orders.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

csrf_verify();
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($orderId === false || $orderId === null) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('/klien/orders/');
}

$proof = null;
try {
    $proof = upload_payment_proof($_FILES['payment_proof'] ?? []);
    resubmit_order(db(), (int) $orderId, (int) auth_user()['id'], $proof);
    flash('Bukti pembayaran berhasil diunggah ulang dan menunggu verifikasi.');
} catch (InvalidArgumentException | RuntimeException $ex) {
    if ($proof !== null) {
        @unlink(__DIR__ . '/../../storage/payment_proofs/' . $proof);
    }
    flash($ex->getMessage(), 'error');
    if ($ex->getMessage() === 'Pesanan tidak ditemukan.') {
        redirect('/klien/orders/');
    }
}

redirect('/klien/orders/detail.php?id=' . $orderId);
