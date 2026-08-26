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

const TEST_CLIENT_INV_A = 'INV/20990201/801';
const TEST_CLIENT_INV_B = 'INV/20990201/802';

function cleanup_client_fixtures(PDO $db): void
{
    $db->prepare("DELETE FROM orders WHERE invoice_number IN ('" . TEST_CLIENT_INV_A . "', '" . TEST_CLIENT_INV_B . "')")->execute();
    $db->prepare("DELETE FROM users WHERE email IN ('client_a_test@test.test', 'client_b_test@test.test')")->execute();
}

cleanup_client_fixtures($db);

echo '-- Client Order Views & Isolation Tests (S13) --', PHP_EOL, PHP_EOL;

try {
    // 1. File existence & guard checks
    echo '-- 1. File presence and role guards --', PHP_EOL;
    check('public/klien/orders/index.php exists', file_exists(__DIR__ . '/../public/klien/orders/index.php'));
    check('public/klien/orders/detail.php exists', file_exists(__DIR__ . '/../public/klien/orders/detail.php'));
    check('app/views/klien/orders/index.php exists', file_exists(__DIR__ . '/../app/views/klien/orders/index.php'));
    check('app/views/klien/orders/detail.php exists', file_exists(__DIR__ . '/../app/views/klien/orders/detail.php'));

    $listFirstLine = trim(fgets(fopen(__DIR__ . '/../public/klien/orders/index.php', 'r')));
    check('klien/orders/index.php has guard_client.php on line 1', str_contains($listFirstLine, 'guard_client.php'), $listFirstLine);

    $detailFirstLine = trim(fgets(fopen(__DIR__ . '/../public/klien/orders/detail.php', 'r')));
    check('klien/orders/detail.php has guard_client.php on line 1', str_contains($detailFirstLine, 'guard_client.php'), $detailFirstLine);

    // 2. Create two client accounts to test strict ownership isolation
    echo PHP_EOL, '-- 2. Client Isolation Verification --', PHP_EOL;
    $userStmt = $db->prepare(
        "INSERT INTO users (name, business_name, email, role, password)
         VALUES (:name, :bname, :email, 'client', 'dummy_hash')"
    );

    $userStmt->execute([
        'name'  => 'Client A PIC',
        'bname' => 'PT Client A',
        'email' => 'client_a_test@test.test',
    ]);
    $clientAId = (int) $db->lastInsertId();

    $userStmt->execute([
        'name'  => 'Client B PIC',
        'bname' => 'PT Client B',
        'email' => 'client_b_test@test.test',
    ]);
    $clientBId = (int) $db->lastInsertId();

    $product = $db->query("SELECT id FROM products LIMIT 1")->fetch();
    $productId = (int) $product['id'];

    // Insert Order for Client A (status: Ditolak with rejection reason)
    $orderStmt = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, status, rejection_reason, payment_proof)
         VALUES (:inv, :uid, NOW(), '2099-02-10', 'GoSend', 20, 80000.00, 0, 'Ditolak', 'Nominal transfer tidak sesuai', 'proof_a.jpg')"
    );
    $orderStmt->execute([
        'inv' => TEST_CLIENT_INV_A,
        'uid' => $clientAId,
    ]);
    $orderAId = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 4, 80000.00)"
    )->execute(['oid' => $orderAId, 'pid' => $productId]);

    // Insert Order for Client B (status: Menunggu Verifikasi)
    $orderStmt->execute([
        'inv' => TEST_CLIENT_INV_B,
        'uid' => $clientBId,
    ]);
    $orderBId = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 2, 40000.00)"
    )->execute(['oid' => $orderBId, 'pid' => $productId]);

    // Test Client A list: should only return Client A orders
    $ordersClientA = orders_page($db, ['user_id' => $clientAId], 10, 0);
    check('Client A list returns exactly 1 order', count($ordersClientA) === 1);
    check('Client A order list contains TEST_CLIENT_INV_A', $ordersClientA[0]['invoice_number'] === TEST_CLIENT_INV_A);

    // Test Client B list: should only return Client B orders
    $ordersClientB = orders_page($db, ['user_id' => $clientBId], 10, 0);
    check('Client B list returns exactly 1 order', count($ordersClientB) === 1);
    check('Client B order list contains TEST_CLIENT_INV_B', $ordersClientB[0]['invoice_number'] === TEST_CLIENT_INV_B);

    // Cross-client access test: Client A trying to fetch Client B's order
    echo PHP_EOL, '-- 3. Cross-client detail protection --', PHP_EOL;
    $crossAccessAtoB = order_find_with_details($db, $orderBId, $clientAId);
    check('Client A accessing Client B order returns null', $crossAccessAtoB === null);

    $crossAccessBtoA = order_find_with_details($db, $orderAId, $clientBId);
    check('Client B accessing Client A order returns null', $crossAccessBtoA === null);

    // Legitimate detail access
    $detailA = order_find_with_details($db, $orderAId, $clientAId);
    check('Client A accessing own order succeeds', $detailA !== null && $detailA['invoice_number'] === TEST_CLIENT_INV_A);
    check('Order A detail includes items', isset($detailA['items']) && count($detailA['items']) === 1);
    check('Order A detail includes rejection_reason', $detailA['rejection_reason'] === 'Nominal transfer tidak sesuai');
    check('Order A detail has status Ditolak', $detailA['status'] === 'Ditolak');

} finally {
    cleanup_client_fixtures($db);
}

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED:', PHP_EOL;

    foreach ($failures as $failure) {
        echo '  - ', $failure, PHP_EOL;
    }

    exit(1);
}

echo 'all client order view checks passed', PHP_EOL;
exit(0);

