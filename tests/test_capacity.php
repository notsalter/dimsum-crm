<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/capacity.php';

// A date far outside any real ordering window, so the fixture cannot collide with
// seeded capacity or with data a demo needs. Removed before and after the run, so
// the file is repeatable and self-healing if an earlier run died mid-way.
const TEST_DATE = '2099-01-15';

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

function fixture_row(PDO $db): ?array
{
    $stmt = $db->prepare(
        'SELECT max_pcs, booked_pcs, override_reason
         FROM production_capacities
         WHERE capacity_date = ?'
    );
    $stmt->execute([TEST_DATE]);
    $row = $stmt->fetch();

    return $row === false ? null : $row;
}

function booked(PDO $db): int
{
    $row = fixture_row($db);

    return $row === null ? -1 : (int) $row['booked_pcs'];
}

function ceiling(PDO $db): int
{
    $row = fixture_row($db);

    return $row === null ? -1 : (int) $row['max_pcs'];
}

function drop_fixture(PDO $db): void
{
    $db->prepare('DELETE FROM production_capacities WHERE capacity_date = ?')->execute([TEST_DATE]);
}

$db          = db();
$seededRows  = (int) $db->query('SELECT COUNT(*) FROM production_capacities')->fetchColumn();
$seededTotal = (int) $db->query('SELECT COALESCE(SUM(booked_pcs), 0) FROM production_capacities')->fetchColumn();

drop_fixture($db);

echo '-- capacity service, test date ', TEST_DATE, ', default ceiling ', DEFAULT_CAPACITY, PHP_EOL, PHP_EOL;

try {
    check(
        'remaining on an unopened date is the default ceiling',
        capacity_remaining($db, TEST_DATE) === DEFAULT_CAPACITY,
        'remaining=' . capacity_remaining($db, TEST_DATE)
    );
    check('an unopened date has no row yet', fixture_row($db) === null, '');

    echo PHP_EOL, '-- commit within the limit', PHP_EOL;
    capacity_commit($db, TEST_DATE, 100);
    check('commit of 100 books 100', booked($db) === 100, 'booked_pcs=' . booked($db));
    check(
        'remaining drops by the committed pcs',
        capacity_remaining($db, TEST_DATE) === DEFAULT_CAPACITY - 100,
        'remaining=' . capacity_remaining($db, TEST_DATE)
    );
    check('row was created on first use with the default ceiling', ceiling($db) === DEFAULT_CAPACITY, 'max_pcs=' . ceiling($db));

    echo PHP_EOL, '-- commit exceeding the limit', PHP_EOL;
    $caught = null;

    try {
        capacity_commit($db, TEST_DATE, 250);
    } catch (CapacityException $ex) {
        $caught = $ex;
    }

    check('commit of 250 over 100/300 throws CapacityException', $caught instanceof CapacityException, $caught === null ? 'nothing thrown' : $caught->getMessage());
    check('booked_pcs unchanged after the refusal', booked($db) === 100, 'booked_pcs=' . booked($db));

    echo PHP_EOL, '-- the ceiling itself is allowed, one pcs past it is not', PHP_EOL;
    capacity_commit($db, TEST_DATE, 200);
    check('commit that fills the ceiling exactly is allowed', booked($db) === 300, 'booked_pcs=' . booked($db));
    check('remaining is zero when full', capacity_remaining($db, TEST_DATE) === 0, 'remaining=' . capacity_remaining($db, TEST_DATE));

    $caught = null;

    try {
        capacity_commit($db, TEST_DATE, 1);
    } catch (CapacityException $ex) {
        $caught = $ex;
    }

    check('one pcs past a full date throws', $caught instanceof CapacityException, $caught === null ? 'nothing thrown' : 'threw');

    echo PHP_EOL, '-- release restores the prior value', PHP_EOL;
    capacity_release($db, TEST_DATE, 200);
    check('release of 200 returns booked_pcs to its pre-commit value of 100', booked($db) === 100, 'booked_pcs=' . booked($db));
    capacity_release($db, TEST_DATE, 100);
    check('release of the remainder empties the date', booked($db) === 0, 'booked_pcs=' . booked($db));
    check(
        'remaining is back to the full ceiling',
        capacity_remaining($db, TEST_DATE) === DEFAULT_CAPACITY,
        'remaining=' . capacity_remaining($db, TEST_DATE)
    );
    capacity_release($db, TEST_DATE, 50);
    check('release below zero floors at zero', booked($db) === 0, 'booked_pcs=' . booked($db));

    echo PHP_EOL, '-- override', PHP_EOL;
    capacity_override($db, TEST_DATE, 500, 'Tambahan shift malam untuk acara korporat');
    check('override raises the ceiling', ceiling($db) === 500, 'max_pcs=' . ceiling($db));
    check(
        'remaining follows the raised ceiling',
        capacity_remaining($db, TEST_DATE) === 500,
        'remaining=' . capacity_remaining($db, TEST_DATE)
    );
    check(
        'override_reason persists',
        fixture_row($db)['override_reason'] === 'Tambahan shift malam untuk acara korporat',
        'override_reason=' . var_export(fixture_row($db)['override_reason'], true)
    );
    check(
        'the raised ceiling admits a commit the default would have refused',
        (static function (PDO $db): bool {
            capacity_commit($db, TEST_DATE, 400);

            return booked($db) === 400;
        })($db),
        'booked_pcs=' . booked($db)
    );
    capacity_release($db, TEST_DATE, 400);

    $caught = null;

    try {
        capacity_override($db, TEST_DATE, 900, '   ');
    } catch (InvalidArgumentException $ex) {
        $caught = $ex;
    }

    check('override with a blank reason throws InvalidArgumentException', $caught instanceof InvalidArgumentException, $caught === null ? 'nothing thrown' : 'threw');
    check('ceiling unchanged after the refused override', ceiling($db) === 500, 'max_pcs=' . ceiling($db));

    echo PHP_EOL, '-- commit inside a transaction the caller owns (the S12 path)', PHP_EOL;
    capacity_commit($db, TEST_DATE, 10);
    $before = booked($db);

    $db->beginTransaction();
    capacity_commit($db, TEST_DATE, 40);
    $during    = booked($db);
    $stillOpen = $db->inTransaction();
    $db->rollBack();
    $after = booked($db);

    check('commit is visible inside the caller transaction', $during === $before + 40, 'before=' . $before . ' during=' . $during);
    check('commit did not close the transaction it was handed', $stillOpen === true, 'inTransaction=' . var_export($stillOpen, true));
    check('caller rollback undoes the commit', $after === $before, 'after=' . $after);

    echo PHP_EOL, '-- argument guards', PHP_EOL;

    foreach ([0, -5] as $badPcs) {
        $caught = null;

        try {
            capacity_commit($db, TEST_DATE, $badPcs);
        } catch (InvalidArgumentException $ex) {
            $caught = $ex;
        }

        check('capacity_commit rejects pcs of ' . $badPcs, $caught instanceof InvalidArgumentException, '');
    }

    $caught = null;

    try {
        capacity_release($db, TEST_DATE, 0);
    } catch (InvalidArgumentException $ex) {
        $caught = $ex;
    }

    check('capacity_release rejects pcs of 0', $caught instanceof InvalidArgumentException, '');
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    drop_fixture($db);
}

echo PHP_EOL, '-- seeded data untouched', PHP_EOL;
check(
    'production_capacities row count back to its starting value',
    (int) $db->query('SELECT COUNT(*) FROM production_capacities')->fetchColumn() === $seededRows,
    'rows=' . $db->query('SELECT COUNT(*) FROM production_capacities')->fetchColumn() . ' expected=' . $seededRows
);
check(
    'no booked_pcs left anywhere',
    (int) $db->query('SELECT COALESCE(SUM(booked_pcs), 0) FROM production_capacities')->fetchColumn() === $seededTotal,
    'sum=' . $db->query('SELECT COALESCE(SUM(booked_pcs), 0) FROM production_capacities')->fetchColumn()
);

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
