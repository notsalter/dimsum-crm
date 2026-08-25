<?php

/**
 * Frozen contracts — docs/PLAN.md §3. The implementing files are named below;
 * they are written against these signatures and do not redesign them.
 *
 * Documentation only. Nothing here is declared, and this file is not included
 * anywhere: a real declaration would make the service that implements it fatal
 * on redeclaration.
 */

/**
 * app/services/pricing.php — pure. No PDO, no session, no globals, no I/O.
 * The catalog is passed in as an argument.
 *
 *   function byob_quote(array $lines, array $catalog): array
 *
 * $lines   [['product_id' => 1, 'quantity' => 10], ...]
 * $catalog product_id => ['price' => float, 'pcs_per_unit' => int,
 *                         'is_customizable' => bool]
 * returns  ['items'         => [['product_id' => ?, 'quantity' => ?, 'subtotal' => ?], ...],
 *           'total_pcs'     => int,
 *           'food_subtotal' => float,
 *           'box_fee'       => float,
 *           'promo_applied' => bool,
 *           'total_amount'  => float]
 */

/**
 * app/services/capacity.php — PRD §4. Capacity is denominated in pieces.
 *
 *   function capacity_remaining(PDO $db, string $date): int
 *   function capacity_commit(PDO $db, string $date, int $pcs): void
 *   function capacity_release(PDO $db, string $date, int $pcs): void
 *   function capacity_override(PDO $db, string $date, int $maxPcs, string $reason): void
 *
 * capacity_commit throws CapacityException when booked_pcs + pcs > max_pcs, and
 * is called at verification rather than at order creation (PLAN.md D1).
 */

/**
 * app/services/orders.php — PRD §5.3, §7.3, §7.4.
 *
 *   function next_invoice_number(PDO $db, string $date): string
 *   function create_order(PDO $db, int $userId, array $payload): int
 *   function verify_order(PDO $db, int $orderId, int $adminId): void
 *   function reject_order(PDO $db, int $orderId, string $reason): void
 *   function cancel_order(PDO $db, int $orderId): void
 *
 * next_invoice_number returns INV/YYYYMMDD/SEQ (PLAN.md D2).
 * create_order returns the id of the order it inserted.
 */

/**
 * app/services/rfm.php — PRD §9. Only 'Selesai' orders count.
 *
 *   function rfm_score_dimensions(int $recencyDays, int $freq, float $monetary): array
 *   function rfm_recalculate(PDO $db): int
 *
 * rfm_score_dimensions is pure. rfm_recalculate returns the number of rows
 * written.
 */
