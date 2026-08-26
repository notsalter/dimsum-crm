<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/orders.php';

$failures  = [];
$createdIds = [];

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

function product_id_named(PDO $db, string $name): int
{
    $stmt = $db->prepare('SELECT id FROM products WHERE name = ? LIMIT 1');
    $stmt->execute([$name]);

    return (int) $stmt->fetchColumn();
}

function order_row(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: [];
}

function order_lines(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT product_id, quantity, subtotal FROM order_items WHERE order_id = ? ORDER BY id');
    $stmt->execute([$id]);

    return $stmt->fetchAll();
}

function rejects(callable $call, string $class): ?Throwable
{
    try {
        $call();
    } catch (Throwable $ex) {
        return $ex instanceof $class ? $ex : null;
    }

    return null;
}

$db = db();

$siomay   = product_id_named($db, 'Siomay');
$lumpia   = product_id_named($db, 'Lumpia');
$platter  = product_id_named($db, 'Kotak Gede (Platter)');
$largeBox = product_id_named($db, LARGE_BOX_PRODUCT_NAME);

$clientId = (int) $db->query("SELECT id FROM users WHERE role = 'client' ORDER BY id LIMIT 1")->fetchColumn();
$delivery = date('Y-m-d', strtotime('+7 days'));

$ordersBefore = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$itemsBefore  = (int) $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn();

$capStmt = $db->prepare('SELECT COALESCE(booked_pcs, 0) FROM production_capacities WHERE capacity_date = ?');
$capStmt->execute([$delivery]);
$bookedBefore = (int) $capStmt->fetchColumn();

echo '-- order creation. client ', $clientId, ', delivery ', $delivery, PHP_EOL;
echo '-- products: siomay=', $siomay, ' lumpia=', $lumpia, ' platter=', $platter, ' largeBox=', $largeBox, PHP_EOL, PHP_EOL;

try {
    echo '-- a tampered client total is discarded (PRD §2.2)', PHP_EOL;
    $id = create_order($db, $clientId, [
        'lines'           => [['product_id' => $siomay, 'quantity' => '4'], ['product_id' => $lumpia, 'quantity' => '1']],
        'delivery_date'   => $delivery,
        'delivery_method' => 'GoSend',
        'notes'           => 'Uji S9',
        // Every one of these is a lie the client could tell. None is read.
        'total_amount'    => 1,
        'box_fee'         => 0,
        'total_pcs'       => 1,
        'promo_applied'   => 1,
        'status'          => 'Selesai',
    ]);
    $createdIds[] = $id;
    $row = order_row($db, $id);

    check('total_amount is the server figure 22000.00, not the posted 1', $row['total_amount'] === '22000.00', 'stored=' . $row['total_amount']);
    check('total_pcs is 5, not the posted 1', (int) $row['total_pcs'] === 5, 'stored=' . $row['total_pcs']);
    check('promo_applied is 0, not the posted 1', (int) $row['promo_applied'] === 0, 'stored=' . $row['promo_applied']);
    check('status is Menunggu Verifikasi, not the posted Selesai', $row['status'] === ORDER_STATUS_PENDING, 'stored=' . $row['status']);
    check('notes stored', $row['notes'] === 'Uji S9', 'stored=' . var_export($row['notes'], true));
    check('payment_proof is null until S10', $row['payment_proof'] === null, 'stored=' . var_export($row['payment_proof'], true));
    check('two order_items written', count(order_lines($db, $id)) === 2, 'lines=' . count(order_lines($db, $id)));
    check(
        'items sum 21000 plus the 1000 box fee equals total_amount',
        array_sum(array_map(static fn (array $l): float => (float) $l['subtotal'], order_lines($db, $id))) === 21000.0,
        'sum=' . array_sum(array_map(static fn (array $l): float => (float) $l['subtotal'], order_lines($db, $id)))
    );

    echo PHP_EOL, '-- invoice number (PLAN.md D2)', PHP_EOL;
    $expectedPrefix = 'INV/' . date('Ymd') . '/';
    check('format is INV/YYYYMMDD/SEQ', str_starts_with($row['invoice_number'], $expectedPrefix), 'invoice=' . $row['invoice_number']);
    check('sequence is zero padded to 3', strlen(substr($row['invoice_number'], strlen($expectedPrefix))) === 3, 'seq=' . substr($row['invoice_number'], strlen($expectedPrefix)));

    $firstSeq = (int) substr($row['invoice_number'], strlen($expectedPrefix));

    $id2 = create_order($db, $clientId, [
        'lines'           => [['product_id' => $siomay, 'quantity' => '5']],
        'delivery_date'   => $delivery,
        'delivery_method' => 'Pickup',
    ]);
    $createdIds[] = $id2;
    $row2     = order_row($db, $id2);
    $secondSeq = (int) substr($row2['invoice_number'], strlen($expectedPrefix));

    check('the next order takes the next sequence on the same day', $secondSeq === $firstSeq + 1, $row['invoice_number'] . ' then ' . $row2['invoice_number']);
    check('invoice numbers are distinct', $row['invoice_number'] !== $row2['invoice_number'], '');

    echo PHP_EOL, '-- promo cart writes the packaging line (PRD §3.3, §7.4)', PHP_EOL;
    $id3 = create_order($db, $clientId, [
        'lines'           => [['product_id' => $lumpia, 'quantity' => '30']],
        'delivery_date'   => $delivery,
        'delivery_method' => 'Kurir Toko',
    ]);
    $createdIds[] = $id3;
    $row3   = order_row($db, $id3);
    $lines3 = order_lines($db, $id3);

    check('promo_applied stored as 1', (int) $row3['promo_applied'] === 1, 'stored=' . $row3['promo_applied']);
    check('total_amount 150000.00 with the box fee waived', $row3['total_amount'] === '150000.00', 'stored=' . $row3['total_amount']);
    check('two lines: the food and the packaging', count($lines3) === 2, 'lines=' . count($lines3));
    check('packaging line resolves to the large box product', (int) $lines3[1]['product_id'] === $largeBox, 'product_id=' . $lines3[1]['product_id']);
    check('packaging line subtotal is 0.00', $lines3[1]['subtotal'] === '0.00', 'subtotal=' . $lines3[1]['subtotal']);
    check('packaging line quantity 1', (int) $lines3[1]['quantity'] === 1, 'quantity=' . $lines3[1]['quantity']);
    check('packaging adds no pcs, so capacity is unaffected by it', (int) $row3['total_pcs'] === 30, 'total_pcs=' . $row3['total_pcs']);

    echo PHP_EOL, '-- a platter alone does not trigger the promo (S7 reading)', PHP_EOL;
    $id4 = create_order($db, $clientId, [
        'lines'           => [['product_id' => $platter, 'quantity' => '1']],
        'delivery_date'   => $delivery,
        'delivery_method' => 'Pickup',
    ]);
    $createdIds[] = $id4;
    $row4 = order_row($db, $id4);
    check('185000 platter stores promo_applied 0', (int) $row4['promo_applied'] === 0, 'stored=' . $row4['promo_applied']);
    check('one line only, no packaging', count(order_lines($db, $id4)) === 1, 'lines=' . count(order_lines($db, $id4)));
    check('total_pcs 45', (int) $row4['total_pcs'] === 45, 'total_pcs=' . $row4['total_pcs']);

    echo PHP_EOL, '-- capacity is NOT committed here (PLAN.md D1)', PHP_EOL;
    $capStmt->execute([$delivery]);
    $bookedAfter = (int) $capStmt->fetchColumn();
    check('booked_pcs unchanged after four orders', $bookedAfter === $bookedBefore, 'before=' . $bookedBefore . ' after=' . $bookedAfter);

    echo PHP_EOL, '-- a failure part way through leaves nothing behind', PHP_EOL;
    $ordersMid = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $itemsMid  = (int) $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn();

    // Hand-built quote: the first line is valid and inserts, the second names a
    // product that does not exist and trips order_items' RESTRICT foreign key part
    // way through the loop, after the orders row is already written.
    $broken = rejects(
        static fn (): int => order_insert($db, $clientId, $delivery, 'GoSend', null, null, [
            'items' => [
                ['product_id' => $siomay, 'quantity' => 2, 'subtotal' => 8000.0],
                ['product_id' => 999999,  'quantity' => 1, 'subtotal' => 4000.0],
            ],
            'total_pcs'     => 3,
            'food_subtotal' => 12000.0,
            'box_fee'       => 1000.0,
            'promo_applied' => false,
            'total_amount'  => 13000.0,
        ]),
        PDOException::class
    );

    check('the mid-loop insert failed', $broken instanceof PDOException, $broken === null ? 'no PDOException' : 'SQLSTATE ' . $broken->getCode());
    check(
        'no orders row survived',
        (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $ordersMid,
        'orders=' . $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() . ' expected=' . $ordersMid
    );
    check(
        'no orphan order_items survived',
        (int) $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn() === $itemsMid,
        'order_items=' . $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn() . ' expected=' . $itemsMid
    );
    check('transaction was closed, not left open', $db->inTransaction() === false, 'inTransaction=' . var_export($db->inTransaction(), true));

    echo PHP_EOL, '-- payload validation', PHP_EOL;
    $base = ['lines' => [['product_id' => $siomay, 'quantity' => '1']], 'delivery_date' => $delivery, 'delivery_method' => 'GoSend'];

    check('unknown delivery method rejected', rejects(static fn () => create_order($db, $clientId, ['delivery_method' => 'Drone'] + $base), InvalidArgumentException::class) !== null, '');
    check('impossible date 9999-99-99 rejected', rejects(static fn () => create_order($db, $clientId, ['delivery_date' => '9999-99-99'] + $base), InvalidArgumentException::class) !== null, '');
    check('malformed date rejected', rejects(static fn () => create_order($db, $clientId, ['delivery_date' => '26-08-2026'] + $base), InvalidArgumentException::class) !== null, '');
    check('empty cart rejected', rejects(static fn () => create_order($db, $clientId, ['lines' => []] + $base), InvalidArgumentException::class) !== null, '');
    check('missing lines key rejected', rejects(static fn () => create_order($db, $clientId, ['delivery_date' => $delivery, 'delivery_method' => 'GoSend']), InvalidArgumentException::class) !== null, '');
    check('fractional quantity rejected', rejects(static fn () => create_order($db, $clientId, ['lines' => [['product_id' => $siomay, 'quantity' => '2.5']]] + $base), InvalidArgumentException::class) !== null, '');
    check('packaging product cannot be ordered as an item', rejects(static fn () => create_order($db, $clientId, ['lines' => [['product_id' => $largeBox, 'quantity' => '1']]] + $base), InvalidArgumentException::class) !== null, '');

    $db->beginTransaction();
    $inside = rejects(static fn () => create_order($db, $clientId, $base), LogicException::class);
    $db->rollBack();
    check('create_order refuses to run inside a caller transaction', $inside instanceof LogicException, $inside === null ? 'not thrown' : 'threw');

    check(
        'nothing above leaked an extra order',
        (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $ordersBefore + count($createdIds),
        'orders=' . $db->query('SELECT COUNT(*) FROM orders')->fetchColumn()
    );
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    // order_items go with them on the CASCADE.
    foreach ($createdIds as $createdId) {
        $db->prepare('DELETE FROM orders WHERE id = ?')->execute([$createdId]);
    }
}

echo PHP_EOL, '-- fixtures removed', PHP_EOL;
check('orders back to the starting count', (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $ordersBefore, 'orders=' . $db->query('SELECT COUNT(*) FROM orders')->fetchColumn());
check('order_items back to the starting count', (int) $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn() === $itemsBefore, 'order_items=' . $db->query('SELECT COUNT(*) FROM order_items')->fetchColumn());

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED:', PHP_EOL;

    foreach ($failures as $failure) {
        echo '  - ', $failure, PHP_EOL;
    }

    exit(1);
}

echo 'all checks passed', PHP_EOL;
exit(0);
