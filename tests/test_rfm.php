<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/rfm.php';

$db = db();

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

// --- fixture setup ---
// Four test clients, each exercising a different RFM scenario.
// Hand-checkable expected values annotated inline.

$testEmail = fn(string $tag) => "rfm_test_{$tag}_" . time() . '@test.local';
$pwHash = password_hash('test', PASSWORD_BCRYPT);

$clientEmails = [];
$clientIds    = [];

foreach (['boundary', 'atrisk', 'zero', 'cancelled'] as $tag) {
    $email = $testEmail($tag);
    $clientEmails[$tag] = $email;
    $db->prepare("INSERT INTO users (name, business_name, email, role, password) VALUES (:n, :b, :e, 'client', :p)")
       ->execute([':n' => "RFM $tag", ':b' => "PT $tag", ':e' => $email, ':p' => $pwHash]);
    $clientIds[$tag] = (int) $db->lastInsertId();
}

// We also need a product to link order_items to.
$db->prepare("INSERT INTO products (name, description, price, pcs_per_unit, is_customizable) VALUES ('RFM Test Item', 'disposable', 10000.00, 5, 0)")
   ->execute();
$productId = (int) $db->lastInsertId();

// Helper: insert one order with a fixed order_date
$insertOrder = function (int $userId, string $status, string $orderDate, string $amount) use ($db, $productId) {
    static $seq = 0;
    $seq++;
    $inv = 'RFMTEST/' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    $db->prepare("
        INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                            total_pcs, total_amount, promo_applied, status, notes)
        VALUES (:inv, :uid, :od, :dd, 'Pickup', 5, :amt, 0, :st, 'rfm fixture')
    ")->execute([
        ':inv' => $inv,
        ':uid' => $userId,
        ':od'  => $orderDate,
        ':dd'  => $orderDate,
        ':amt' => $amount,
        ':st'  => $status,
    ]);
    $orderId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (:oid, :pid, 1, :sub)")
       ->execute([':oid' => $orderId, ':pid' => $productId, ':sub' => $amount]);
    return $orderId;
};

$today = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));

// Client "boundary": exactly on every §9.1 score-5 boundary.
// 8 Selesai orders, most recent exactly 15 days ago, total spend = IDR 1,000,000.
// Expected: R=5 F=5 M=5 → Champions / Gold, not at-risk.
$boundaryDate = $today->modify('-15 days')->format('Y-m-d H:i:s');
$perOrder = bcdiv('1000000.00', '8', 2); // 125000.00 each
for ($i = 0; $i < 8; $i++) {
    $insertOrder($clientIds['boundary'], 'Selesai', $boundaryDate, $perOrder);
}

// Client "atrisk": low recency, high frequency.
// 5 Selesai orders, most recent 61 days ago, total spend = IDR 600,000.
// Expected: R=1 (>60), F=4 (>=5), M=4 (>=500k) → Loyal Customers / Silver, IS at-risk.
$atriskDate = $today->modify('-61 days')->format('Y-m-d H:i:s');
$perOrderAR = bcdiv('600000.00', '5', 2); // 120000.00 each
for ($i = 0; $i < 5; $i++) {
    $insertOrder($clientIds['atrisk'], 'Selesai', $atriskDate, $perOrderAR);
}

// Client "zero": zero Selesai orders — no completed orders at all.
// Expected: R=1 F=1 M=1 → New / About to Sleep / Bronze, not at-risk.

// Client "cancelled": has orders but none are Selesai.
// 3 Dibatalkan orders — should behave the same as "zero".
for ($i = 0; $i < 3; $i++) {
    $insertOrder($clientIds['cancelled'], 'Dibatalkan', $today->format('Y-m-d H:i:s'), '50000.00');
}

echo "-- RFM Engine Tests (S17) --\n\n";

// =====================================================================
// 1. Pure scoring function (no DB)
// =====================================================================
echo "-- 1. Pure scoring: rfm_score_dimensions() --\n";

$s = rfm_score_dimensions(15, 8, '1000000.00');
check('boundary R=5', $s['r'] === 5, "r={$s['r']}");
check('boundary F=5', $s['f'] === 5, "f={$s['f']}");
check('boundary M=5', $s['m'] === 5, "m={$s['m']}");
check('boundary score 555', $s['rfm_score'] === '555', "score={$s['rfm_score']}");
check('boundary segment Champions', $s['segment_label'] === 'Champions');
check('boundary tier Gold', $s['tier_label'] === 'Gold');
check('boundary not at-risk', $s['is_at_risk'] === 0, "at_risk={$s['is_at_risk']}");

$s2 = rfm_score_dimensions(61, 5, '600000.00');
check('at-risk R=1', $s2['r'] === 1, "r={$s2['r']}");
check('at-risk F=4', $s2['f'] === 4, "f={$s2['f']}");
check('at-risk M=4', $s2['m'] === 4, "m={$s2['m']}");
check('at-risk score 144', $s2['rfm_score'] === '144', "score={$s2['rfm_score']}");
// F>=3 but not Champions (R<4) → Loyal Customers
check('at-risk segment Loyal Customers', $s2['segment_label'] === 'Loyal Customers');
check('at-risk tier Silver', $s2['tier_label'] === 'Silver');
// R<=2 AND F>=3 → at-risk
check('at-risk IS at-risk', $s2['is_at_risk'] === 1, "at_risk={$s2['is_at_risk']}");

// Score 2 boundaries (inclusive)
$s3 = rfm_score_dimensions(60, 2, '100000.00');
check('score-2 R=2 at 60 days', $s3['r'] === 2, "r={$s3['r']}");
check('score-2 F=2 at 2 orders', $s3['f'] === 2, "f={$s3['f']}");
check('score-2 M=2 at 100k',    $s3['m'] === 2, "m={$s3['m']}");

// Score 3 boundaries
$s4 = rfm_score_dimensions(45, 3, '250000.00');
check('score-3 R=3 at 45 days', $s4['r'] === 3, "r={$s4['r']}");
check('score-3 F=3 at 3 orders', $s4['f'] === 3, "f={$s4['f']}");
check('score-3 M=3 at 250k',    $s4['m'] === 3, "m={$s4['m']}");

// Score 4 boundaries
$s5 = rfm_score_dimensions(30, 5, '500000.00');
check('score-4 R=4 at 30 days', $s5['r'] === 4, "r={$s5['r']}");
check('score-4 F=4 at 5 orders', $s5['f'] === 4, "f={$s5['f']}");
check('score-4 M=4 at 500k',    $s5['m'] === 4, "m={$s5['m']}");

// Zero-order client (floor values)
$s6 = rfm_score_dimensions(9999, 0, '0.00');
check('zero-order R=1', $s6['r'] === 1, "r={$s6['r']}");
check('zero-order F=1', $s6['f'] === 1, "f={$s6['f']}");
check('zero-order M=1', $s6['m'] === 1, "m={$s6['m']}");
check('zero-order segment New / About to Sleep', $s6['segment_label'] === 'New / About to Sleep');
check('zero-order tier Bronze', $s6['tier_label'] === 'Bronze');
check('zero-order not at-risk (F<3)', $s6['is_at_risk'] === 0);

echo "\n-- 2. Recalculate and verify DB results --\n";

// =====================================================================
// 2. rfm_recalculate() — first run
// =====================================================================
$countBefore = (int) $db->query("SELECT COUNT(*) FROM crm_rfm_metrics")->fetchColumn();
$processed = rfm_recalculate($db);
check('recalculate processed all clients', $processed >= 4, "processed=$processed");

// Boundary client
$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid")
           ->execute([':uid' => $clientIds['boundary']]);
$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid");
$row->execute([':uid' => $clientIds['boundary']]);
$bm = $row->fetch();

check('boundary: recency_days = 15', (int) $bm['recency_days'] === 15, "recency={$bm['recency_days']}");
check('boundary: frequency_count = 8', (int) $bm['frequency_count'] === 8, "freq={$bm['frequency_count']}");
check('boundary: monetary_value = 1000000.00', bccomp($bm['monetary_value'], '1000000.00', 2) === 0, "monetary={$bm['monetary_value']}");
check('boundary: rfm_score = 555', $bm['rfm_score'] === '555', "score={$bm['rfm_score']}");
check('boundary: segment = Champions', $bm['segment_label'] === 'Champions');
check('boundary: tier = Gold', $bm['tier_label'] === 'Gold');
check('boundary: not at-risk', (int) $bm['is_at_risk'] === 0);
check('boundary: calculated_at stamped', $bm['calculated_at'] !== null);

// At-risk client
$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid");
$row->execute([':uid' => $clientIds['atrisk']]);
$ar = $row->fetch();

check('at-risk: recency_days = 61', (int) $ar['recency_days'] === 61, "recency={$ar['recency_days']}");
check('at-risk: frequency_count = 5', (int) $ar['frequency_count'] === 5, "freq={$ar['frequency_count']}");
check('at-risk: monetary_value = 600000.00', bccomp($ar['monetary_value'], '600000.00', 2) === 0, "monetary={$ar['monetary_value']}");
check('at-risk: rfm_score = 144', $ar['rfm_score'] === '144', "score={$ar['rfm_score']}");
check('at-risk: segment = Loyal Customers', $ar['segment_label'] === 'Loyal Customers');
check('at-risk: tier = Silver', $ar['tier_label'] === 'Silver');
check('at-risk: IS at-risk', (int) $ar['is_at_risk'] === 1, "at_risk={$ar['is_at_risk']}");

// Zero-order client
$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid");
$row->execute([':uid' => $clientIds['zero']]);
$zr = $row->fetch();

check('zero: frequency_count = 0', (int) $zr['frequency_count'] === 0, "freq={$zr['frequency_count']}");
check('zero: monetary_value = 0.00', bccomp($zr['monetary_value'], '0.00', 2) === 0, "monetary={$zr['monetary_value']}");
check('zero: rfm_score = 111', $zr['rfm_score'] === '111', "score={$zr['rfm_score']}");
check('zero: segment = New / About to Sleep', $zr['segment_label'] === 'New / About to Sleep');
check('zero: tier = Bronze', $zr['tier_label'] === 'Bronze');
check('zero: not at-risk', (int) $zr['is_at_risk'] === 0);

// Cancelled-only client — should look identical to zero-order
$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid");
$row->execute([':uid' => $clientIds['cancelled']]);
$cr = $row->fetch();

check('cancelled-only: frequency_count = 0', (int) $cr['frequency_count'] === 0, "freq={$cr['frequency_count']}");
check('cancelled-only: monetary_value = 0.00', bccomp($cr['monetary_value'], '0.00', 2) === 0, "monetary={$cr['monetary_value']}");
check('cancelled-only: rfm_score = 111', $cr['rfm_score'] === '111', "score={$cr['rfm_score']}");
check('cancelled-only: tier = Bronze', $cr['tier_label'] === 'Bronze');
check('cancelled-only: not at-risk', (int) $cr['is_at_risk'] === 0);

echo "\n-- 3. Idempotent upsert (second run) --\n";

// =====================================================================
// 3. Run again — row count must not change (upsert, not insert)
// =====================================================================
$rowsBefore = (int) $db->query("SELECT COUNT(*) FROM crm_rfm_metrics")->fetchColumn();
$processed2 = rfm_recalculate($db);
$rowsAfter  = (int) $db->query("SELECT COUNT(*) FROM crm_rfm_metrics")->fetchColumn();

check('upsert: row count unchanged', $rowsBefore === $rowsAfter, "before=$rowsBefore after=$rowsAfter");
check('upsert: same number processed', $processed2 === $processed, "first=$processed second=$processed2");

// Verify scores are identical after second run
$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid");
$row->execute([':uid' => $clientIds['boundary']]);
$bm2 = $row->fetch();
check('upsert: boundary score still 555', $bm2['rfm_score'] === '555');

$row = $db->prepare("SELECT * FROM crm_rfm_metrics WHERE user_id = :uid");
$row->execute([':uid' => $clientIds['atrisk']]);
$ar2 = $row->fetch();
check('upsert: at-risk score still 144', $ar2['rfm_score'] === '144');
check('upsert: at-risk still flagged', (int) $ar2['is_at_risk'] === 1);

// =====================================================================
// Cleanup
// =====================================================================
echo "\n-- cleanup --\n";

foreach ($clientIds as $tag => $uid) {
    $db->prepare("DELETE FROM crm_rfm_metrics WHERE user_id = :uid")->execute([':uid' => $uid]);
    $db->prepare("DELETE FROM orders WHERE user_id = :uid")->execute([':uid' => $uid]);
    $db->prepare("DELETE FROM users WHERE id = :uid")->execute([':uid' => $uid]);
}
$db->prepare("DELETE FROM products WHERE id = :pid")->execute([':pid' => $productId]);

$leftover = (int) $db->query("SELECT COUNT(*) FROM crm_rfm_metrics WHERE user_id IN (" . implode(',', $clientIds) . ")")->fetchColumn();
check('cleanup: no leftover rfm rows', $leftover === 0);

echo "\n";
if ($failures) {
    echo count($failures) . " FAILED:\n";
    foreach ($failures as $f) {
        echo "  - $f\n";
    }
    exit(1);
}
echo "all rfm checks passed\n";
exit(0);
