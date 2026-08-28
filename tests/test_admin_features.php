<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/auth.php';
require_once __DIR__ . '/../app/services/orders.php';
require_once __DIR__ . '/../app/services/order_queries.php';
require_once __DIR__ . '/../app/services/analytics.php';
require_once __DIR__ . '/../app/services/capacity.php';

$db = db();

echo "-- Admin Features Test (Verification, Accounts List, Order Sorting) --\n\n";

$failures = [];
function check(string $label, bool $condition, ?string $detail = null): void
{
    global $failures;
    if ($condition) {
        echo "PASS  $label" . ($detail ? "  [$detail]" : "") . "\n";
    } else {
        echo "FAIL  $label" . ($detail ? "  [$detail]" : "") . "\n";
        $failures[] = $label;
    }
}

// 1. Test clients_list query
$allClients = clients_list($db);
check('clients_list returns corporate clients', count($allClients) >= 5, 'count=' . count($allClients));
check('clients_list includes business_name', !empty($allClients[0]['business_name']));
check('clients_list includes tier_label', isset($allClients[0]['tier_label']));
check('clients_list includes is_at_risk', isset($allClients[0]['is_at_risk']));

$goldClients = clients_list($db, ['tier' => 'Gold']);
check('clients_list tier filter works', count($goldClients) >= 1 && $goldClients[0]['tier_label'] === 'Gold');

$atRiskClients = clients_list($db, ['is_at_risk' => '1']);
check('clients_list at_risk filter works', count($atRiskClients) >= 1 && (int) $atRiskClients[0]['is_at_risk'] === 1);

// 2. Test orders_page sorting
$ordersDesc = orders_page($db, [], 5, 0, 'total_amount', 'desc');
$ordersAsc  = orders_page($db, [], 5, 0, 'total_amount', 'asc');
check('orders_page returns rows on desc sort', count($ordersDesc) > 0);
check('orders_page returns rows on asc sort', count($ordersAsc) > 0);
if (count($ordersDesc) >= 2) {
    check('orders_page desc sort amounts order correctly', (float) $ordersDesc[0]['total_amount'] >= (float) $ordersDesc[1]['total_amount']);
}
if (count($ordersAsc) >= 2) {
    check('orders_page asc sort amounts order correctly', (float) $ordersAsc[0]['total_amount'] <= (float) $ordersAsc[1]['total_amount']);
}

// 3. HTTP Integration Test via curl
$cookieFile = sys_get_temp_dir() . '/cookie_admin_feat_' . uniqid() . '.txt';

// Login as Admin
$ch = curl_init('http://dimsum-crm.test/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginPage = curl_exec($ch);

preg_match('/name="_csrf" value="([^"]+)"/', $loginPage, $m);
$csrf = $m[1] ?? '';

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'      => $csrf,
    'email'      => 'admin@dimsumjakarta.test',
    'password'   => 'DimsumAdmin2026',
]));
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$dash = curl_exec($ch);

check('admin login successful', str_contains($dash, 'Dashboard Admin') || str_contains($dash, 'Monitoring antrean'));

// Test /admin/clients/ list view
curl_setopt($ch, CURLOPT_POST, false);
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/clients/');
$clientListHtml = curl_exec($ch);
check('client accounts list page loads', str_contains($clientListHtml, 'Daftar Akun Klien'));
check('client accounts list includes Bank Megah', str_contains($clientListHtml, 'PT Bank Megah Tbk'));
check('client accounts list includes Profil 360 link', str_contains($clientListHtml, '/admin/clients/detail.php?id='));

// Test /admin/orders/ sorting UI
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/orders/?sort=total_amount&dir=desc');
$orderSortHtml = curl_exec($ch);
check('order list renders sortable columns', str_contains($orderSortHtml, 'sort=total_amount'));
check('order list includes sort select dropdown', str_contains($orderSortHtml, 'id="sort_select"'));

// Test Order Detail & Verification Action
// Find order at Menunggu Verifikasi
$stmt = $db->query("SELECT id, invoice_number, status, total_pcs, delivery_date FROM orders WHERE status = 'Menunggu Verifikasi' LIMIT 1");
$pendingOrder = $stmt->fetch();

if ($pendingOrder) {
    curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/orders/detail.php?id=' . $pendingOrder['id']);
    $detailHtml = curl_exec($ch);
    check('order detail includes Verifikasi Pembayaran button', str_contains($detailHtml, 'Verifikasi Pembayaran'));
    check('order detail includes Tolak Pembayaran option', str_contains($detailHtml, 'Tolak Pembayaran'));

    preg_match('/name="_csrf" value="([^"]+)"/', $detailHtml, $tokenMatch);
    $verifyCsrf = $tokenMatch[1] ?? '';

    // POST verification
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        '_csrf'      => $verifyCsrf,
        'action'     => 'verify',
    ]));
    $postResponse = curl_exec($ch);

    // Verify in database that status changed to Diproses
    $checkStmt = $db->prepare('SELECT status, verified_by, verified_at FROM orders WHERE id = ?');
    $checkStmt->execute([$pendingOrder['id']]);
    $updated = $checkStmt->fetch();

    check('order transitioned to Diproses', $updated['status'] === 'Diproses', 'status=' . $updated['status']);
    check('order verified_by recorded admin ID 1', (int) $updated['verified_by'] === 1);
    check('order verified_at is timestamped', !empty($updated['verified_at']));

    // Now test complete action
    preg_match('/name="_csrf" value="([^"]+)"/', $postResponse, $tokenMatch2);
    $completeCsrf = $tokenMatch2[1] ?? '';

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        '_csrf'      => $completeCsrf,
        'action'     => 'complete',
    ]));
    curl_exec($ch);

    $checkStmt->execute([$pendingOrder['id']]);
    $completed = $checkStmt->fetch();
    check('order transitioned to Selesai', $completed['status'] === 'Selesai', 'status=' . $completed['status']);
} else {
    echo "SKIP: No pending verification order found\n";
}

@unlink($cookieFile);

echo "\n";
if ($failures !== []) {
    echo count($failures), " FAILED:\n";
    foreach ($failures as $f) {
        echo "  - $f\n";
    }
    exit(1);
}

echo "all admin feature tests passed\n";
exit(0);
