<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/auth.php';
require_once __DIR__ . '/../app/services/orders.php';

$db = db();

echo "-- Stale Session & User FK Validation Test --\n\n";

$threw = false;
try {
    create_order($db, 99999, [
        'delivery_date'   => '2099-05-01',
        'delivery_method' => 'Pickup',
        'lines'           => [['product_id' => 1, 'quantity' => 1]],
    ]);
} catch (InvalidArgumentException $ex) {
    $threw = true;
    echo "PASS  create_order rejects non-existent user_id cleanly: {$ex->getMessage()}\n";
} catch (Throwable $ex) {
    echo "FAIL  unexpected exception: " . get_class($ex) . " - " . $ex->getMessage() . "\n";
    exit(1);
}

if (!$threw) {
    echo "FAIL  create_order did not throw for non-existent user\n";
    exit(1);
}

echo "\nall stale session checks passed\n";
exit(0);
