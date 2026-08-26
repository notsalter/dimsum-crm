<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/services/invoice.php';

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

const TEST_INV_A = 'INV/20990301/701';
const TEST_INV_PROMO = 'INV/20990301/702';

function cleanup_invoice_fixtures(PDO $db): void
{
    $db->prepare("DELETE FROM orders WHERE invoice_number IN ('" . TEST_INV_A . "', '" . TEST_INV_PROMO . "')")->execute();
    $db->prepare("DELETE FROM users WHERE email IN ('inv_client_a@test.test', 'inv_client_b@test.test')")->execute();
}

cleanup_invoice_fixtures($db);

echo '-- Native Invoice & Print View Tests (S15) --', PHP_EOL, PHP_EOL;

try {
    // 1. File presence checks
    echo '-- 1. File Presence and Endpoints --', PHP_EOL;
    check('app/services/invoice.php exists', file_exists(__DIR__ . '/../app/services/invoice.php'));
    check('public/invoice.php exists', file_exists(__DIR__ . '/../public/invoice.php'));
    check('app/views/invoice/print.php exists', file_exists(__DIR__ . '/../app/views/invoice/print.php'));

    $controllerCode = file_get_contents(__DIR__ . '/../public/invoice.php');
    check('public/invoice.php requires auth.php', str_contains($controllerCode, 'auth.php'));
    check('public/invoice.php checks auth_check()', str_contains($controllerCode, 'auth_check()'));

    $viewCode = file_get_contents(__DIR__ . '/../app/views/invoice/print.php');
    check('app/views/invoice/print.php includes @media print CSS', str_contains($viewCode, '@media print'));
    check('app/views/invoice/print.php includes .no-print class', str_contains($viewCode, 'no-print'));

    // 2. Setup test data
    echo PHP_EOL, '-- 2. Data Assembly & Calculation --', PHP_EOL;
    $userStmt = $db->prepare(
        "INSERT INTO users (name, business_name, email, phone, company_address, role, password)
         VALUES (:name, :bname, :email, :phone, :addr, 'client', 'dummy_hash')"
    );

    $userStmt->execute([
        'name'  => 'Budi PIC',
        'bname' => 'PT Maju Bersama',
        'email' => 'inv_client_a@test.test',
        'phone' => '08123456789',
        'addr'  => 'Gedung Wisma 46 Lt. 12, Jakarta',
    ]);
    $clientAId = (int) $db->lastInsertId();

    $userStmt->execute([
        'name'  => 'Siti PIC',
        'bname' => 'CV Mandiri Sejahtera',
        'email' => 'inv_client_b@test.test',
        'phone' => '08987654321',
        'addr'  => 'Ruko Blok M, Jakarta',
    ]);
    $clientBId = (int) $db->lastInsertId();

    $pSteam = $db->query("SELECT id FROM products WHERE name = 'Siomay' LIMIT 1")->fetch();
    $pPromoBox = $db->query("SELECT id FROM products WHERE name = '" . LARGE_BOX_PRODUCT_NAME . "' LIMIT 1")->fetch();
    $steamId = (int) $pSteam['id'];
    $promoBoxId = (int) $pPromoBox['id'];

    // Order 1: Regular order with small box fee (5 steam @ 4000 = 20,000 + 1,000 box fee = 21,000)
    $stmt1 = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, status, notes)
         VALUES (:inv, :uid, '2099-03-01 10:00:00', '2099-03-05', 'Kurir Toko', 5, 21000.00, 0, 'Menunggu Verifikasi', 'Catatan test invoice')"
    );
    $stmt1->execute(['inv' => TEST_INV_A, 'uid' => $clientAId]);
    $order1Id = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 5, 20000.00)"
    )->execute(['oid' => $order1Id, 'pid' => $steamId]);

    // Order 2: Promo order with Kotak Besar line item at 0.00
    $stmt2 = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, status, notes)
         VALUES (:inv, :uid, '2099-03-01 11:00:00', '2099-03-06', 'GoSend', 40, 160000.00, 1, 'Diproses', 'Harap tepat waktu')"
    );
    $stmt2->execute(['inv' => TEST_INV_PROMO, 'uid' => $clientAId]);
    $order2Id = (int) $db->lastInsertId();

    // Food item
    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 40, 160000.00)"
    )->execute(['oid' => $order2Id, 'pid' => $steamId]);

    // Promo box item (0.00)
    $db->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, subtotal)
         VALUES (:oid, :pid, 1, 0.00)"
    )->execute(['oid' => $order2Id, 'pid' => $promoBoxId]);

    // Test invoice assembly on Order 1
    $data1 = invoice_assemble($db, $order1Id, $clientAId, false);
    check('invoice_assemble returns array', is_array($data1));
    check('seller info populated', isset($data1['seller']['name']) && $data1['seller']['name'] === 'Dimsum Jakarta');
    check('client info populated', $data1['client']['client_name'] === 'Budi PIC' && $data1['client']['business_name'] === 'PT Maju Bersama');
    check('order invoice number matches', $data1['order']['invoice_number'] === TEST_INV_A);
    check('delivery method matches', $data1['order']['delivery_method'] === 'Kurir Toko');
    check('notes populated', $data1['order']['notes'] === 'Catatan test invoice');
    check('derived box fee is 1000', $data1['financials']['box_fee'] === 1000.0, 'fee=' . $data1['financials']['box_fee']);
    check('total amount is 21000', $data1['financials']['total_amount'] === 21000.0);
    check('1 line item present', count($data1['items']) === 1);

    // Test invoice assembly on Promo Order 2
    echo PHP_EOL, '-- 3. Promo Packaging Line Item Assembly --', PHP_EOL;
    $data2 = invoice_assemble($db, $order2Id, $clientAId, false);
    check('promo order has 2 line items', count($data2['items']) === 2);
    
    $promoLineFound = false;
    foreach ($data2['items'] as $it) {
        if ($it['is_promo_box'] && (float) $it['subtotal'] === 0.0) {
            $promoLineFound = true;
            check('promo line has 0.00 subtotal', (float) $it['subtotal'] === 0.0);
            check('promo line quantity is 1', $it['quantity'] === 1);
        }
    }
    check('promo box line included in assembled items', $promoLineFound);
    check('box fee for promo order is 0.00', $data2['financials']['box_fee'] === 0.0);
    check('promo_applied is true', $data2['financials']['promo_applied'] === true);

    // 4. Access Control
    echo PHP_EOL, '-- 4. Access Control (Owning Client & Admin Only) --', PHP_EOL;
    $crossClientAccess = invoice_assemble($db, $order1Id, $clientBId, false);
    check('non-owning client access is refused (returns null)', $crossClientAccess === null);

    $owningClientAccess = invoice_assemble($db, $order1Id, $clientAId, false);
    check('owning client access is granted', $owningClientAccess !== null);

    $adminAccess = invoice_assemble($db, $order1Id, null, true);
    check('admin access is granted without userId scoping', $adminAccess !== null);

} finally {
    cleanup_invoice_fixtures($db);
}

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED:', PHP_EOL;

    foreach ($failures as $failure) {
        echo '  - ', $failure, PHP_EOL;
    }

    exit(1);
}

echo 'all invoice checks passed', PHP_EOL;
exit(0);
