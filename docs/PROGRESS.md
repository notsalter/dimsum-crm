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
| S13 | Client order views       | DONE | client-order-views | client order list, detail view with items & derived packaging fee, rejection reason & re-upload form |
| S14 | Back-office order entry  | AWAITING_REVIEW | back-office-order-entry | reuses S8 configurator and existing quote/order/capacity services |
| S15 | Invoice                  | DONE | native-invoice | invoice data assembly, print-friendly single-page view with logo, delivery channel, itemised lines + IDR 0 promo line, @media print CSS |
| S16 | Interaction log          | AWAITING_REVIEW | interaction-log | admin-only form/list, fixed type whitelist, records admin_id |
| S17 | RFM engine               | DONE | rfm-engine | pure scoring + DB recalculation, 61 checks pass, upsert idempotent |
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
S17 built on branch rfm-engine, one commit, not merged.
- app/services/rfm.php:
  rfm_score_dimensions(int, int, string): pure function, no DB. Scores R/F/M per
  PRD §9.1 bands (inclusive boundaries), derives segment + tier per §9.2, sets
  is_at_risk = 1 where R <= 2 AND F >= 3. Uses bccomp for DECIMAL monetary.
  rfm_recalculate(PDO): aggregates only 'Selesai' orders per client via LEFT JOIN,
  clients with zero completed orders get R=1/F=1/M=1. Upserts crm_rfm_metrics
  (ON DUPLICATE KEY UPDATE), stamps calculated_at.
- tests/test_rfm.php: 61 checks, exit 0.
  Fixtures: boundary client (15 days, 8 orders, IDR 1,000,000 → 555 / Champions / Gold),
  at-risk client (61 days, 5 orders, IDR 600,000 → 144 / Loyal / Silver / at-risk),
  zero-order client (→ 111 / New / Bronze), cancelled-only client (3 Dibatalkan → 111 / Bronze).
  All boundary scores (2/3/4) tested. Idempotent upsert verified: second run produces
  identical row count and scores.

Review, then start S18 (analytics dashboard + client 360).
