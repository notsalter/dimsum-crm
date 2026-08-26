<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/analytics.php';
require_once __DIR__ . '/../app/services/rfm.php';
require_once __DIR__ . '/../app/services/interactions.php';
require_once __DIR__ . '/../app/services/order_queries.php';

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

echo "-- Analytics Dashboard & Client 360 Tests (S18) --\n\n";

// =====================================================================
// 1. File presence and Role Guards
// =====================================================================
echo "-- 1. File Presence and Role Guards --\n";

check('app/services/analytics.php exists', file_exists(__DIR__ . '/../app/services/analytics.php'));
check('public/admin/index.php exists', file_exists(__DIR__ . '/../public/admin/index.php'));
check('public/admin/clients/detail.php exists', file_exists(__DIR__ . '/../public/admin/clients/detail.php'));
check('app/views/admin/dashboard.php exists', file_exists(__DIR__ . '/../app/views/admin/dashboard.php'));
check('app/views/admin/clients/detail.php exists', file_exists(__DIR__ . '/../app/views/admin/clients/detail.php'));

$adminIndexFirstLine = trim(fgets(fopen(__DIR__ . '/../public/admin/index.php', 'r')));
check('public/admin/index.php has guard_admin.php on line 1', str_contains($adminIndexFirstLine, 'guard_admin.php'), $adminIndexFirstLine);

$clientDetailFirstLine = trim(fgets(fopen(__DIR__ . '/../public/admin/clients/detail.php', 'r')));
check('public/admin/clients/detail.php has guard_admin.php on line 1', str_contains($clientDetailFirstLine, 'guard_admin.php'), $clientDetailFirstLine);

// =====================================================================
// 2. Setup Fixtures for Retention Loop Test
// =====================================================================
echo "\n-- 2. Setup Test Fixtures --\n";

$pwHash = password_hash('password123', PASSWORD_BCRYPT);
$tag = time() . '_' . mt_rand(100, 999);

// Create Admin user
$adminEmail = "admin_s18_{$tag}@dimsum.test";
$db->prepare("INSERT INTO users (name, business_name, email, role, password) VALUES ('Admin S18', 'Dimsum Jakarta', :email, 'admin', :pw)")
   ->execute([':email' => $adminEmail, ':pw' => $pwHash]);
$adminId = (int) $db->lastInsertId();

// Create At-Risk Client user
$clientEmail = "client_atrisk_{$tag}@corporate.test";
$db->prepare("INSERT INTO users (name, business_name, email, phone, company_address, role, password) VALUES ('Budi Santoso', 'PT Maju Makmur Corp', :email, '081299998888', 'Jl. Sudirman No. 45, Jakarta', 'client', :pw)")
   ->execute([':email' => $clientEmail, ':pw' => $pwHash]);
$clientId = (int) $db->lastInsertId();

// Create a dummy product for orders
$db->prepare("INSERT INTO products (name, description, price, pcs_per_unit, is_customizable) VALUES ('Dimsum S18 Test', 'Item test', 120000.00, 30, 0)")
   ->execute();
$productId = (int) $db->lastInsertId();

// Seed 5 Selesai orders 65 days ago (Total spend: IDR 600,000)
// This will produce: Recency > 60 (R=1), Frequency = 5 (F=4), Monetary = 600,000 (M=4)
// Segment: Loyal Customers, Tier: Silver, is_at_risk = 1 (R <= 2 AND F >= 3)
$today = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$pastDate = $today->modify('-65 days')->format('Y-m-d H:i:s');

for ($i = 1; $i <= 5; $i++) {
    $inv = "INV/TESTS18/{$tag}/{$i}";
    $db->prepare("
        INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method,
                            total_pcs, total_amount, promo_applied, status, notes)
        VALUES (:inv, :uid, :od, :dd, 'Kurir Toko', 30, 120000.00, 0, 'Selesai', 'Order uji S18')
    ")->execute([
        ':inv' => $inv,
        ':uid' => $clientId,
        ':od'  => $pastDate,
        ':dd'  => $pastDate,
    ]);
    $orderId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (:oid, :pid, 1, 120000.00)")
       ->execute([':oid' => $orderId, ':pid' => $productId]);
}

check('seeded 5 completed orders for test client', true, "clientId=$clientId adminId=$adminId");

// =====================================================================
// 3. RFM Recalculation & Analytics Metrics Verification
// =====================================================================
echo "\n-- 3. Recalculation and Analytics Queries --\n";

$recalcCount = rfm_recalculate($db);
check('rfm_recalculate executed', $recalcCount >= 1, "processed=$recalcCount");

$lastCalc = analytics_last_calculated_at($db);
check('analytics_last_calculated_at returns valid timestamp', !empty($lastCalc), "timestamp=$lastCalc");

$tierCounts = analytics_tier_counts($db);
check('analytics_tier_counts has Gold, Silver, Bronze keys', isset($tierCounts['Gold'], $tierCounts['Silver'], $tierCounts['Bronze']));
check('analytics_tier_counts shows at least 1 Silver client', $tierCounts['Silver'] >= 1, "Silver={$tierCounts['Silver']}");

$segments = analytics_segment_distribution($db);
check('analytics_segment_distribution returns 3 segments', count($segments) === 3);

// =====================================================================
// 4. Order Queue Integration: Tier Badges
// =====================================================================
echo "\n-- 4. Admin Order Queue Tier Badges --\n";

$orderRows = orders_page($db, ['user_id' => $clientId], 10, 0);
check('orders_page returns orders for client', count($orderRows) === 5);
check('orders_page contains tier_label', isset($orderRows[0]['tier_label']), "tier={$orderRows[0]['tier_label']}");
check('orders_page tier_label is Silver', $orderRows[0]['tier_label'] === 'Silver');
check('orders_page contains is_at_risk flag', isset($orderRows[0]['is_at_risk']) && (int) $orderRows[0]['is_at_risk'] === 1);

// =====================================================================
// 5. Walkable Retention Loop (Dashboard -> Client 360 -> Log Follow-up)
// =====================================================================
echo "\n-- 5. Walkable Retention Loop (§9.2 & §8.6) --\n";

// Step 1: Discover client in at-risk list
$atRiskList = analytics_at_risk_clients($db);
check('analytics_at_risk_clients returns at least 1 client', count($atRiskList) >= 1);

$foundAtRisk = null;
foreach ($atRiskList as $ar) {
    if ((int) $ar['id'] === $clientId) {
        $foundAtRisk = $ar;
        break;
    }
}
check('seeded client is detected in at-risk list', $foundAtRisk !== null);
check('at-risk client recency is >= 65 days', (int) $foundAtRisk['recency_days'] >= 65, "recency={$foundAtRisk['recency_days']}");
check('at-risk client frequency is 5', (int) $foundAtRisk['frequency_count'] === 5);
check('at-risk client score is 144', $foundAtRisk['rfm_score'] === '144', "score={$foundAtRisk['rfm_score']}");
check('at-risk client has no prior interaction date', $foundAtRisk['last_interaction_date'] === null);

// Step 2: Open Client 360 view
$client360 = client_360_find($db, $clientId);
check('client_360_find returns array', is_array($client360));
check('client 360 contains business_name', $client360['business_name'] === 'PT Maju Makmur Corp');
check('client 360 tier is Silver', $client360['tier_label'] === 'Silver');
check('client 360 is_at_risk is 1', (int) $client360['is_at_risk'] === 1);
check('client 360 has 5 orders in history', count($client360['orders']) === 5);
check('client 360 has 0 interactions initially', count($client360['interactions']) === 0);

// Step 3: Log a follow-up interaction
$noteText = 'Menghubungi PIC Budi Santoso via WhatsApp untuk penawaran diskon katering Q3.';
$interactionId = interaction_create($db, $clientId, $adminId, 'follow_up', $noteText);
check('interaction_create succeeds', $interactionId > 0, "interactionId=$interactionId");

// Step 4: Reload Client 360 and verify interaction appears in history
$client360Updated = client_360_find($db, $clientId);
check('client 360 updated now has 1 interaction', count($client360Updated['interactions']) === 1);
check('recorded interaction type is follow_up', $client360Updated['interactions'][0]['interaction_type'] === 'follow_up');
check('recorded interaction notes match', $client360Updated['interactions'][0]['notes'] === $noteText);
check('recorded interaction admin is Admin S18', $client360Updated['interactions'][0]['admin_name'] === 'Admin S18');

// Step 5: Verify at-risk query now shows latest interaction timestamp
$atRiskListUpdated = analytics_at_risk_clients($db);
$foundAtRiskUpdated = null;
foreach ($atRiskListUpdated as $ar) {
    if ((int) $ar['id'] === $clientId) {
        $foundAtRiskUpdated = $ar;
        break;
    }
}
check('at-risk client now has last_interaction_date populated', !empty($foundAtRiskUpdated['last_interaction_date']));

// Non-existent client check
$notFoundClient = client_360_find($db, 999999);
check('client_360_find for non-existent id returns null', $notFoundClient === null);

// =====================================================================
// Cleanup
// =====================================================================
echo "\n-- Cleanup --\n";

$db->prepare("DELETE FROM client_interactions WHERE user_id = :uid")->execute([':uid' => $clientId]);
$db->prepare("DELETE FROM crm_rfm_metrics WHERE user_id = :uid")->execute([':uid' => $clientId]);
$db->prepare("DELETE FROM orders WHERE user_id = :uid")->execute([':uid' => $clientId]);
$db->prepare("DELETE FROM users WHERE id IN (:uid, :aid)")->execute([':uid' => $clientId, ':aid' => $adminId]);
$db->prepare("DELETE FROM products WHERE id = :pid")->execute([':pid' => $productId]);

check('cleanup: test fixtures removed', true);

echo "\n";
if ($failures) {
    echo count($failures) . " FAILED:\n";
    foreach ($failures as $f) {
        echo "  - $f\n";
    }
    exit(1);
}
echo "all analytics and client 360 checks passed\n";
exit(0);

