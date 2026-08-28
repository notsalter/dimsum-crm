<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/rfm.php';
require_once __DIR__ . '/../app/services/analytics.php';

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

echo "-- Demo Seed & RFM Verification (S20) --\n\n";

// =====================================================================
// 1. Execute db/demo_seed.sql
// =====================================================================
echo "-- 1. Executing db/demo_seed.sql --\n";

$sqlFile = __DIR__ . '/../db/demo_seed.sql';
check('db/demo_seed.sql exists', file_exists($sqlFile));

$sql = file_get_contents($sqlFile);
$db->exec($sql);
check('demo_seed.sql imported successfully', true);

// =====================================================================
// 2. Execute rfm_recalculate()
// =====================================================================
echo "\n-- 2. Running rfm_recalculate() --\n";

$processed = rfm_recalculate($db);
check('rfm_recalculate processed all clients', $processed === 5, "processed=$processed");

// =====================================================================
// 3. Verify RFM Segments & Tiers
// =====================================================================
echo "\n-- 3. Verifying RFM Segments and Printing Results --\n";

$stmt = $db->query("
    SELECT u.id, u.name, u.business_name, u.email,
           m.recency_days, m.frequency_count, m.monetary_value,
           m.rfm_score, m.segment_label, m.tier_label, m.is_at_risk,
           m.calculated_at
    FROM users u
    JOIN crm_rfm_metrics m ON m.user_id = u.id
    WHERE u.role = 'client'
    ORDER BY u.id ASC
");
$clients = $stmt->fetchAll();

$hasChampion = false;
$hasLoyal    = false;
$hasBronze   = false;
$hasAtRisk   = false;

echo sprintf(
    "%-28s | %-12s | %-16s | %-5s | %-4s | %-4s | %-14s | %-7s\n",
    'Perusahaan (Klien)', 'Tier', 'Segment', 'Skor', 'R(hr)', 'F', 'Spend (M)', 'At-Risk'
);
echo str_repeat('-', 108) . "\n";

foreach ($clients as $c) {
    if ($c['segment_label'] === 'Champions' && $c['tier_label'] === 'Gold') {
        $hasChampion = true;
    }
    if ($c['segment_label'] === 'Loyal Customers' && $c['tier_label'] === 'Silver' && (int) $c['is_at_risk'] === 0) {
        $hasLoyal = true;
    }
    if ($c['tier_label'] === 'Bronze') {
        $hasBronze = true;
    }
    if ((int) $c['is_at_risk'] === 1) {
        $hasAtRisk = true;
    }

    echo sprintf(
        "%-28s | %-12s | %-16s | %-5s | %-5s | %-4s | Rp%-12s | %-7s\n",
        mb_substr($c['business_name'], 0, 28),
        $c['tier_label'],
        $c['segment_label'],
        $c['rfm_score'],
        $c['recency_days'],
        $c['frequency_count'],
        number_format((float) $c['monetary_value'], 0, ',', '.'),
        $c['is_at_risk'] ? 'YA' : 'TIDAK'
    );
}

echo "\n";
check('at least one Champion (Gold) present', $hasChampion);
check('at least one Loyal (Silver) present', $hasLoyal);
check('at least one Bronze present', $hasBronze);
check('at least one At-Risk client present', $hasAtRisk);

// =====================================================================
// 4. Verify Upcoming Capacities
// =====================================================================
echo "\n-- 4. Verifying Upcoming Capacity Ceilings --\n";

$day1 = date('Y-m-d', strtotime('+1 day'));
$day2 = date('Y-m-d', strtotime('+2 day'));

$cap1 = $db->query("SELECT * FROM production_capacities WHERE capacity_date = '$day1'")->fetch();
$cap2 = $db->query("SELECT * FROM production_capacities WHERE capacity_date = '$day2'")->fetch();

check('Day +1 capacity near ceiling (285/300 pcs)', $cap1 && (int) $cap1['booked_pcs'] === 285, "booked={$cap1['booked_pcs']}/{$cap1['max_pcs']}");
check('Day +2 capacity at 100% full ceiling (300/300 pcs)', $cap2 && (int) $cap2['booked_pcs'] === 300, "booked={$cap2['booked_pcs']}/{$cap2['max_pcs']}");

// =====================================================================
// 5. Verify Demo Live Orders
// =====================================================================
echo "\n-- 5. Verifying Demo Live Orders --\n";

$pendingOrder = $db->query("SELECT * FROM orders WHERE status = 'Menunggu Verifikasi'")->fetch();
check('one order at Menunggu Verifikasi with proof exists', $pendingOrder && !empty($pendingOrder['payment_proof']), "invoice={$pendingOrder['invoice_number']}");

$rejectedOrder = $db->query("SELECT * FROM orders WHERE status = 'Ditolak'")->fetch();
check('one order at Ditolak with rejection reason exists', $rejectedOrder && !empty($rejectedOrder['rejection_reason']), "reason={$rejectedOrder['rejection_reason']}");

echo "\n";
if ($failures !== []) {
    echo count($failures), " FAILED:\n";
    foreach ($failures as $failure) {
        echo "  - $failure\n";
    }
    exit(1);
}

echo "all demo seed checks passed\n";
exit(0);

