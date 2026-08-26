<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/services/products.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/plain; charset=utf-8');
    exit("405 Method Not Allowed\n");
}

csrf_verify();

$db      = db();
$id      = (int) post_string('id');
$product = product_find($db, $id);

if ($product === null) {
    flash('Produk tidak ditemukan.', 'error');
    redirect('/admin/products/');
}

try {
    product_delete($db, $id);
    flash('Produk "' . $product['name'] . '" dihapus.');
} catch (PDOException $ex) {
    // 23000 here is order_items.product_id RESTRICT (PRD §7.4): the product is on
    // an order, and removing it would leave that line pointing at nothing.
    if ($ex->getCode() !== '23000') {
        throw $ex;
    }

    flash(
        'Produk "' . $product['name'] . '" tidak dapat dihapus karena sudah dipakai pada pesanan.',
        'error'
    );
}

redirect('/admin/products/');
