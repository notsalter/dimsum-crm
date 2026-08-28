<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/auth.php';
require_once __DIR__ . '/../app/services/orders.php';
require_once __DIR__ . '/../app/services/order_queries.php';
require_once __DIR__ . '/../app/services/analytics.php';

$db = db();

echo "-- Manual Order New Client Auto-Register & Claim Test --\n\n";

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

$testEmail = 'test_claim_' . uniqid() . '@example.test';
$testBiz   = 'PT Maju Makmur Test';
$testPic   = 'Budi Tester';
$testPhone = '081299887766';
$testAddr  = 'Jl. Perintis Kemerdekaan No. 12';

$cookieFile = sys_get_temp_dir() . '/cookie_claim_' . uniqid() . '.txt';

// Step 1: Login as Admin
$ch = curl_init('http://dimsum-crm.test/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginPage = curl_exec($ch);

preg_match('/name="_csrf" value="([^"]+)"/', $loginPage, $m);
$adminCsrf = $m[1] ?? '';

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'    => $adminCsrf,
    'email'    => 'admin@dimsumjakarta.test',
    'password' => 'DimsumAdmin2026',
]));
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_exec($ch);

// Step 2: Open /admin/orders/create.php and submit manual order with NEW CLIENT
curl_setopt($ch, CURLOPT_POST, false);
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/orders/create.php');
$createPage = curl_exec($ch);

check('admin create page includes client_mode selector', str_contains($createPage, 'name="client_mode"'));
check('admin create page includes new client form fields', str_contains($createPage, 'name="new_client_business"') && str_contains($createPage, 'name="new_client_email"'));

preg_match('/name="_csrf" value="([^"]+)"/', $createPage, $m2);
$orderCsrf = $m2[1] ?? '';

$product = $db->query("SELECT id FROM products WHERE is_customizable = 0 LIMIT 1")->fetch();
$prodId = (int) $product['id'];

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/orders/create.php');
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'               => $orderCsrf,
    'client_mode'         => 'new',
    'new_client_business' => $testBiz,
    'new_client_name'     => $testPic,
    'new_client_email'    => $testEmail,
    'new_client_phone'    => $testPhone,
    'new_client_address'  => $testAddr,
    'delivery_date'       => date('Y-m-d', strtotime('+3 days')),
    'delivery_method'     => 'GoSend',
    'quantities'          => [$prodId => 2],
    'notes'               => 'Pesanan telepon pelanggan baru',
]));
$response = curl_exec($ch);

// Verify user was created in DB
$userStmt = $db->prepare('SELECT id, name, business_name, email, phone, role, password FROM users WHERE email = ?');
$userStmt->execute([$testEmail]);
$createdUser = $userStmt->fetch();

check('new client account auto-created in database', $createdUser !== false);
check('new client has role client', ($createdUser['role'] ?? '') === 'client');
check('new client password marked !UNCLAIMED:', str_starts_with($createdUser['password'] ?? '', '!UNCLAIMED:'));

// Verify order was linked to new client
$orderStmt = $db->prepare('SELECT id, invoice_number, user_id, status FROM orders WHERE user_id = ?');
$orderStmt->execute([(int) $createdUser['id']]);
$createdOrder = $orderStmt->fetch();

check('order successfully created for new client', $createdOrder !== false);
check('order is in Menunggu Verifikasi', ($createdOrder['status'] ?? '') === 'Menunggu Verifikasi');

// Step 3: Test Login Attempt with Unclaimed Account
// Fresh curl handle so in-memory cookies from admin are cleanly discarded
unset($ch);
$ch = curl_init();
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$clientCookieFile = sys_get_temp_dir() . '/cookie_client_claim_' . uniqid() . '.txt';
curl_setopt($ch, CURLOPT_COOKIEJAR, $clientCookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $clientCookieFile);

// Attempt login on /login.php with unclaimed email
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/login.php');
$loginHtml = curl_exec($ch);
preg_match('/name="_csrf" value="([^"]+)"/', $loginHtml, $m3);
$csrfLogin = $m3[1] ?? '';

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'    => $csrfLogin,
    'email'    => $testEmail,
    'password' => 'someRandomPassword123',
]));
$unclaimedLoginAttempt = curl_exec($ch);

check('unclaimed login redirects to register with notice', str_contains($unclaimedLoginAttempt, 'belum memiliki password') || str_contains($unclaimedLoginAttempt, 'mengklaim'));

// Step 4: Client Claims Account via /register.php
curl_setopt($ch, CURLOPT_POST, false);
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/register.php');
$regPage = curl_exec($ch);
preg_match('/name="_csrf" value="([^"]+)"/', $regPage, $m4);
$regCsrf = $m4[1] ?? '';

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'                 => $regCsrf,
    'name'                  => $testPic,
    'business_name'         => $testBiz,
    'email'                 => $testEmail,
    'phone'                 => $testPhone,
    'company_address'       => $testAddr,
    'password'              => 'klaimRahasia2026',
    'password_confirmation' => 'klaimRahasia2026',
]));
$claimResult = curl_exec($ch);

check('claim registration redirects to client portal', str_contains($claimResult, 'Dashboard Klien') || str_contains($claimResult, 'Pesanan Saya'));
check('claim success flash message displayed', str_contains($claimResult, 'berhasil diklaim dan diaktifkan'));

// Verify in DB that password is now a valid bcrypt hash
$userStmt->execute([$testEmail]);
$claimedUser = $userStmt->fetch();

check('password updated from UNCLAIMED to bcrypt hash', !str_starts_with($claimedUser['password'], '!UNCLAIMED:') && password_verify('klaimRahasia2026', $claimedUser['password']));

// Step 5: Check client portal sees the order that admin created
curl_setopt($ch, CURLOPT_POST, false);
curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/klien/orders/');
$clientOrdersHtml = curl_exec($ch);

check('client order history includes the offline order invoice', str_contains($clientOrdersHtml, $createdOrder['invoice_number']));

// Cleanup test fixtures
$db->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([(int) $createdOrder['id']]);
$db->prepare('DELETE FROM orders WHERE id = ?')->execute([(int) $createdOrder['id']]);
$db->prepare('DELETE FROM users WHERE id = ?')->execute([(int) $createdUser['id']]);

@unlink($cookieFile);

echo "\n";
if ($failures !== []) {
    echo count($failures), " FAILED:\n";
    foreach ($failures as $f) {
        echo "  - $f\n";
    }
    exit(1);
}

echo "all manual order & account claim tests passed\n";
exit(0);
