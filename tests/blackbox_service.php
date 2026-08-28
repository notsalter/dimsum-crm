<?php

// Executes the service-layer rows of docs/BLACKBOX_TESTS.md against the live
// database. Fixtures are confined to @bbx.test accounts, 2099 capacity dates and
// BBX/ invoice numbers so the S20 demo dataset is never touched; the finally
// block removes them whatever happens.

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/orders.php';
require_once __DIR__ . '/../app/services/capacity.php';
require_once __DIR__ . '/../app/services/interactions.php';
require_once __DIR__ . '/../app/services/invoice.php';
require_once __DIR__ . '/../app/services/rfm.php';

$db = db();
$failures = [];

function row(string $id, bool $passed, string $actual): void
{
    global $failures;

    echo $id, "\t", $passed ? 'PASS' : 'FAIL', "\t", $actual, PHP_EOL;

    if (!$passed) {
        $failures[] = $id;
    }
}

function thrown(callable $call): ?Throwable
{
    try {
        $call();
    } catch (Throwable $ex) {
        return $ex;
    }

    return null;
}

function bbx_client(PDO $db, string $email, string $name, string $business): int
{
    $stmt = $db->prepare(
        "INSERT INTO users (name, business_name, email, phone, company_address, role, password)
         VALUES (?, ?, ?, '081200000000', 'Jl. Uji Coba No. 1', 'client', ?)"
    );
    $stmt->execute([$name, $business, $email, password_hash('password123', PASSWORD_DEFAULT)]);

    return (int) $db->lastInsertId();
}

// Hand-written order rows for transition and RFM scenarios: create_order() always
// produces 'Menunggu Verifikasi', and these need arbitrary start states and
// backdated order_date values.
function bbx_order(PDO $db, string $invoice, int $userId, string $date, int $pcs, string $amount, string $status, ?string $orderDate = null): int
{
    $stmt = $db->prepare(
        'INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, payment_proof, status)
         VALUES (?, ?, ?, ?, \'Pickup\', ?, ?, 0, \'bbx-proof.jpg\', ?)'
    );
    $stmt->execute([$invoice, $userId, $orderDate ?? date('Y-m-d H:i:s'), $date, $pcs, $amount, $status]);

    return (int) $db->lastInsertId();
}

function bbx_status(PDO $db, int $orderId): string
{
    $stmt = $db->prepare('SELECT status FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);

    return (string) $stmt->fetchColumn();
}

function bbx_booked(PDO $db, string $date): int
{
    $stmt = $db->prepare('SELECT booked_pcs FROM production_capacities WHERE capacity_date = ?');
    $stmt->execute([$date]);

    return (int) $stmt->fetchColumn();
}

function bbx_cleanup(PDO $db): void
{
    $db->exec("DELETE FROM orders WHERE invoice_number LIKE 'BBX/%'");
    $db->exec("DELETE FROM users WHERE email LIKE '%@bbx.test'");
    $db->exec("DELETE FROM production_capacities WHERE capacity_date LIKE '2099-%'");
}

bbx_cleanup($db);

$adminId  = (int) $db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
$siomayId = (int) $db->query("SELECT id FROM products WHERE name = 'Siomay' LIMIT 1")->fetchColumn();
$lumpiaId = (int) $db->query("SELECT id FROM products WHERE name = 'Lumpia' LIMIT 1")->fetchColumn();
$plattrId = (int) $db->query("SELECT id FROM products WHERE name = 'Kotak Gede (Platter)' LIMIT 1")->fetchColumn();
$boxId    = order_large_box_id($db);

try {
    $clientA = bbx_client($db, 'a@bbx.test', 'Uji Satu', 'PT Uji Satu');
    $clientB = bbx_client($db, 'b@bbx.test', 'Uji Dua', 'PT Uji Dua');

    // ---------- D. Kapasitas produksi (PRD §4) ----------

    $capDate = '2099-03-01';

    $remaining = capacity_remaining($db, $capDate);
    row('D1', $remaining === DEFAULT_CAPACITY, 'capacity_remaining("' . $capDate . '") = ' . $remaining);

    capacity_commit($db, $capDate, 100);
    row('D2', bbx_booked($db, $capDate) === 100 && capacity_remaining($db, $capDate) === 200,
        'booked_pcs = ' . bbx_booked($db, $capDate) . ', remaining = ' . capacity_remaining($db, $capDate));

    $ex = thrown(static fn () => capacity_commit($db, $capDate, 250));
    row('D3', $ex instanceof CapacityException && bbx_booked($db, $capDate) === 100,
        get_class($ex ?? new stdClass()) . ': ' . ($ex?->getMessage() ?? 'nothing thrown')
        . ' | booked_pcs tetap ' . bbx_booked($db, $capDate));

    capacity_commit($db, $capDate, 200);
    row('D4', bbx_booked($db, $capDate) === 300 && capacity_remaining($db, $capDate) === 0,
        'booked_pcs = ' . bbx_booked($db, $capDate) . ', remaining = ' . capacity_remaining($db, $capDate));

    $ex = thrown(static fn () => capacity_commit($db, $capDate, 1));
    row('D5', $ex instanceof CapacityException, ($ex === null ? 'nothing thrown' : $ex->getMessage()));

    capacity_release($db, $capDate, 200);
    row('D6', bbx_booked($db, $capDate) === 100 && capacity_remaining($db, $capDate) === 200,
        'booked_pcs = ' . bbx_booked($db, $capDate) . ', remaining = ' . capacity_remaining($db, $capDate));

    capacity_override($db, $capDate, 500, 'Tambahan shift malam untuk acara korporat');
    $stmt = $db->prepare('SELECT max_pcs, override_reason FROM production_capacities WHERE capacity_date = ?');
    $stmt->execute([$capDate]);
    $overridden = $stmt->fetch();
    row('D7', (int) $overridden['max_pcs'] === 500 && $overridden['override_reason'] === 'Tambahan shift malam untuk acara korporat',
        'max_pcs = ' . $overridden['max_pcs'] . ', override_reason = "' . $overridden['override_reason'] . '"');

    $ex = thrown(static fn () => capacity_override($db, $capDate, 400, '   '));
    $stmt->execute([$capDate]);
    row('D8', $ex instanceof InvalidArgumentException && (int) $stmt->fetch()['max_pcs'] === 500,
        ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()) . ' | max_pcs tetap 500');

    $ex = thrown(static fn () => capacity_commit($db, $capDate, 0));
    row('D9', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    // ---------- E. Pembuatan pesanan (PRD §2.2) ----------

    $orderDate = '2099-04-01';

    $tamperedId = create_order($db, $clientA, [
        'lines'           => [['product_id' => $siomayId, 'quantity' => '5']],
        'delivery_date'   => $orderDate,
        'delivery_method' => 'Pickup',
        'total_amount'    => 1,
        'total_pcs'       => 1,
        'status'          => 'Selesai',
        'promo_applied'   => 1,
    ]);
    $stmt = $db->prepare('SELECT invoice_number, total_amount, total_pcs, status, promo_applied FROM orders WHERE id = ?');
    $stmt->execute([$tamperedId]);
    $tampered = $stmt->fetch();
    row('E1', $tampered['total_amount'] === '21000.00' && (int) $tampered['total_pcs'] === 5
        && $tampered['status'] === 'Menunggu Verifikasi' && (int) $tampered['promo_applied'] === 0,
        'total_amount = ' . $tampered['total_amount'] . ', total_pcs = ' . $tampered['total_pcs']
        . ', status = ' . $tampered['status'] . ', promo_applied = ' . $tampered['promo_applied']);

    $secondId = create_order($db, $clientA, [
        'lines'           => [['product_id' => $siomayId, 'quantity' => '5']],
        'delivery_date'   => $orderDate,
        'delivery_method' => 'GoSend',
    ]);
    $stmt->execute([$secondId]);
    $second = $stmt->fetch();
    $seqPattern = '#^INV/' . date('Ymd') . '/\d{3}$#';
    row('E2', preg_match($seqPattern, $tampered['invoice_number']) === 1
        && preg_match($seqPattern, $second['invoice_number']) === 1
        && (int) substr($second['invoice_number'], -3) === (int) substr($tampered['invoice_number'], -3) + 1,
        $tampered['invoice_number'] . ' lalu ' . $second['invoice_number']);

    $promoId = create_order($db, $clientA, [
        'lines'           => [['product_id' => $lumpiaId, 'quantity' => '30']],
        'delivery_date'   => $orderDate,
        'delivery_method' => 'Pickup',
    ]);
    $stmt->execute([$promoId]);
    $promo = $stmt->fetch();
    $itemStmt = $db->prepare(
        'SELECT oi.product_id, oi.quantity, oi.subtotal, p.name, p.pcs_per_unit
         FROM order_items oi JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ? ORDER BY oi.id'
    );
    $itemStmt->execute([$promoId]);
    $promoItems = $itemStmt->fetchAll();
    $promoLine = $promoItems[1] ?? null;
    row('E3', (int) $promo['promo_applied'] === 1 && $promo['total_amount'] === '150000.00'
        && (int) $promo['total_pcs'] === 30 && count($promoItems) === 2
        && $promoLine['name'] === LARGE_BOX_PRODUCT_NAME && $promoLine['subtotal'] === '0.00'
        && (int) $promoLine['quantity'] === 1 && (int) $promoLine['pcs_per_unit'] === 0,
        'promo_applied = ' . $promo['promo_applied'] . ', total_amount = ' . $promo['total_amount']
        . ', total_pcs = ' . $promo['total_pcs'] . ', baris = ' . count($promoItems)
        . ', kemasan = "' . $promoLine['name'] . '" qty ' . $promoLine['quantity']
        . ' subtotal ' . $promoLine['subtotal'] . ' pcs_per_unit ' . $promoLine['pcs_per_unit']);

    $ex = thrown(static fn () => create_order($db, $clientA, [
        'lines'           => [['product_id' => $boxId, 'quantity' => '1']],
        'delivery_date'   => $orderDate,
        'delivery_method' => 'Pickup',
    ]));
    row('E4', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    $ex = thrown(static fn () => create_order($db, $clientA, [
        'lines'           => [['product_id' => $siomayId, 'quantity' => '5']],
        'delivery_date'   => $orderDate,
        'delivery_method' => 'Ojek Online',
    ]));
    row('E5', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    $ex = thrown(static fn () => create_order($db, $clientA, [
        'lines'           => [['product_id' => $siomayId, 'quantity' => '5']],
        'delivery_date'   => '2099-02-30',
        'delivery_method' => 'Pickup',
    ]));
    row('E6', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    // FK RESTRICT on order_items.product_id makes the second insert of the
    // transaction fail, which is the failure mode the rollback exists for.
    $ordersBefore = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $itemsBefore  = (int) $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn();
    $ex = thrown(static fn () => order_insert($db, $clientA, $orderDate, 'Pickup', null, null, [
        'items' => [
            ['product_id' => $siomayId, 'quantity' => 5, 'subtotal' => 20000.00],
            ['product_id' => 999999,    'quantity' => 1, 'subtotal' => 0.00],
        ],
        'total_pcs'     => 5,
        'total_amount'  => 21000.00,
        'promo_applied' => false,
    ]));
    $ordersAfter = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $itemsAfter  = (int) $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn();
    row('E7', $ex instanceof PDOException && $ordersAfter === $ordersBefore && $itemsAfter === $itemsBefore,
        ($ex === null ? 'nothing thrown' : get_class($ex) . ' SQLSTATE ' . $ex->getCode())
        . ' | orders ' . $ordersBefore . '->' . $ordersAfter . ', order_items ' . $itemsBefore . '->' . $itemsAfter);

    row('E8', capacity_remaining($db, $orderDate) === DEFAULT_CAPACITY,
        'tiga pesanan Menunggu Verifikasi pada ' . $orderDate . ', remaining = ' . capacity_remaining($db, $orderDate)
        . ' (PLAN.md D1: kuota baru dikomit saat verifikasi)');

    // ---------- G. Verifikasi & penolakan (PRD §8.4) ----------

    $verifyDate = '2099-05-01';
    $vId = bbx_order($db, 'BBX/VER/1', $clientA, $verifyDate, 50, '210000.00', 'Menunggu Verifikasi');

    verify_order($db, $vId, $adminId);
    $stmt = $db->prepare('SELECT status, verified_by, verified_at FROM orders WHERE id = ?');
    $stmt->execute([$vId]);
    $verified = $stmt->fetch();
    row('G1', $verified['status'] === 'Diproses' && (int) $verified['verified_by'] === $adminId
        && $verified['verified_at'] !== null && bbx_booked($db, $verifyDate) === 50,
        'status = ' . $verified['status'] . ', verified_by = ' . $verified['verified_by']
        . ', verified_at = ' . $verified['verified_at'] . ', booked_pcs = ' . bbx_booked($db, $verifyDate));

    $fullDate = '2099-05-02';
    $fId = bbx_order($db, 'BBX/VER/2', $clientA, $fullDate, 50, '210000.00', 'Menunggu Verifikasi');
    capacity_ensure_row($db, $fullDate);
    $db->prepare('UPDATE production_capacities SET max_pcs = 300, booked_pcs = 300 WHERE capacity_date = ?')->execute([$fullDate]);
    $ex = thrown(static fn () => verify_order($db, $fId, $adminId));
    row('G2', $ex instanceof CapacityException && bbx_status($db, $fId) === 'Menunggu Verifikasi' && bbx_booked($db, $fullDate) === 300,
        ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage())
        . ' | status tetap ' . bbx_status($db, $fId) . ', booked_pcs tetap ' . bbx_booked($db, $fullDate));

    $rId = bbx_order($db, 'BBX/REJ/1', $clientA, $verifyDate, 10, '42000.00', 'Menunggu Verifikasi');
    reject_order($db, $rId, 'Bukti transfer buram dan nominal tidak sesuai');
    $stmt = $db->prepare('SELECT status, rejection_reason FROM orders WHERE id = ?');
    $stmt->execute([$rId]);
    $rejected = $stmt->fetch();
    row('G3', $rejected['status'] === 'Ditolak' && $rejected['rejection_reason'] === 'Bukti transfer buram dan nominal tidak sesuai',
        'status = ' . $rejected['status'] . ', rejection_reason = "' . $rejected['rejection_reason'] . '"');

    $ex = thrown(static fn () => reject_order($db, $rId, '   '));
    row('G4', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    resubmit_order($db, $rId, $clientA, 'bbx-ulang.png');
    $stmt = $db->prepare('SELECT status, payment_proof, rejection_reason FROM orders WHERE id = ?');
    $stmt->execute([$rId]);
    $resubmitted = $stmt->fetch();
    row('G5', $resubmitted['status'] === 'Menunggu Verifikasi' && $resubmitted['payment_proof'] === 'bbx-ulang.png'
        && $resubmitted['rejection_reason'] === null,
        'status = ' . $resubmitted['status'] . ', payment_proof = ' . $resubmitted['payment_proof']
        . ', rejection_reason = ' . var_export($resubmitted['rejection_reason'], true));

    reject_order($db, $rId, 'Ditolak kembali untuk uji kepemilikan');
    $ex = thrown(static fn () => resubmit_order($db, $rId, $clientB, 'bbx-curi.png'));
    row('G6', $ex instanceof RuntimeException && bbx_status($db, $rId) === 'Ditolak',
        ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage())
        . ' | status tetap ' . bbx_status($db, $rId));

    $ex = thrown(static fn () => resubmit_order($db, $rId, $clientA, ''));
    row('G7', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    // ---------- H. Transisi status (PRD §5.3) ----------

    $expected = [
        'Menunggu Verifikasi' => ['Diproses', 'Ditolak', 'Dibatalkan'],
        'Ditolak'             => ['Menunggu Verifikasi', 'Dibatalkan'],
        'Diproses'            => ['Selesai', 'Dibatalkan'],
        'Selesai'             => [],
        'Dibatalkan'          => [],
    ];
    $statuses = array_keys($expected);
    $matrix = [];
    $matrixOk = true;

    foreach ($statuses as $from) {
        foreach ($statuses as $to) {
            $allowed  = in_array($to, $expected[$from], true);
            $accepted = thrown(static fn () => order_assert_transition($from, $to)) === null;
            if ($accepted !== $allowed) {
                $matrixOk = false;
                $matrix[] = $from . '->' . $to . ' MISMATCH';
            }
        }
    }
    row('H0', $matrixOk && ORDER_TRANSITIONS === $expected,
        '25 kombinasi status diuji, ' . (count($matrix) === 0 ? '0 penyimpangan' : implode(', ', $matrix))
        . '; ORDER_TRANSITIONS identik dengan PRD §5.3');

    $tDate = '2099-06-01';

    $t1 = bbx_order($db, 'BBX/T/1', $clientA, $tDate, 20, '84000.00', 'Menunggu Verifikasi');
    verify_order($db, $t1, $adminId);
    row('H1', bbx_status($db, $t1) === 'Diproses' && bbx_booked($db, $tDate) === 20,
        'Menunggu Verifikasi -> ' . bbx_status($db, $t1) . ', booked_pcs = ' . bbx_booked($db, $tDate));

    complete_order($db, $t1);
    row('H2', bbx_status($db, $t1) === 'Selesai' && bbx_booked($db, $tDate) === 20,
        'Diproses -> ' . bbx_status($db, $t1) . ', booked_pcs tetap ' . bbx_booked($db, $tDate)
        . ' (Selesai tidak melepas kuota)');

    $ex = thrown(static fn () => cancel_order($db, $t1));
    row('H3', $ex instanceof InvalidArgumentException && bbx_status($db, $t1) === 'Selesai',
        ($ex === null ? 'nothing thrown' : $ex->getMessage()) . ' | status tetap ' . bbx_status($db, $t1));

    $t2 = bbx_order($db, 'BBX/T/2', $clientA, $tDate, 30, '126000.00', 'Menunggu Verifikasi');
    verify_order($db, $t2, $adminId);
    $bookedBefore = bbx_booked($db, $tDate);
    cancel_order($db, $t2);
    row('H4', bbx_status($db, $t2) === 'Dibatalkan' && bbx_booked($db, $tDate) === $bookedBefore - 30,
        'Diproses -> ' . bbx_status($db, $t2) . ', booked_pcs ' . $bookedBefore . ' -> ' . bbx_booked($db, $tDate));

    $ex = thrown(static fn () => transition_order($db, $t2, 'Diproses'));
    row('H5', $ex instanceof InvalidArgumentException && bbx_status($db, $t2) === 'Dibatalkan',
        ($ex === null ? 'nothing thrown' : $ex->getMessage()) . ' | status tetap ' . bbx_status($db, $t2));

    $t3 = bbx_order($db, 'BBX/T/3', $clientA, $tDate, 5, '21000.00', 'Menunggu Verifikasi');
    cancel_order($db, $t3);
    row('H6', bbx_status($db, $t3) === 'Dibatalkan',
        'Menunggu Verifikasi -> ' . bbx_status($db, $t3) . ' (belum terverifikasi, tidak ada kuota untuk dilepas)');

    $t4 = bbx_order($db, 'BBX/T/4', $clientA, $tDate, 5, '21000.00', 'Ditolak');
    cancel_order($db, $t4);
    row('H7', bbx_status($db, $t4) === 'Dibatalkan', 'Ditolak -> ' . bbx_status($db, $t4));

    $t5 = bbx_order($db, 'BBX/T/5', $clientA, $tDate, 5, '21000.00', 'Menunggu Verifikasi');
    $ex = thrown(static fn () => transition_order($db, $t5, 'Selesai'));
    row('H8', $ex instanceof InvalidArgumentException && bbx_status($db, $t5) === 'Menunggu Verifikasi',
        ($ex === null ? 'nothing thrown' : $ex->getMessage()) . ' | status tetap ' . bbx_status($db, $t5));

    $ex = thrown(static fn () => transition_order($db, $t5, 'Dikirim'));
    row('H9', $ex !== null, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    $ex = thrown(static fn () => verify_order($db, 99999999, $adminId));
    row('H10', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    // ---------- I. Invoice (PRD §8.5) ----------

    $invPromo = invoice_assemble($db, $promoId, $clientA, false);
    $promoBoxLine = null;
    foreach ($invPromo['items'] as $item) {
        if ($item['is_promo_box']) {
            $promoBoxLine = $item;
        }
    }
    row('I1', $invPromo !== null && $invPromo['order']['promo_applied'] === true
        && $promoBoxLine !== null && $promoBoxLine['subtotal'] === 0.0
        && $invPromo['financials']['box_fee'] === 0.0
        && $invPromo['seller']['bank_account'] === '1234567890',
        'invoice_number = ' . $invPromo['order']['invoice_number']
        . ', baris promo "' . $promoBoxLine['product_name'] . '" subtotal ' . $promoBoxLine['subtotal']
        . ', box_fee = ' . $invPromo['financials']['box_fee']
        . ', bank = ' . $invPromo['seller']['bank_name'] . ' ' . $invPromo['seller']['bank_account']);

    $invPlain = invoice_assemble($db, $tamperedId, $clientA, false);
    row('I2', $invPlain['financials']['box_fee'] === 1000.0 && $invPlain['financials']['items_subtotal'] === 20000.0
        && $invPlain['financials']['total_amount'] === 21000.0 && $invPlain['order']['promo_applied'] === false,
        'items_subtotal = ' . $invPlain['financials']['items_subtotal']
        . ', box_fee turunan = ' . $invPlain['financials']['box_fee']
        . ', total_amount = ' . $invPlain['financials']['total_amount']);

    row('I3', invoice_assemble($db, $promoId, $clientB, false) === null,
        'invoice_assemble() untuk klien lain mengembalikan ' . var_export(invoice_assemble($db, $promoId, $clientB, false), true));

    row('I4', invoice_assemble($db, $promoId, $clientB, true) !== null,
        'admin (isAdmin = true) menerima invoice ' . invoice_assemble($db, $promoId, $clientB, true)['order']['invoice_number']);

    row('I5', invoice_assemble($db, 99999999, $clientA, false) === null,
        'id pesanan tidak ada mengembalikan ' . var_export(invoice_assemble($db, 99999999, $clientA, false), true));

    // ---------- J. Log interaksi (PRD §8.6) ----------

    $iId = interaction_create($db, $clientA, $adminId, 'follow_up', '  Follow-up penawaran katering meeting  ');
    $stmt = $db->prepare('SELECT user_id, admin_id, interaction_type, notes, interaction_date FROM client_interactions WHERE id = ?');
    $stmt->execute([$iId]);
    $interaction = $stmt->fetch();
    row('J1', (int) $interaction['user_id'] === $clientA && (int) $interaction['admin_id'] === $adminId
        && $interaction['interaction_type'] === 'follow_up'
        && $interaction['notes'] === 'Follow-up penawaran katering meeting',
        'user_id = ' . $interaction['user_id'] . ', admin_id = ' . $interaction['admin_id']
        . ', type = ' . $interaction['interaction_type'] . ', notes = "' . $interaction['notes']
        . '", interaction_date = ' . $interaction['interaction_date']);

    $ex = thrown(static fn () => interaction_create($db, $clientA, $adminId, 'promo_pribadi', 'Catatan uji'));
    row('J2', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    $ex = thrown(static fn () => interaction_create($db, $clientA, $adminId, 'follow_up', '   '));
    row('J3', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    $ex = thrown(static fn () => interaction_create($db, $adminId, $adminId, 'follow_up', 'Catatan uji'));
    row('J4', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    $ex = thrown(static fn () => interaction_create($db, $clientA, $clientB, 'follow_up', 'Catatan uji'));
    row('J5', $ex instanceof InvalidArgumentException, ($ex === null ? 'nothing thrown' : get_class($ex) . ': ' . $ex->getMessage()));

    foreach (INTERACTION_TYPES as $type) {
        interaction_create($db, $clientA, $adminId, $type, 'Uji jenis ' . $type);
    }
    row('J6', interactions_count($db, ['user_id' => $clientA]) === 5,
        'INTERACTION_TYPES = [' . implode(', ', INTERACTION_TYPES) . '], total tercatat untuk klien uji = '
        . interactions_count($db, ['user_id' => $clientA]));

    // ---------- K. RFM (PRD §9) ----------

    $bands = [
        [15, 8, '1000000.00', '555', 'Gold',   'Champions',            0],
        [16, 8, '1000000.00', '455', 'Gold',   'Champions',            0],
        [30, 5, '500000.00',  '444', 'Gold',   'Champions',            0],
        [31, 4, '250000.00',  '333', 'Silver', 'Loyal Customers',      0],
        [45, 3, '250000.00',  '333', 'Silver', 'Loyal Customers',      0],
        [46, 3, '100000.00',  '232', 'Silver', 'Loyal Customers',      1],
        [60, 3, '99999.99',   '231', 'Silver', 'Loyal Customers',      1],
        [61, 3, '250000.00',  '133', 'Silver', 'Loyal Customers',      1],
        [61, 2, '99999.99',   '121', 'Bronze', 'New / About to Sleep', 0],
        [9999, 1, '0.00',     '111', 'Bronze', 'New / About to Sleep', 0],
    ];
    $bandMismatch = [];

    foreach ($bands as [$r, $f, $m, $score, $tier, $segment, $atRisk]) {
        $got = rfm_score_dimensions($r, $f, $m);
        if ($got['rfm_score'] !== $score || $got['tier_label'] !== $tier
            || $got['segment_label'] !== $segment || $got['is_at_risk'] !== $atRisk) {
            $bandMismatch[] = "R{$r}/F{$f}/M{$m} -> {$got['rfm_score']} {$got['tier_label']} {$got['segment_label']} risk={$got['is_at_risk']}";
        }
    }
    row('K1', $bandMismatch === [],
        count($bands) . ' titik batas band R/F/M diuji, '
        . ($bandMismatch === [] ? '0 penyimpangan' : implode(' | ', $bandMismatch)));

    // Only Selesai counts: 3 completed at 100000 plus 2 cancelled at 500000.
    $rfmA = bbx_client($db, 'rfm-a@bbx.test', 'RFM Satu', 'PT RFM Satu');
    foreach ([1, 2, 3] as $n) {
        bbx_order($db, 'BBX/RFM/A' . $n, $rfmA, '2099-07-01', 5, '100000.00', 'Selesai',
            date('Y-m-d H:i:s', strtotime('-' . (10 + $n) . ' days')));
    }
    foreach ([4, 5] as $n) {
        bbx_order($db, 'BBX/RFM/A' . $n, $rfmA, '2099-07-01', 5, '500000.00', 'Dibatalkan',
            date('Y-m-d H:i:s', strtotime('-1 day')));
    }

    // Exactly the 555 boundary: recency 15 days, 8 orders, 1,000,000 lifetime.
    $rfmB = bbx_client($db, 'rfm-b@bbx.test', 'RFM Dua', 'PT RFM Dua');
    for ($n = 1; $n <= 8; $n++) {
        bbx_order($db, 'BBX/RFM/B' . $n, $rfmB, '2099-07-02', 5, '125000.00', 'Selesai',
            date('Y-m-d H:i:s', strtotime('-' . (14 + $n) . ' days')));
    }

    // At-Risk: R = 1 (75 days) and F = 4 (5 orders).
    $rfmC = bbx_client($db, 'rfm-c@bbx.test', 'RFM Tiga', 'CV RFM Tiga');
    for ($n = 1; $n <= 5; $n++) {
        bbx_order($db, 'BBX/RFM/C' . $n, $rfmC, '2099-07-03', 5, '120000.00', 'Selesai',
            date('Y-m-d H:i:s', strtotime('-' . (74 + $n) . ' days')));
    }

    // No completed orders at all.
    $rfmD = bbx_client($db, 'rfm-d@bbx.test', 'RFM Empat', 'PT RFM Empat');
    bbx_order($db, 'BBX/RFM/D1', $rfmD, '2099-07-04', 5, '900000.00', 'Dibatalkan', date('Y-m-d H:i:s'));

    $processed = rfm_recalculate($db);
    $clientTotal = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
    row('K2', $processed === $clientTotal,
        'rfm_recalculate() memproses ' . $processed . ' klien dari ' . $clientTotal . ' baris users role=client');

    $metric = $db->prepare('SELECT recency_days, frequency_count, monetary_value, rfm_score, segment_label, tier_label, is_at_risk, calculated_at FROM crm_rfm_metrics WHERE user_id = ?');

    $metric->execute([$rfmA]);
    $mA = $metric->fetch();
    row('K3', (int) $mA['frequency_count'] === 3 && $mA['monetary_value'] === '300000.00',
        'F = ' . $mA['frequency_count'] . ', M = ' . $mA['monetary_value'] . ', skor = ' . $mA['rfm_score']
        . ' (2 pesanan Dibatalkan senilai Rp1.000.000 diabaikan)');

    $metric->execute([$rfmB]);
    $mB = $metric->fetch();
    row('K4', $mB['rfm_score'] === '555' && $mB['tier_label'] === 'Gold'
        && $mB['segment_label'] === 'Champions' && (int) $mB['is_at_risk'] === 0,
        'R = ' . $mB['recency_days'] . ' hari, F = ' . $mB['frequency_count'] . ', M = ' . $mB['monetary_value']
        . ' -> skor ' . $mB['rfm_score'] . ', ' . $mB['tier_label'] . ', ' . $mB['segment_label']
        . ', is_at_risk = ' . $mB['is_at_risk']);

    $metric->execute([$rfmC]);
    $mC = $metric->fetch();
    row('K5', $mC['rfm_score'] === '144' && $mC['tier_label'] === 'Silver'
        && $mC['segment_label'] === 'Loyal Customers' && (int) $mC['is_at_risk'] === 1,
        'R = ' . $mC['recency_days'] . ' hari, F = ' . $mC['frequency_count'] . ', M = ' . $mC['monetary_value']
        . ' -> skor ' . $mC['rfm_score'] . ', ' . $mC['tier_label'] . ', ' . $mC['segment_label']
        . ', is_at_risk = ' . $mC['is_at_risk']);

    $metric->execute([$rfmD]);
    $mD = $metric->fetch();
    row('K6', $mD['rfm_score'] === '111' && $mD['tier_label'] === 'Bronze'
        && $mD['segment_label'] === 'New / About to Sleep' && (int) $mD['recency_days'] === 9999
        && $mD['monetary_value'] === '0.00',
        'R = ' . $mD['recency_days'] . ', F = ' . $mD['frequency_count'] . ', M = ' . $mD['monetary_value']
        . ' -> skor ' . $mD['rfm_score'] . ', ' . $mD['tier_label'] . ', ' . $mD['segment_label']);

    $rowsBefore = (int) $db->query('SELECT COUNT(*) FROM crm_rfm_metrics')->fetchColumn();
    $stampBefore = (string) $db->query('SELECT MAX(calculated_at) FROM crm_rfm_metrics')->fetchColumn();
    sleep(1);
    rfm_recalculate($db);
    $rowsAfter = (int) $db->query('SELECT COUNT(*) FROM crm_rfm_metrics')->fetchColumn();
    $stampAfter = (string) $db->query('SELECT MAX(calculated_at) FROM crm_rfm_metrics')->fetchColumn();
    row('K7', $rowsAfter === $rowsBefore && $stampAfter !== $stampBefore,
        'baris crm_rfm_metrics ' . $rowsBefore . ' -> ' . $rowsAfter
        . ', calculated_at ' . $stampBefore . ' -> ' . $stampAfter);
} finally {
    bbx_cleanup($db);
    // The fixture clients are gone, so the demo dataset's metrics are restored to
    // what the S20 seed produces.
    rfm_recalculate($db);
}

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED: ', implode(', ', $failures), PHP_EOL;
    exit(1);
}

echo 'all service-layer black box rows passed', PHP_EOL;
exit(0);
