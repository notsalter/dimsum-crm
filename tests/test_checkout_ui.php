<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/services/pricing.php';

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

echo '-- Checkout UI and Component Tests (S8) --', PHP_EOL, PHP_EOL;

// 1. File existence checks
echo '-- 1. File presence --', PHP_EOL;
check('public/klien/checkout.php exists', file_exists(__DIR__ . '/../public/klien/checkout.php'));
check('app/views/klien/checkout.php exists', file_exists(__DIR__ . '/../app/views/klien/checkout.php'));
check('public/assets/js/byob.js exists', file_exists(__DIR__ . '/../public/assets/js/byob.js'));
check('public/klien/api/capacity.php exists', file_exists(__DIR__ . '/../public/klien/api/capacity.php'));

// 2. Role Guard checks on line 1
echo PHP_EOL, '-- 2. Role guard on line 1 --', PHP_EOL;
$checkoutFirstLine = trim(fgets(fopen(__DIR__ . '/../public/klien/checkout.php', 'r')));
check('checkout.php has guard_client.php on line 1', str_contains($checkoutFirstLine, 'guard_client.php'), $checkoutFirstLine);

$apiFirstLine = trim(fgets(fopen(__DIR__ . '/../public/klien/api/capacity.php', 'r')));
check('capacity api endpoint has guard_client.php on line 1', str_contains($apiFirstLine, 'guard_client.php'), $apiFirstLine);

// 3. Verify JavaScript mirror with Node.js
echo PHP_EOL, '-- 3. JavaScript pricing engine mirror tests --', PHP_EOL;
$jsTestOutput = [];
$jsReturnCode = 0;
exec('node ' . escapeshellarg(__DIR__ . '/test_byob_js.js'), $jsTestOutput, $jsReturnCode);
check('node tests/test_byob_js.js passes all 8 pricing cases (exit 0)', $jsReturnCode === 0, 'exit=' . $jsReturnCode);

// 4. Capacity endpoint query logic
echo PHP_EOL, '-- 4. Capacity API query check --', PHP_EOL;
$db = db();
$stmt = $db->prepare(
    "WITH RECURSIVE days (n) AS (
        SELECT 0
        UNION ALL
        SELECT n + 1 FROM days WHERE n < 59
    ),
    date_range AS (
        SELECT DATE_ADD(CURDATE(), INTERVAL n DAY) AS d
        FROM days
    )
    SELECT 
        dr.d AS capacity_date,
        COALESCE(pc.max_pcs, :default_capacity) AS max_pcs,
        COALESCE(pc.booked_pcs, 0) AS booked_pcs
    FROM date_range dr
    LEFT JOIN production_capacities pc ON pc.capacity_date = dr.d
    ORDER BY dr.d ASC"
);
$stmt->execute(['default_capacity' => DEFAULT_CAPACITY]);
$capRows = $stmt->fetchAll();

check('capacity query returns 60 dates', count($capRows) === 60, 'count=' . count($capRows));
check('first date is today', $capRows[0]['capacity_date'] === date('Y-m-d'));
check('last date is +59 days', $capRows[59]['capacity_date'] === date('Y-m-d', strtotime('+59 days')));

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED:', PHP_EOL;

    foreach ($failures as $failure) {
        echo '  - ', $failure, PHP_EOL;
    }

    exit(1);
}

echo 'all checkout ui checks passed', PHP_EOL;
exit(0);
