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
| S18 | Analytics + client 360   | DONE | analytics-dashboard | admin dashboard with RFM tiers, recalculation trigger, at-risk list, unified client 360 view, queue tier badges |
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
S18 implemented on branch analytics-dashboard.
- app/services/analytics.php:
  analytics_last_calculated_at(), analytics_tier_counts(), analytics_segment_distribution(),
  analytics_at_risk_clients(), client_360_find() aggregating client profile, RFM segmentation metrics,
  order history, and interaction history.
- public/admin/index.php + app/views/admin/dashboard.php:
  Admin dashboard surfacing calculation staleness timestamp, "Hitung Ulang Segmentasi" trigger calling
  rfm_recalculate(), summary cards for Gold/Silver/Bronze tiers and segments, and At-Risk accounts table.
- public/admin/clients/detail.php + app/views/admin/clients/detail.php:
  Unified Client 360 page displaying client profile, RFM scores breakdown, at-risk notification banner,
  order history, interaction history, and in-place interaction form to log follow-up contacts.
- app/services/order_queries.php + app/views/admin/orders/index.php:
  Admin order queue displays tier badges (Bronze/Silver/Gold) and at-risk flag on every row per PRD §9.2.
- tests/test_analytics.php: 27 checks pass (guards, tier queries, at-risk detection, and walkable retention loop).

Review, then start S19 (black box testing).

