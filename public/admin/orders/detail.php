<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/order_queries.php';
require_once __DIR__ . '/../../../app/services/orders.php';
require_once __DIR__ . '/../../../app/services/capacity.php';

$db = db();
$orderId = get_int('id', 0);

$order = order_find_with_details($db, $orderId);

if ($order === null) {
    flash('Pesanan tidak ditemukan.', 'error');
    redirect('/admin/orders/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post_string('action');

    try {
        if ($action === 'verify') {
            verify_order($db, $orderId, (int) auth_user()['id']);
            flash('Pesanan ' . $order['invoice_number'] . ' berhasil diverifikasi dan masuk tahap produksi.');
        } elseif ($action === 'reject') {
            $reason = post_string('rejection_reason');
            reject_order($db, $orderId, $reason);
            flash('Pesanan ' . $order['invoice_number'] . ' telah ditolak dengan alasan yang tercatat.', 'error');
        } elseif ($action === 'complete') {
            complete_order($db, $orderId);
            flash('Pesanan ' . $order['invoice_number'] . ' telah ditandai Selesai.');
        } elseif ($action === 'cancel') {
            cancel_order($db, $orderId);
            flash('Pesanan ' . $order['invoice_number'] . ' telah dibatalkan.', 'info');
        } else {
            flash('Aksi status tidak valid.', 'error');
        }
    } catch (CapacityException $ex) {
        flash($ex->getMessage(), 'error');
    } catch (InvalidArgumentException $ex) {
        flash($ex->getMessage(), 'error');
    } catch (Throwable $ex) {
        flash('Terjadi kesalahan: ' . $ex->getMessage(), 'error');
    }

    redirect('/admin/orders/detail.php?id=' . $orderId);
}

$title = 'Detail ' . $order['invoice_number'];

ob_start();
require __DIR__ . '/../../../app/views/admin/orders/detail.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
