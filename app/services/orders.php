<?php

require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/capacity.php';
require_once __DIR__ . '/pricing.php';
require_once __DIR__ . '/products.php';

// PRD §5.3 — every order starts here. Nothing in this file advances it; that is
// S12's transition whitelist.
const ORDER_STATUS_PENDING = 'Menunggu Verifikasi';

const ORDER_TRANSITIONS = [
    'Menunggu Verifikasi' => ['Diproses', 'Ditolak', 'Dibatalkan'],
    'Ditolak'             => ['Menunggu Verifikasi', 'Dibatalkan'],
    'Diproses'            => ['Selesai', 'Dibatalkan'],
    'Selesai'             => [],
    'Dibatalkan'          => [],
];

// PRD §7.3 ENUM. Checked here because the server is the authority on what it
// stores, not because the form is untrusted.
const ORDER_DELIVERY_METHODS = ['GoSend', 'Kurir Toko', 'Pickup'];

const INVOICE_SEQ_PAD = 3;

// PLAN.md D2 — INV/YYYYMMDD/SEQ.
//
// Must be called inside the creation transaction. The FOR UPDATE locks the day's
// range on uq_orders_invoice_number, including the gap where the next number
// would go, so two concurrent orders cannot read the same maximum. Called outside
// a transaction the lock is released immediately and that guarantee is gone.
function next_invoice_number(PDO $db, string $date): string
{
    $prefix = 'INV/' . str_replace('-', '', order_valid_date($date)) . '/';

    // Ordered by the numeric tail rather than the string: once a day passes 999
    // orders, '1000' sorts before '999' lexically and the sequence would repeat.
    $stmt = $db->prepare(
        "SELECT invoice_number
         FROM orders
         WHERE invoice_number LIKE :prefix
         ORDER BY CAST(SUBSTRING_INDEX(invoice_number, '/', -1) AS UNSIGNED) DESC
         LIMIT 1
         FOR UPDATE"
    );
    $stmt->execute(['prefix' => $prefix . '%']);
    $row = $stmt->fetch();

    $lastSeq = $row === false ? 0 : (int) substr($row['invoice_number'], strlen($prefix));

    return $prefix . str_pad((string) ($lastSeq + 1), INVOICE_SEQ_PAD, '0', STR_PAD_LEFT);
}

function create_order(PDO $db, int $userId, array $payload): int
{
    // The retry below has to be able to roll back and start again, which it cannot
    // do inside somebody else's transaction.
    if ($db->inTransaction()) {
        throw new LogicException('create_order() owns its transaction (PLAN.md D2) and cannot run inside one.');
    }

    $userStmt = $db->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $userStmt->execute([$userId]);
    if ($userStmt->fetch() === false) {
        throw new InvalidArgumentException('Akun pemesan tidak ditemukan di sistem.');
    }

    $deliveryDate   = order_valid_date((string) ($payload['delivery_date'] ?? ''));
    $deliveryMethod = (string) ($payload['delivery_method'] ?? '');

    if (!in_array($deliveryMethod, ORDER_DELIVERY_METHODS, true)) {
        throw new InvalidArgumentException('Metode pengiriman "' . $deliveryMethod . '" tidak dikenal.');
    }

    $lines = $payload['lines'] ?? null;

    if (!is_array($lines)) {
        throw new InvalidArgumentException('Payload tidak memuat baris pesanan.');
    }

    // The packaging row is storage for the promo line, not merchandise. Without
    // this a client could post it as a cart line and collect free boxes; they cost
    // nothing and carry no pcs, but they would appear on the invoice as ordered.
    foreach ($lines as $line) {
        if (is_array($line) && (int) ($line['product_id'] ?? 0) === order_large_box_id($db)) {
            throw new InvalidArgumentException('Kemasan promo tidak dapat dipesan sebagai item.');
        }
    }

    // PRD §2.2 — the server recomputes and the client figure is discarded. That is
    // not a sanitising step: no key of $payload carrying money is read at all, so
    // there is nothing to sanitise.
    $quote = byob_quote($lines, order_catalog($db));

    $notes = isset($payload['notes']) && trim((string) $payload['notes']) !== ''
        ? trim((string) $payload['notes'])
        : null;

    // S10 fills this in once uploads exist; until then an order carries no proof.
    $paymentProof = isset($payload['payment_proof']) && $payload['payment_proof'] !== ''
        ? (string) $payload['payment_proof']
        : null;

    try {
        return order_insert($db, $userId, $deliveryDate, $deliveryMethod, $notes, $paymentProof, $quote);
    } catch (PDOException $ex) {
        if (!order_is_duplicate_invoice($ex)) {
            throw $ex;
        }

        // PLAN.md D2 — one retry. The unique index, not the FOR UPDATE, is what
        // actually guarantees the number: this covers a competing transaction that
        // committed between the read and the insert.
        return order_insert($db, $userId, $deliveryDate, $deliveryMethod, $notes, $paymentProof, $quote);
    }
}

function verify_order(PDO $db, int $orderId, int $adminId): void
{
    $db->beginTransaction();

    try {
        $order = order_for_transition($db, $orderId);
        order_assert_transition($order['status'], 'Diproses');

        capacity_commit($db, $order['delivery_date'], (int) $order['total_pcs']);

        $stmt = $db->prepare(
            "UPDATE orders
             SET status = 'Diproses', verified_by = :admin_id, verified_at = NOW(),
                 rejection_reason = NULL
             WHERE id = :id"
        );
        $stmt->execute(['admin_id' => $adminId, 'id' => $orderId]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }
}

function reject_order(PDO $db, int $orderId, string $reason): void
{
    $reason = trim($reason);
    if ($reason === '') {
        throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
    }

    $db->beginTransaction();

    try {
        $order = order_for_transition($db, $orderId);
        order_assert_transition($order['status'], 'Ditolak');

        $stmt = $db->prepare(
            "UPDATE orders
             SET status = 'Ditolak', rejection_reason = :reason
             WHERE id = :id"
        );
        $stmt->execute(['reason' => $reason, 'id' => $orderId]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }
}

function cancel_order(PDO $db, int $orderId): void
{
    $db->beginTransaction();

    try {
        $order = order_for_transition($db, $orderId);
        order_assert_transition($order['status'], 'Dibatalkan');

        if ($order['status'] === 'Diproses') {
            capacity_release($db, $order['delivery_date'], (int) $order['total_pcs']);
        }

        $stmt = $db->prepare("UPDATE orders SET status = 'Dibatalkan' WHERE id = :id");
        $stmt->execute(['id' => $orderId]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }
}

function complete_order(PDO $db, int $orderId): void
{
    transition_order($db, $orderId, 'Selesai');
}

function resubmit_order(PDO $db, int $orderId, int $userId, string $paymentProof): void
{
    if ($paymentProof === '') {
        throw new InvalidArgumentException('Bukti pembayaran wajib diunggah.');
    }

    $db->beginTransaction();

    try {
        $order = order_for_transition($db, $orderId);
        if ((int) $order['user_id'] !== $userId) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        order_assert_transition($order['status'], ORDER_STATUS_PENDING);

        $stmt = $db->prepare(
            "UPDATE orders
             SET status = 'Menunggu Verifikasi', payment_proof = :proof,
                 rejection_reason = NULL
             WHERE id = :id"
        );
        $stmt->execute(['proof' => $paymentProof, 'id' => $orderId]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }
}

function transition_order(PDO $db, int $orderId, string $toStatus): void
{
    $db->beginTransaction();

    try {
        $order = order_for_transition($db, $orderId);
        order_assert_transition($order['status'], $toStatus);
        $stmt = $db->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $toStatus, 'id' => $orderId]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }
}

function order_for_transition(PDO $db, int $orderId): array
{
    $stmt = $db->prepare(
        'SELECT id, user_id, status, delivery_date, total_pcs
         FROM orders WHERE id = :id LIMIT 1 FOR UPDATE'
    );
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
    if ($order === false) {
        throw new InvalidArgumentException('Pesanan tidak ditemukan.');
    }

    return $order;
}

function order_assert_transition(string $fromStatus, string $toStatus): void
{
    if (!in_array($toStatus, ORDER_TRANSITIONS[$fromStatus] ?? [], true)) {
        throw new InvalidArgumentException('Perubahan status dari "' . $fromStatus . '" ke "' . $toStatus . '" tidak diizinkan.');
    }
}

// One transaction for the order and all of its lines. A failure anywhere inside
// leaves no row behind, which is what stops half-written orders whose items do not
// sum to their total.
function order_insert(
    PDO $db,
    int $userId,
    string $deliveryDate,
    string $deliveryMethod,
    ?string $notes,
    ?string $paymentProof,
    array $quote
): int {
    $db->beginTransaction();

    try {
        // The sequence is per order date, not per delivery date: the number
        // identifies when the invoice was issued (PRD §7.3).
        $invoiceNumber = next_invoice_number($db, date('Y-m-d'));

        $stmt = $db->prepare(
            'INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                                 total_pcs, total_amount, promo_applied, payment_proof, status, notes)
             VALUES (:invoice_number, :user_id, NOW(), :delivery_date, :delivery_method,
                     :total_pcs, :total_amount, :promo_applied, :payment_proof, :status, :notes)'
        );
        $stmt->execute([
            'invoice_number'  => $invoiceNumber,
            'user_id'         => $userId,
            'delivery_date'   => $deliveryDate,
            'delivery_method' => $deliveryMethod,
            'total_pcs'       => $quote['total_pcs'],
            'total_amount'    => order_money($quote['total_amount']),
            'promo_applied'   => $quote['promo_applied'] ? 1 : 0,
            'payment_proof'   => $paymentProof,
            'status'          => ORDER_STATUS_PENDING,
            'notes'           => $notes,
        ]);

        $orderId = (int) $db->lastInsertId();

        $itemStmt = $db->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, subtotal)
             VALUES (:order_id, :product_id, :quantity, :subtotal)'
        );

        foreach ($quote['items'] as $item) {
            $itemStmt->execute([
                'order_id' => $orderId,
                // byob_quote() leaves the promo packaging line's product unresolved
                // because it is pure and the catalog contract carries no marker for
                // the large box. order_items.product_id is NOT NULL, so it is
                // resolved here against the row db/seed.sql creates.
                'product_id' => $item['product_id'] ?? order_large_box_id($db),
                'quantity'   => $item['quantity'],
                'subtotal'   => order_money($item['subtotal']),
            ]);
        }

        // PLAN.md D1 — capacity is deliberately NOT committed here. It is committed
        // at verification (S12), which is why several unverified orders on one date
        // can collectively oversell and why the admin capacity screen shows a
        // pending column.

        $db->commit();

        return $orderId;
    } catch (Throwable $ex) {
        $db->rollBack();

        throw $ex;
    }
}

function order_catalog(PDO $db): array
{
    $catalog = [];

    foreach (products_all($db) as $product) {
        $catalog[(int) $product['id']] = [
            'price'           => (float) $product['price'],
            'pcs_per_unit'    => (int) $product['pcs_per_unit'],
            'is_customizable' => (bool) $product['is_customizable'],
        ];
    }

    return $catalog;
}

function order_large_box_id(PDO $db): int
{
    static $id = null;

    if ($id !== null) {
        return $id;
    }

    $stmt = $db->prepare('SELECT id FROM products WHERE name = ? LIMIT 1');
    $stmt->execute([LARGE_BOX_PRODUCT_NAME]);
    $found = $stmt->fetchColumn();

    if ($found === false) {
        throw new RuntimeException(
            'Produk kemasan promo "' . LARGE_BOX_PRODUCT_NAME . '" tidak ada di katalog. '
            . 'PRD §3.3 mewajibkan baris kemasan IDR 0.00 dan order_items.product_id NOT NULL, '
            . 'jadi pesanan promo tidak dapat disimpan tanpa baris produk itu.'
        );
    }

    return $id = (int) $found;
}

// Money reaches the driver as a fixed-point string. byob_quote() returns floats
// because PLAN.md §3 fixes that contract; handing a float straight to a DECIMAL
// column is what AGENTS.md forbids.
function order_money(float $amount): string
{
    return number_format($amount, 2, '.', '');
}

function order_valid_date(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    // The round trip rejects a well-formed but impossible date such as 9999-99-99,
    // which createFromFormat would otherwise roll forward into a real one.
    if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException('Tanggal "' . $date . '" tidak valid.');
    }

    return $date;
}

function order_is_duplicate_invoice(PDOException $ex): bool
{
    // Narrow on purpose: 23000/1062 on this one index. Any other integrity
    // violation is a real fault and must not be retried into a second insert.
    return $ex->getCode() === '23000'
        && (int) ($ex->errorInfo[1] ?? 0) === 1062
        && str_contains((string) ($ex->errorInfo[2] ?? ''), 'uq_orders_invoice_number');
}
