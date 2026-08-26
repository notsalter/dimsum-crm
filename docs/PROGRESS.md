# PROGRESS

<!-- AGENTS: read before starting. Work only the first non-DONE slice.
     At the end set its row to AWAITING_REVIEW, replace Handoff, STOP.
     Never set DONE. Never rewrite this file wholesale. -->

| ID | Slice | Status | Branch | Notes |
|----|-------|--------|--------|-------|
| S1  | Foundation               | DONE | foundation | stub page at public/index.php |
| S2  | Schema + seed            | DONE | db-schema | schema frozen here — PLAN.md §5 |
| S3  | Auth end-to-end          | AWAITING_REVIEW | auth | demo client seeded by test: pic@ptmajubersama.test |
| S4  | Product catalog          | AWAITING_REVIEW | product-catalog | branched off auth, not off main |
| S5  | Capacity service         | AWAITING_REVIEW | capacity-service | backend only, 27 checks pass |
| S6  | Capacity admin UI        | AWAITING_REVIEW | capacity-ui | 60 days list, pending pcs column (D1), override form |
| S7  | Pricing engine           | AWAITING_REVIEW | byob-pricing | pure, 39 checks pass |
| S8  | Checkout UI              | AWAITING_REVIEW | checkout-ui | BYOB configurator, live JS preview, capacity date picker, review screen |
| S9  | Order creation           | AWAITING_REVIEW | order-creation | both catalog blockers resolved here |
| S10 | Payment proof upload     | AWAITING_REVIEW | payment-proof | MIME/size validation, randomized storage, ownership-checked proof serving |
| S11 | Admin order queue        | AWAITING_REVIEW | order-queue | read-only queue, status/date filters, paginated list, order detail with payment proof preview |
| S12 | Status transitions       | AWAITING_REVIEW | status-transitions | explicit whitelist, transactional verify/reject/cancel/complete, client re-upload |
| S13 | Client order views       | TODO |  |  |
| S14 | Back-office order entry  | TODO |  |  |
| S15 | Invoice                  | TODO |  |  |
| S16 | Interaction log          | TODO |  |  |
| S17 | RFM engine               | TODO |  |  |
| S18 | Analytics + client 360   | TODO |  |  |
| S19 | Black box testing        | TODO |  |  |
| S20 | Demo seed                | TODO |  |  |

## Decisions
D1, D2 — see docs/PLAN.md §4.

## Deviations from PRD
(PRD ref | PRD says | code does | why)

## Blockers
See docs/PLAN.md §7.

RESOLVED in S9 — both catalog gaps. db/seed.sql now creates five BYOB components
at PRD §3.1 unit prices (Siomay, Hakau, Fenkau, Isitmey at 4000; Lumpia at 5000;
pcs_per_unit 1, is_customizable 1) and one packaging row, 'Kotak Besar (Promo)',
price 0.00 with pcs_per_unit 0 so packaging never counts toward capacity. The
name is the lookup key, held in config.php as LARGE_BOX_PRODUCT_NAME — renaming
that product through the admin CRUD breaks order creation for promo carts.

STILL OWED: amend PRD §3.2 to list these rows, so the document matches what the
system sells. §3.1 already gives the prices and names, and §3.3 already requires
per-piece steam and lumpia, so nothing here was invented — but §3.2 is the
catalog table an examiner will read.

## Handoff
S11 built on branch order-queue, two commits, not merged.
- app/services/order_queries.php:
  Reusable queries for order listing (orders_count, orders_page) with status,
  delivery_date, and user_id filters, integer-bound LIMIT/OFFSET, client join;
  and single order detail query (order_find_with_details) fetching client, verifier,
  and line items with product names and subtotals.
- public/admin/orders/index.php + app/views/admin/orders/index.php:
  Admin queue view with status and delivery date filters, status badges, proof indicator,
  and pagination. READ-ONLY: no state-modifying buttons.
- public/admin/orders/detail.php + app/views/admin/orders/detail.php:
  Admin order detail view with client info, delivery info, itemised lines breakdown,
  derived packaging fee, status history, and payment proof preview (image/PDF via proof.php).
- tests/test_order_queries.php: 14 checks pass, exit 0.

S12 implemented on branch status-transitions. All status changes pass through
ORDER_TRANSITIONS; verification commits capacity and status atomically, rejection
and cancellation are transactional, and rejected clients can re-upload proof.
tests/test_status_transitions.php covers the whitelist, capacity restoration,
atomic full-date rejection, and client re-upload path.

