<?php

require_once __DIR__ . '/../app/services/pricing.php';

// Fixture catalog at PRD §3.1 and §3.2 prices. Ids are arbitrary: byob_quote()
// takes the catalog as an argument and never reads the database, so no products
// row has to exist for these. Steam and Lumpia in particular do not yet exist in
// db/seed.sql — see the open blocker in docs/PROGRESS.md.
const CATALOG = [
    1 => ['price' => 4000.00,   'pcs_per_unit' => 1,  'is_customizable' => true],  // Steam, per pc
    2 => ['price' => 5000.00,   'pcs_per_unit' => 1,  'is_customizable' => true],  // Lumpia, per pc
    3 => ['price' => 22000.00,  'pcs_per_unit' => 5,  'is_customizable' => false], // Kotak Pax Isi Lengkap
    4 => ['price' => 185000.00, 'pcs_per_unit' => 45, 'is_customizable' => false], // Kotak Gede (Platter)
];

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

function summary(array $quote): string
{
    return 'food=' . number_format($quote['food_subtotal'], 2, '.', '')
        . ' box=' . number_format($quote['box_fee'], 2, '.', '')
        . ' total=' . number_format($quote['total_amount'], 2, '.', '')
        . ' pcs=' . $quote['total_pcs']
        . ' promo=' . var_export($quote['promo_applied'], true)
        . ' lines=' . count($quote['items']);
}

function rejects(callable $call): ?InvalidArgumentException
{
    try {
        $call();
    } catch (InvalidArgumentException $ex) {
        return $ex;
    }

    return null;
}

echo '-- BYOB pricing, box fee ', BOX_FEE, ' per ', ITEMS_PER_BOX,
     ' items, promo at ', PROMO_THRESHOLD, PHP_EOL, PHP_EOL;

echo 'Case 1 — 4 steam + 1 lumpia', PHP_EOL;
$q = byob_quote([
    ['product_id' => 1, 'quantity' => 4],
    ['product_id' => 2, 'quantity' => 1],
], CATALOG);
echo '  ', summary($q), PHP_EOL;
check('1: one box', $q['box_fee'] === 1000.0, 'box_fee=' . $q['box_fee']);
check('1: fee 1000', $q['box_fee'] === (float) BOX_FEE, '');
check('1: no promo', $q['promo_applied'] === false, '');
check('1: food subtotal 21000', $q['food_subtotal'] === 21000.0, 'food=' . $q['food_subtotal']);
check('1: total 22000, the price of one Kotak Pax', $q['total_amount'] === 22000.0, 'total=' . $q['total_amount']);
check('1: total_pcs 5', $q['total_pcs'] === 5, 'pcs=' . $q['total_pcs']);

echo PHP_EOL, 'Case 2 — 5 steam', PHP_EOL;
$q = byob_quote([['product_id' => 1, 'quantity' => 5]], CATALOG);
echo '  ', summary($q), PHP_EOL;
check('2: one box, fee 1000', $q['box_fee'] === 1000.0, 'box_fee=' . $q['box_fee']);
check('2: no promo', $q['promo_applied'] === false, '');
check('2: total 21000', $q['total_amount'] === 21000.0, 'total=' . $q['total_amount']);

echo PHP_EOL, 'Case 3 — 6 steam', PHP_EOL;
$q = byob_quote([['product_id' => 1, 'quantity' => 6]], CATALOG);
echo '  ', summary($q), PHP_EOL;
check('3: two boxes, fee 2000', $q['box_fee'] === 2000.0, 'box_fee=' . $q['box_fee']);
check('3: the sixth item rounds the box up', (int) ceil(6 / ITEMS_PER_BOX) === 2, '');
check('3: total 26000', $q['total_amount'] === 26000.0, 'total=' . $q['total_amount']);

echo PHP_EOL, 'Case 4 — food subtotal exactly 150000 (30 lumpia)', PHP_EOL;
$q = byob_quote([['product_id' => 2, 'quantity' => 30]], CATALOG);
echo '  ', summary($q), PHP_EOL;
check('4: food subtotal is exactly the threshold', $q['food_subtotal'] === (float) PROMO_THRESHOLD, 'food=' . $q['food_subtotal']);
check('4: promo ON at exactly 150000', $q['promo_applied'] === true, '');
check('4: box fee 0', $q['box_fee'] === 0.0, 'box_fee=' . $q['box_fee']);
check('4: total is the food subtotal alone', $q['total_amount'] === 150000.0, 'total=' . $q['total_amount']);
check('4: six small boxes were waived', 6 === (int) ceil(30 / ITEMS_PER_BOX), '');
check('4: a packaging line was recorded', count($q['items']) === 2, 'lines=' . count($q['items']));
check('4: packaging line is 0.00', $q['items'][1]['subtotal'] === 0.0, 'subtotal=' . var_export($q['items'][1]['subtotal'], true));
check('4: packaging line quantity 1', $q['items'][1]['quantity'] === 1, '');
check('4: packaging product_id left for S9 to resolve', $q['items'][1]['product_id'] === null, 'product_id=' . var_export($q['items'][1]['product_id'], true));

echo PHP_EOL, 'Case 5 — food subtotal 149000 (36 steam + 1 lumpia)', PHP_EOL;
$q = byob_quote([
    ['product_id' => 1, 'quantity' => 36],
    ['product_id' => 2, 'quantity' => 1],
], CATALOG);
echo '  ', summary($q), PHP_EOL;
check('5: food subtotal 149000, one rupiah band below the trigger', $q['food_subtotal'] === 149000.0, 'food=' . $q['food_subtotal']);
check('5: promo OFF', $q['promo_applied'] === false, '');
check('5: 37 items make 8 boxes, fee 8000', $q['box_fee'] === 8000.0, 'box_fee=' . $q['box_fee']);
check('5: total 157000', $q['total_amount'] === 157000.0, 'total=' . $q['total_amount']);
check('5: no packaging line', count($q['items']) === 2, 'lines=' . count($q['items']));

echo PHP_EOL, 'Case 6 — 1x Kotak Gede', PHP_EOL;
$q = byob_quote([['product_id' => 4, 'quantity' => 1]], CATALOG);
echo '  ', summary($q), PHP_EOL;
check('6: total_pcs 45', $q['total_pcs'] === 45, 'pcs=' . $q['total_pcs']);
check('6: no box fee', $q['box_fee'] === 0.0, 'box_fee=' . $q['box_fee']);
check('6: total is the platter price', $q['total_amount'] === 185000.0, 'total=' . $q['total_amount']);
check('6: 185000 does not trigger the promo, having no boxes to waive', $q['promo_applied'] === false, 'promo=' . var_export($q['promo_applied'], true));
check('6: no packaging line', count($q['items']) === 1, 'lines=' . count($q['items']));

echo PHP_EOL, 'Case 7 — empty cart', PHP_EOL;
$ex = rejects(static fn (): array => byob_quote([], CATALOG));
check('7: empty cart rejected', $ex instanceof InvalidArgumentException, $ex === null ? 'nothing thrown' : $ex->getMessage());

echo PHP_EOL, 'Case 8 — negative or fractional quantity', PHP_EOL;

foreach ([
    'negative int -3'       => -3,
    'negative string "-3"'  => '-3',
    'zero'                  => 0,
    'fractional float 2.5'  => 2.5,
    'fractional string 2.5' => '2.5',
    'whole float 3.0'       => 3.0,
    'empty string'          => '',
    'null'                  => null,
] as $label => $quantity) {
    $ex = rejects(static fn (): array => byob_quote([['product_id' => 1, 'quantity' => $quantity]], CATALOG));
    check('8: ' . $label . ' rejected', $ex instanceof InvalidArgumentException, $ex === null ? 'ACCEPTED' : $ex->getMessage());
}

$ex = rejects(static fn (): array => byob_quote([['product_id' => 99, 'quantity' => 1]], CATALOG));
check('8: product not in the catalog rejected', $ex instanceof InvalidArgumentException, $ex === null ? 'ACCEPTED' : $ex->getMessage());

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
