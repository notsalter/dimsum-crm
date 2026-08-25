<?php

require_once __DIR__ . '/../app/lib/db.php';

// SHOW CREATE TABLE takes an identifier, and identifiers cannot be bound as
// parameters. Safe here only because this list is a constant in this file —
// nothing from a request reaches it.
$tables = [
    'users',
    'products',
    'orders',
    'order_items',
    'production_capacities',
    'crm_rfm_metrics',
    'client_interactions',
];

$db      = db();
$missing = [];

foreach ($tables as $table) {
    try {
        $row = $db->query('SHOW CREATE TABLE ' . $table)->fetch();
    } catch (PDOException $ex) {
        $missing[] = $table;
        echo '-- ', $table, ': MISSING — ', $ex->getMessage(), PHP_EOL, PHP_EOL;
        continue;
    }

    echo $row['Create Table'], ';', PHP_EOL, PHP_EOL;
}

echo '-- tables found: ', count($tables) - count($missing), '/', count($tables), PHP_EOL;

if ($missing !== []) {
    echo '-- MISSING: ', implode(', ', $missing), PHP_EOL;
    exit(1);
}

echo '-- OK', PHP_EOL;
