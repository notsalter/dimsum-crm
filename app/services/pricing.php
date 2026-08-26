<?php

// PLAN.md §2 puts BOX_FEE and PROMO_THRESHOLD in config.php. Requiring it brings
// in the two constants and nothing else — no connection, no session, no request
// state — so byob_quote() stays a function of its arguments alone.
require_once __DIR__ . '/../config/config.php';

// All money is computed in whole sen and divided back only in the return.
// DECIMAL(10,2) permits two decimals, and a float sum of such prices can land a
// hair below a round number: at PRD §3.3's threshold that would silently flip the
// promo off at exactly 150000. Integers cannot drift.
const SEN_PER_RUPIAH = 100;

// PRD §3.1 — one small box holds five items.
const ITEMS_PER_BOX = 5;

function byob_quote(array $lines, array $catalog): array
{
    if ($lines === []) {
        throw new InvalidArgumentException('Keranjang kosong.');
    }

    $items           = [];
    $totalPcs        = 0;
    $foodSubtotalSen = 0;

    // Tracked apart from the cart totals because both packaging rules are about
    // BYOB alone: see the box fee and promo comments below.
    $byobPcs         = 0;
    $byobSubtotalSen = 0;

    foreach ($lines as $index => $line) {
        if (!is_array($line)) {
            throw new InvalidArgumentException('Baris ' . $index . ' bukan baris pesanan yang valid.');
        }

        $productId = byob_product_id($line['product_id'] ?? null, $index);

        if (!isset($catalog[$productId])) {
            throw new InvalidArgumentException('Produk ' . $productId . ' tidak ada di katalog.');
        }

        $quantity = byob_quantity($line['quantity'] ?? null, $index);
        $product  = $catalog[$productId];

        $priceSen    = (int) round(((float) $product['price']) * SEN_PER_RUPIAH);
        $subtotalSen = $priceSen * $quantity;
        $pcs         = $quantity * (int) $product['pcs_per_unit'];

        $items[] = [
            'product_id' => $productId,
            'quantity'   => $quantity,
            'subtotal'   => (float) ($subtotalSen / SEN_PER_RUPIAH),
        ];

        $totalPcs        += $pcs;
        $foodSubtotalSen += $subtotalSen;

        // Only customizable lines are packed into small boxes. Kotak Pax already
        // carries its box inside the 22000 and Kotak Gede is a platter (PRD §3.2),
        // so neither draws a box fee — which is what is_customizable is for.
        if (!empty($product['is_customizable'])) {
            $byobPcs         += $pcs;
            $byobSubtotalSen += $subtotalSen;
        }
    }

    // PRD §3.3 measures the threshold against the BYOB food subtotal, not the
    // whole cart. A Kotak Gede on its own clears 150000 but has no small box fee
    // to waive and no packaging to upgrade, so it must not trigger the promo.
    $promoApplied = $byobPcs > 0
        && $byobSubtotalSen >= PROMO_THRESHOLD * SEN_PER_RUPIAH;

    $boxFeeSen = 0;

    if ($byobPcs > 0 && !$promoApplied) {
        $boxFeeSen = (int) ceil($byobPcs / ITEMS_PER_BOX) * (BOX_FEE * SEN_PER_RUPIAH);
    }

    if ($promoApplied) {
        // PRD §3.3 records the waived packaging as an IDR 0.00 line rather than
        // dropping it, so the invoice shows what was given away.
        //
        // product_id is left unresolved: this function is pure and the catalog
        // contract in PLAN.md §3 carries no marker identifying the large box.
        // S9 must map this to a real products row before insert, because
        // order_items.product_id is NOT NULL behind a RESTRICT foreign key.
        $items[] = [
            'product_id' => null,
            'quantity'   => 1,
            'subtotal'   => 0.0,
        ];
    }

    return [
        'items'         => $items,
        'total_pcs'     => $totalPcs,
        'food_subtotal' => (float) ($foodSubtotalSen / SEN_PER_RUPIAH),
        'box_fee'       => (float) ($boxFeeSen / SEN_PER_RUPIAH),
        'promo_applied' => $promoApplied,
        'total_amount'  => (float) (($foodSubtotalSen + $boxFeeSen) / SEN_PER_RUPIAH),
    ];
}

function byob_product_id(mixed $value, int|string $index): int
{
    if (is_int($value)) {
        return $value;
    }

    // Ids arrive from a form as digit strings.
    if (is_string($value) && ctype_digit($value)) {
        return (int) $value;
    }

    throw new InvalidArgumentException('product_id pada baris ' . $index . ' tidak valid.');
}

function byob_quantity(mixed $value, int|string $index): int
{
    if (is_int($value)) {
        $quantity = $value;
    } elseif (is_string($value) && ctype_digit($value)) {
        // ctype_digit rejects '2.5' and '-3' as well as anything non-numeric, so
        // fractional and negative quantities never reach the arithmetic.
        $quantity = (int) $value;
    } else {
        throw new InvalidArgumentException(
            'Jumlah pada baris ' . $index . ' harus bilangan bulat, bukan ' . get_debug_type($value) . '.'
        );
    }

    if ($quantity < 1) {
        throw new InvalidArgumentException('Jumlah pada baris ' . $index . ' harus minimal 1.');
    }

    return $quantity;
}
