<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/validate.php';
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/services/capacity.php';

const TEST_ADMIN_DATE = '2099-03-20';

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

$db = db();

function drop_admin_fixture(PDO $db): void
{
    $db->prepare('DELETE FROM orders WHERE invoice_number LIKE \'TEST/CAP/%\'')->execute();
    $db->prepare('DELETE FROM production_capacities WHERE capacity_date = ?')->execute([TEST_ADMIN_DATE]);
}

drop_admin_fixture($db);

echo '-- capacity admin screen & query tests --', PHP_EOL, PHP_EOL;

try {
    echo '-- 1. 60-day query generation --', PHP_EOL;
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
            COALESCE(pc.booked_pcs, 0) AS booked_pcs,
            pc.override_reason,
            COALESCE((
                SELECT SUM(o.total_pcs) 
                FROM orders o 
                WHERE o.delivery_date = dr.d 
                  AND o.status = 'Menunggu Verifikasi'
            ), 0) AS pending_pcs
        FROM date_range dr
        LEFT JOIN production_capacities pc ON pc.capacity_date = dr.d
        ORDER BY dr.d ASC"
    );
    $stmt->execute(['default_capacity' => DEFAULT_CAPACITY]);
    $rows = $stmt->fetchAll();

    check('60-day query returns exactly 60 rows', count($rows) === 60, 'count=' . count($rows));
    check('first row is today', $rows[0]['capacity_date'] === date('Y-m-d'), 'first=' . ($rows[0]['capacity_date'] ?? 'none'));
    check('last row is 59 days from today', $rows[59]['capacity_date'] === date('Y-m-d', strtotime('+59 days')), 'last=' . ($rows[59]['capacity_date'] ?? 'none'));
    check('default max_pcs is DEFAULT_CAPACITY', (int) $rows[0]['max_pcs'] === DEFAULT_CAPACITY, 'max_pcs=' . $rows[0]['max_pcs']);

    echo PHP_EOL, '-- 2. Pending pcs calculation (PLAN.md D1) --', PHP_EOL;
    $adminUserId = (int) $db->query('SELECT id FROM users WHERE role = \'admin\' LIMIT 1')->fetchColumn();

    // Insert orders with different statuses on TEST_ADMIN_DATE
    $insertOrder = $db->prepare(
        "INSERT INTO orders (invoice_number, user_id, order_date, delivery_date, delivery_method, total_pcs, total_amount, promo_applied, status)
         VALUES (:inv, :uid, NOW(), :deliv_date, 'GoSend', :pcs, 100000.00, 0, :status)"
    );

    $insertOrder->execute([
        'inv'        => 'TEST/CAP/INV1',
        'uid'        => $adminUserId,
        'deliv_date' => TEST_ADMIN_DATE,
        'pcs'        => 75,
        'status'     => 'Menunggu Verifikasi',
    ]);

    $insertOrder->execute([
        'inv'        => 'TEST/CAP/INV2',
        'uid'        => $adminUserId,
        'deliv_date' => TEST_ADMIN_DATE,
        'pcs'        => 45,
        'status'     => 'Menunggu Verifikasi',
    ]);

    $insertOrder->execute([
        'inv'        => 'TEST/CAP/INV3',
        'uid'        => $adminUserId,
        'deliv_date' => TEST_ADMIN_DATE,
        'pcs'        => 60,
        'status'     => 'Ditolak',
    ]);

    $insertOrder->execute([
        'inv'        => 'TEST/CAP/INV4',
        'uid'        => $adminUserId,
        'deliv_date' => TEST_ADMIN_DATE,
        'pcs'        => 90,
        'status'     => 'Diproses',
    ]);

    $pendingCheckStmt = $db->prepare(
        "SELECT COALESCE(SUM(total_pcs), 0)
         FROM orders
         WHERE delivery_date = ? AND status = 'Menunggu Verifikasi'"
    );
    $pendingCheckStmt->execute([TEST_ADMIN_DATE]);
    $pendingSum = (int) $pendingCheckStmt->fetchColumn();

    check('pending pcs sums only Menunggu Verifikasi orders (75 + 45 = 120)', $pendingSum === 120, 'pending_pcs=' . $pendingSum);

    echo PHP_EOL, '-- 3. Capacity override execution and validation --', PHP_EOL;
    capacity_override($db, TEST_ADMIN_DATE, 500, 'Permintaan katering skala besar BUMN');

    $fetchStmt = $db->prepare(
        'SELECT max_pcs, booked_pcs, override_reason
         FROM production_capacities
         WHERE capacity_date = ?'
    );
    $fetchStmt->execute([TEST_ADMIN_DATE]);
    $capRow = $fetchStmt->fetch();

    check('override raises max_pcs to 500', (int) $capRow['max_pcs'] === 500, 'max_pcs=' . $capRow['max_pcs']);
    check('override persists mandatory reason', $capRow['override_reason'] === 'Permintaan katering skala besar BUMN', 'reason=' . $capRow['override_reason']);

    // Blank reason validation
    $blankReasonCaught = false;
    try {
        capacity_override($db, TEST_ADMIN_DATE, 600, '   ');
    } catch (InvalidArgumentException $ex) {
        $blankReasonCaught = true;
    }
    check('blank reason is rejected', $blankReasonCaught === true);

    // Negative ceiling validation
    $negCeilingCaught = false;
    try {
        capacity_override($db, TEST_ADMIN_DATE, -10, 'Uji negatif');
    } catch (InvalidArgumentException $ex) {
        $negCeilingCaught = true;
    }
    check('negative ceiling is rejected', $negCeilingCaught === true);

    echo PHP_EOL, '-- 4. View and Controller file presence --', PHP_EOL;
    check('public/admin/capacity/index.php exists', file_exists(__DIR__ . '/../public/admin/capacity/index.php'));
    check('public/admin/capacity/override.php exists', file_exists(__DIR__ . '/../public/admin/capacity/override.php'));
    check('app/views/admin/capacity/index.php exists', file_exists(__DIR__ . '/../app/views/admin/capacity/index.php'));
    check('app/views/admin/capacity/form.php exists', file_exists(__DIR__ . '/../app/views/admin/capacity/form.php'));
} finally {
    drop_admin_fixture($db);
}

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED:', PHP_EOL;

    foreach ($failures as $failure) {
        echo '  - ', $failure, PHP_EOL;
    }

    exit(1);
}

echo 'all capacity admin checks passed', PHP_EOL;
exit(0);
