<?php require_once __DIR__ . '/../../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/order_queries.php';

$db      = db();
$userId  = (int) auth_user()['id'];
$orderId = get_int('id', 0);

$order = order_find_with_details($db, $orderId, $userId);

if ($order === null) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('/klien/orders/');
}

$title = 'Detail ' . $order['invoice_number'];

ob_start();
require __DIR__ . '/../../../app/views/klien/orders/detail.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';

