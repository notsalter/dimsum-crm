const assert = require('assert');
const { byobQuote, formatRupiah, BOX_FEE, PROMO_THRESHOLD, ITEMS_PER_BOX } = require('../public/assets/js/byob.js');

const CATALOG = {
    1: { price: 4000.00,   pcs_per_unit: 1,  is_customizable: true },  // Steam, per pc
    2: { price: 5000.00,   pcs_per_unit: 1,  is_customizable: true },  // Lumpia, per pc
    3: { price: 22000.00,  pcs_per_unit: 5,  is_customizable: false }, // Kotak Pax Isi Lengkap
    4: { price: 185000.00, pcs_per_unit: 45, is_customizable: false }, // Kotak Gede (Platter)
};

let passed = 0;
let failed = 0;

function check(label, cond, detail = '') {
    if (cond) {
        console.log(`PASS  ${label}` + (detail ? `  [${detail}]` : ''));
        passed++;
    } else {
        console.log(`FAIL  ${label}` + (detail ? `  [${detail}]` : ''));
        failed++;
    }
}

function rejects(fn) {
    try {
        fn();
        return null;
    } catch (err) {
        return err;
    }
}

console.log(`-- BYOB JS preview tests (mirroring test_pricing.php) --\n`);

// Case 1 — 4 steam + 1 lumpia
console.log('Case 1 — 4 steam + 1 lumpia');
let q = byobQuote([
    { product_id: 1, quantity: 4 },
    { product_id: 2, quantity: 1 }
], CATALOG);
check('1: one box', q.box_fee === 1000, `box_fee=${q.box_fee}`);
check('1: fee 1000', q.box_fee === BOX_FEE);
check('1: no promo', q.promo_applied === false);
check('1: food subtotal 21000', q.food_subtotal === 21000, `food=${q.food_subtotal}`);
check('1: total 22000, the price of one Kotak Pax', q.total_amount === 22000, `total=${q.total_amount}`);
check('1: total_pcs 5', q.total_pcs === 5, `pcs=${q.total_pcs}`);

// Case 2 — 5 steam
console.log('\nCase 2 — 5 steam');
q = byobQuote([{ product_id: 1, quantity: 5 }], CATALOG);
check('2: one box, fee 1000', q.box_fee === 1000, `box_fee=${q.box_fee}`);
check('2: no promo', q.promo_applied === false);
check('2: total 21000', q.total_amount === 21000, `total=${q.total_amount}`);

// Case 3 — 6 steam
console.log('\nCase 3 — 6 steam');
q = byobQuote([{ product_id: 1, quantity: 6 }], CATALOG);
check('3: two boxes, fee 2000', q.box_fee === 2000, `box_fee=${q.box_fee}`);
check('3: the sixth item rounds the box up', Math.ceil(6 / ITEMS_PER_BOX) === 2);
check('3: total 26000', q.total_amount === 26000, `total=${q.total_amount}`);

// Case 4 — food subtotal exactly 150000 (30 lumpia)
console.log('\nCase 4 — food subtotal exactly 150000 (30 lumpia)');
q = byobQuote([{ product_id: 2, quantity: 30 }], CATALOG);
check('4: food subtotal is exactly the threshold', q.food_subtotal === PROMO_THRESHOLD, `food=${q.food_subtotal}`);
check('4: promo ON at exactly 150000', q.promo_applied === true);
check('4: box fee 0', q.box_fee === 0, `box_fee=${q.box_fee}`);
check('4: total is the food subtotal alone', q.total_amount === 150000, `total=${q.total_amount}`);
check('4: six small boxes were waived', Math.ceil(30 / ITEMS_PER_BOX) === 6);
check('4: a packaging line was recorded', q.items.length === 2, `lines=${q.items.length}`);
check('4: packaging line is 0.00', q.items[1].subtotal === 0);
check('4: packaging line quantity 1', q.items[1].quantity === 1);
check('4: packaging product_id is null', q.items[1].product_id === null);

// Case 5 — food subtotal 149000 (36 steam + 1 lumpia)
console.log('\nCase 5 — food subtotal 149000 (36 steam + 1 lumpia)');
q = byobQuote([
    { product_id: 1, quantity: 36 },
    { product_id: 2, quantity: 1 }
], CATALOG);
check('5: food subtotal 149000, one rupiah band below the trigger', q.food_subtotal === 149000, `food=${q.food_subtotal}`);
check('5: promo OFF', q.promo_applied === false);
check('5: 37 items make 8 boxes, fee 8000', q.box_fee === 8000, `box_fee=${q.box_fee}`);
check('5: total 157000', q.total_amount === 157000, `total=${q.total_amount}`);
check('5: no packaging line', q.items.length === 2, `lines=${q.items.length}`);

// Case 6 — 1x Kotak Gede
console.log('\nCase 6 — 1x Kotak Gede');
q = byobQuote([{ product_id: 4, quantity: 1 }], CATALOG);
check('6: total_pcs 45', q.total_pcs === 45, `pcs=${q.total_pcs}`);
check('6: no box fee', q.box_fee === 0, `box_fee=${q.box_fee}`);
check('6: total is the platter price', q.total_amount === 185000, `total=${q.total_amount}`);
check('6: 185000 does not trigger the promo, having no boxes to waive', q.promo_applied === false);
check('6: no packaging line', q.items.length === 1, `lines=${q.items.length}`);

// Case 7 — empty cart
console.log('\nCase 7 — empty cart');
let err = rejects(() => byobQuote([], CATALOG));
check('7: empty cart rejected', err !== null, err ? err.message : '');

// Case 8 — negative or fractional quantity
console.log('\nCase 8 — negative or fractional quantity');
const badInputs = [
    ['negative int -3', -3],
    ['negative string "-3"', '-3'],
    ['zero', 0],
    ['fractional float 2.5', 2.5],
    ['fractional string 2.5', '2.5'],
    ['empty string', ''],
    ['null', null],
];

for (const [label, val] of badInputs) {
    err = rejects(() => byobQuote([{ product_id: 1, quantity: val }], CATALOG));
    check(`8: ${label} rejected`, err !== null);
}

err = rejects(() => byobQuote([{ product_id: 99, quantity: 1 }], CATALOG));
check('8: product not in the catalog rejected', err !== null);

console.log(`\nResults: ${passed} passed, ${failed} failed`);
if (failed > 0) {
    process.exit(1);
}
console.log('all checks passed');
