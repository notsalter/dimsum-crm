<?php

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/orders.php';

$db = db();
$clientId = (int) $db->query("SELECT id FROM users WHERE role = 'client' LIMIT 1")->fetchColumn();
$adminId = (int) $db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
$productId = (int) $db->query('SELECT id FROM products WHERE pcs_per_unit > 0 LIMIT 1')->fetchColumn();
$dates = ['2098-12-01', '2098-12-02'];
$invoices = ['TEST/TRANS/1', 'TEST/TRANS/2', 'TEST/TRANS/3'];
$failures = [];

function check_transition(string $label, bool $passed, string $detail = ''): void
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

$db->prepare('DELETE FROM orders WHERE invoice_number IN (?, ?, ?)')->execute($invoices);
$db->prepare('DELETE FROM production_capacities WHERE capacity_date IN (?, ?)')->execute($dates);

try {
    $statuses = array_keys(ORDER_TRANSITIONS);
    $expectedTransitions = [
        'Menunggu Verifikasi' => ['Diproses', 'Ditolak', 'Dibatalkan'],
        'Ditolak'             => ['Menunggu Verifikasi', 'Dibatalkan'],
        'Diproses'            => ['Selesai', 'Dibatalkan'],
        'Selesai'             => [],
        'Dibatalkan'          => [],
    ];
    check_transition('transition whitelist matches PRD §5.3', ORDER_TRANSITIONS === $expectedTransitions);
    foreach ($statuses as $fromStatus) {
        foreach ($statuses as $toStatus) {
            $allowed = in_array($toStatus, $expectedTransitions[$fromStatus], true);
            try {
                order_assert_transition($fromStatus, $toStatus);
                $accepted = true;
            } catch (InvalidArgumentException) {
                $accepted = false;
            }
            check_transition($fromStatus . ' -> ' . $toStatus . ($allowed ? ' allowed' : ' refused'), $accepted === $allowed);
        }
    }

    $insert = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                             total_pcs, total_amount, promo_applied, payment_proof, status)
         VALUES (?, ?, NOW(), ?, 'Pickup', 5, 20000.00, 0, 'proof.jpg', ?)"
    );
    $insert->execute([$invoices[0], $clientId, $dates[0], ORDER_STATUS_PENDING]);
    $orderId = (int) $db->lastInsertId();
    $statusStmt = $db->prepare('SELECT status FROM orders WHERE id = ?');

    capacity_ensure_row($db, $dates[0]);
    $startBooked = capacity_remaining($db, $dates[0]);
    verify_order($db, $orderId, $adminId);
    $statusStmt->execute([$orderId]);
    check_transition('verify moves order to Diproses', (string) $statusStmt->fetchColumn() === 'Diproses');
    check_transition('verify commits capacity', capacity_remaining($db, $dates[0]) === $startBooked - 5);
    cancel_order($db, $orderId);
    $statusStmt->execute([$orderId]);
    check_transition('cancel moves order to Dibatalkan', (string) $statusStmt->fetchColumn() === 'Dibatalkan');
    check_transition('verify then cancel restores booked capacity', capacity_remaining($db, $dates[0]) === $startBooked);
    check_transition('terminal order cannot be completed again', (function () use ($db, $orderId): bool {
        try { complete_order($db, $orderId); return false; } catch (InvalidArgumentException) { return true; }
    })());

    $insert->execute([$invoices[1], $clientId, $dates[0], ORDER_STATUS_PENDING]);
    $rejectedId = (int) $db->lastInsertId();
    reject_order($db, $rejectedId, 'Bukti tidak terbaca');
    check_transition('reject stores reason and status', (function () use ($db, $rejectedId): bool {
        $stmt = $db->prepare('SELECT status, rejection_reason FROM orders WHERE id = ?');
        $stmt->execute([$rejectedId]);
        $row = $stmt->fetch();
        return $row['status'] === 'Ditolak' && $row['rejection_reason'] === 'Bukti tidak terbaca';
    })());
    resubmit_order($db, $rejectedId, $clientId, 'replacement.png');
    check_transition('re-upload returns order to pending', (function () use ($db, $rejectedId): bool {
        $stmt = $db->prepare('SELECT status, payment_proof, rejection_reason FROM orders WHERE id = ?');
        $stmt->execute([$rejectedId]);
        $row = $stmt->fetch();
        return $row['status'] === ORDER_STATUS_PENDING && $row['payment_proof'] === 'replacement.png' && $row['rejection_reason'] === null;
    })());

    $insert->execute([$invoices[2], $clientId, $dates[1], ORDER_STATUS_PENDING]);
    $fullId = (int) $db->lastInsertId();
    capacity_ensure_row($db, $dates[1]);
    $db->prepare('UPDATE production_capacities SET max_pcs = 5, booked_pcs = 5 WHERE capacity_date = ?')->execute([$dates[1]]);
    $statusStmt->execute([$fullId]);
    $beforeStatus = (string) $statusStmt->fetchColumn();
    try {
        verify_order($db, $fullId, $adminId);
        $capacityFailed = false;
    } catch (CapacityException) {
        $capacityFailed = true;
    }
    check_transition('full date verification fails with CapacityException', $capacityFailed);
    $statusStmt->execute([$fullId]);
    check_transition('full date verification leaves status unchanged', (string) $statusStmt->fetchColumn() === $beforeStatus);
    $bookedStmt = $db->prepare('SELECT booked_pcs FROM production_capacities WHERE capacity_date = ?');
    $bookedStmt->execute([$dates[1]]);
    check_transition('full date verification leaves booked pcs unchanged', (int) $bookedStmt->fetchColumn() === 5);

    $db->prepare('UPDATE production_capacities SET max_pcs = 10, booked_pcs = 0 WHERE capacity_date = ?')->execute([$dates[1]]);
    verify_order($db, $fullId, $adminId);
    complete_order($db, $fullId);
    $statusStmt->execute([$fullId]);
    check_transition('processed order can be marked Selesai', (string) $statusStmt->fetchColumn() === 'Selesai');
} finally {
    $db->prepare('DELETE FROM orders WHERE invoice_number IN (?, ?, ?)')->execute($invoices);
    $db->prepare('DELETE FROM production_capacities WHERE capacity_date IN (?, ?)')->execute($dates);
}

if ($failures !== []) {
    echo count($failures), ' FAILED', PHP_EOL;
    exit(1);
}

echo 'all status transition checks passed', PHP_EOL;
