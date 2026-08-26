<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/services/order_queries.php';

$failures = [];

function check(string $label, bool $passed, string $detail = ''): void
{
    global $failures;

    echo $passed ? 'PASS  ' : 'FAIL  ', $label;

    if ($detail !== '') {
        echo '  [', $detail, ']';
    }

    echo PHP_EOL;

    if (!$passed) {
        $failures[] = $label;
    }
}

$db = db();

const TEST_ORDER_INV1 = 'INV/20990101/901';
const TEST_ORDER_INV2 = 'INV/20990101/902';
const TEST_DELIVERY_DATE = '2099-01-20';

function cleanup_fixtures(PDO $db): void
{
    $db->prepare("DELETE FROM orders WHERE invoice_number IN ('" . TEST_ORDER_INV1 . "', '" . TEST_ORDER_INV2 . "')")->execute();
}

cleanup_fixtures($db);

echo '-- Admin Order Queue & Query Service Tests (S11) --', PHP_EOL, PHP_EOL;

try {
    // 1. File existence & guard checks
    echo '-- 1. File presence and role guards --', PHP_EOL;
    check('app/services/order_queries.php exists', file_exists(__DIR__ . '/../app/services/order_queries.php'));
    check('public/admin/orders/index.php exists', file_exists(__DIR__ . '/../public/admin/orders/index.php'));
    check('public/admin/orders/detail.php exists', file_exists(__DIR__ . '/../public/admin/orders/detail.php'));
    check('app/views/admin/orders/index.php exists', file_exists(__DIR__ . '/../app/views/admin/orders/index.php'));
    check('app/views/admin/orders/detail.php exists', file_exists(__DIR__ . '/../app/views/admin/orders/detail.php'));

    $queueFirstLine = trim(fgets(fopen(__DIR__ . '/../public/admin/orders/index.php', 'r')));
    check('orders/index.php has guard_admin.php on line 1', str_contains($queueFirstLine, 'guard_admin.php'), $queueFirstLine);

    $detailFirstLine = trim(fgets(fopen(__DIR__ . '/../public/admin/orders/detail.php', 'r')));
    check('orders/detail.php has guard_admin.php on line 1', str_contains($detailFirstLine, 'guard_admin.php'), $detailFirstLine);

    // 2. Insert test orders
    echo PHP_EOL, '-- 2. Querying orders with filters and pagination --', PHP_EOL;
    $client = $db->query("SELECT id FROM users WHERE role = 'client' LIMIT 1")->fetch();
    if ($client === false) {
        // Fallback to any user
        $userId = (int) $db->query("SELECT id FROM users LIMIT 1")->fetchColumn();
    } else {
        $userId = (int) $client['id'];
    }

    $product = $db->query("SELECT id FROM products LIMIT 1")->fetch();
    $productId = (int) $product['id'];

    // Insert Order 1: Menunggu Verifikasi
    $stmt1 = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, status, payment_proof, notes)
         VALUES (:inv, :uid, NOW(), :deliv_date, 'GoSend', 25, 100000.00, 0, 'Menunggu Verifikasi', 'test_proof.jpg', 'Catatan test 1')"
    );
    $stmt1->execute([
        'inv'        => TEST_ORDER_INV1,
        'uid'        => $userId,
        'deliv_date' => TEST_DELIVERY_DATE,
    ]);
    $orderId1 = (int) $db->lastInsertId();

    // Insert Item for Order 1
    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 5, 100000.00)"
    )->execute(['oid' => $orderId1, 'pid' => $productId]);

    // Insert Order 2: Diproses (different date)
    $stmt2 = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, status, payment_proof, notes)
         VALUES (:inv, :uid, NOW(), '2099-01-25', 'Pickup', 45, 185000.00, 0, 'Diproses', NULL, 'Catatan test 2')"
    );
    $stmt2->execute([
        'inv' => TEST_ORDER_INV2,
        'uid' => $userId,
    ]);
    $orderId2 = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 1, 185000.00)"
    )->execute(['oid' => $orderId2, 'pid' => $productId]);

    // Test counts with filters
    $countAll = orders_count($db);
    check('orders_count() returns total count', $countAll >= 2, 'count=' . $countAll);

    $countPending = orders_count($db, ['status' => 'Menunggu Verifikasi']);
    check('orders_count() with status filter finds at least 1', $countPending >= 1, 'pending=' . $countPending);

    $countDate = orders_count($db, ['delivery_date' => TEST_DELIVERY_DATE]);
    check('orders_count() with delivery_date filter finds exactly 1', $countDate === 1, 'date_count=' . $countDate);

    $countUser = orders_count($db, ['user_id' => $userId]);
    check('orders_count() with user_id filter works', $countUser >= 2, 'user_count=' . $countUser);

    // Test pagination & list fetch
    $page = orders_page($db, ['delivery_date' => TEST_DELIVERY_DATE], 10, 0);
    check('orders_page() retrieves filtered order', count($page) === 1 && $page[0]['invoice_number'] === TEST_ORDER_INV1);
    check('orders_page() joins client info', isset($page[0]['client_name']) && $page[0]['client_name'] !== '');

    // 3. Test order detail retrieval
    echo PHP_EOL, '-- 3. Single order detail retrieval --', PHP_EOL;
    $detail = order_find_with_details($db, $orderId1);
    check('order_find_with_details() finds order', $detail !== null && $detail['invoice_number'] === TEST_ORDER_INV1);
    check('order detail includes items array', isset($detail['items']) && count($detail['items']) === 1);
    check('item has product_name and subtotal', $detail['items'][0]['product_name'] !== '' && (float) $detail['items'][0]['subtotal'] === 100000.0);
    check('order detail includes client name and business_name', isset($detail['business_name']));

    // Test with user_id constraint (for S13 client protection)
    $detailWrongUser = order_find_with_details($db, $orderId1, $userId + 999);
    check('order_find_with_details() with wrong userId returns null', $detailWrongUser === null);

    $detailCorrectUser = order_find_with_details($db, $orderId1, $userId);
    check('order_find_with_details() with matching userId returns order', $detailCorrectUser !== null);

    // Non-existent ID
    check('order_find_with_details() with non-existent id returns null', order_find_with_details($db, 9999999) === null);
} finally {
    cleanup_fixtures($db);
}

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED:', PHP_EOL;

    foreach ($failures as $failure) {
        echo '  - ', $failure, PHP_EOL;
    }

    exit(1);
}

echo 'all order queue checks passed', PHP_EOL;
exit(0);

