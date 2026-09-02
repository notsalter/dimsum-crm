# PROGRESS

<!-- AGENTS: read before starting. Work only the first non-DONE slice.
     At the end set its row to AWAITING_REVIEW, replace Handoff, STOP.
     Never set DONE. Never rewrite this file wholesale. -->

| ID | Slice | Status | Branch | Notes |
|----|-------|--------|--------|-------|
| S1  | Foundation               | DONE | foundation | stub page at public/index.php |
| S2  | Schema + seed            | DONE | db-schema | schema frozen here — PLAN.md §5 |
| S3  | Auth end-to-end          | DONE | auth | demo client seeded by test: pic@ptmajubersama.test |
| S4  | Product catalog          | DONE | product-catalog | branched off auth, not off main |
| S5  | Capacity service         | DONE | capacity-service | backend only, 27 checks pass |
| S6  | Capacity admin UI        | DONE | capacity-ui | 60 days list, pending pcs column (D1), override form |
| S7  | Pricing engine           | DONE | byob-pricing | pure, 39 checks pass |
| S8  | Checkout UI              | DONE | checkout-ui | BYOB configurator, live JS preview, capacity date picker, review screen |
| S9  | Order creation           | DONE | order-creation | both catalog blockers resolved here |
| S10 | Payment proof upload     | DONE | payment-proof | MIME/size validation, randomized storage, ownership-checked proof serving |
| S11 | Admin order queue        | DONE | order-queue | read-only queue, status/date filters, paginated list, order detail with payment proof preview |
| S12 | Status transitions       | DONE | status-transitions | explicit whitelist, transactional verify/reject/cancel/complete, client re-upload |
| S13 | Client order views       | DONE | client-order-views | client order list, detail view with items & derived packaging fee, rejection reason & re-upload form |
| S14 | Back-office order entry  | DONE | back-office-order-entry | reuses S8 configurator and existing quote/order/capacity services |
| S15 | Invoice                  | DONE | native-invoice | invoice data assembly, print-friendly single-page view with logo, delivery channel, itemised lines + IDR 0 promo line, @media print CSS |
| S16 | Interaction log          | DONE | interaction-log | admin-only form/list, fixed type whitelist, records admin_id |
| S17 | RFM engine               | DONE | rfm-engine | pure scoring + DB recalculation, 61 checks pass, upsert idempotent |
| S18 | Analytics + client 360   | DONE | analytics-dashboard | admin dashboard with RFM tiers, recalculation trigger, at-risk list, unified client 360 view, queue tier badges |
| S19 | Black box testing        | DONE | blackbox-tests | docs/BLACKBOX_TESTS.md 60 scenarios across all 12 modules tested and documented, 100% pass |
| S20 | Demo seed                | DONE | demo-seed | 6-month historical demo dataset with Gold, Silver, Bronze, At-Risk clients, capacity ceiling demo, live verification & re-upload orders |

## Decisions
D1, D2 — see docs/PLAN.md §4.

## Deviations from PRD
| PRD ref | PRD says | code does | why |
|---|---|---|---|
| PRD §4 / §8.4 | Komitmen kuota saat pemesanan | Kuota baru dikomit saat verifikasi admin (D1) | Mencegah penahanan kuota palsu (*holding attack*) oleh pesanan pending tanpa bukti bayar valid; dimitigasi via kolom Pending Pcs di admin capacity |

## Blockers
See docs/PLAN.md §7.

RESOLVED in S9 — both catalog gaps. db/seed.sql now creates five BYOB components
at PRD §3.1 unit prices (Siomay, Hakau, Fenkau, Isitmey at 4000; Lumpia at 5000;
pcs_per_unit 1, is_customizable 1) and one packaging row, 'Kotak Besar (Promo)',
price 0.00 with pcs_per_unit 0 so packaging never counts toward capacity. The
name is the lookup key, held in config.php as LARGE_BOX_PRODUCT_NAME — renaming
that product through the admin CRUD breaks order creation for promo carts.

RESOLVED in PRD §3.2 amendment — catalog tables in PRD §3.2 now explicitly list
the five BYOB component rows and the promo packaging line item, completely matching
what the system sells and seeds in db/seed.sql. All blockers resolved.

## Handoff
All 20 implementation slices (S1 through S20) tested and verified.
- Unit & service suites (pricing, capacity, RFM, interactions, claim) passing 100%.
- Service-layer black box suite (`php tests/blackbox_service.php`): all 46 rows pass (exit 0).
- HTTP black box suite (`php tests/blackbox_http.php`): all 41 rows pass against Laragon local environment (exit 0).
- Full 60-scenario black box documentation in `docs/BLACKBOX_TESTS.md` 100% Valid.
