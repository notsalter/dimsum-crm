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
| S11 | Admin order queue        | TODO |  |  |
| S12 | Status transitions       | TODO |  |  |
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
S9 built on branch order-creation, four commits, not merged.

app/services/orders.php — next_invoice_number() and create_order() only; the
three S12 functions are not stubbed. tests/test_orders.php, 39 checks, exit 0.
The S8 review screen now submits: the form wraps the modal so the confirm button
inside it posts the configurator fields, and enctype is multipart ready for S10.

Verified through the running form, not only the unit test: posting
total_amount=1, total_pcs=1, promo_applied=1 and status=Selesai alongside a real
cart stored 22000.00 / 5 / 0 / Menunggu Verifikasi. A promo cart stored the
Lumpia line at 150000.00 and the packaging line at 0.00 against the Kotak Besar
product. booked_pcs stayed 0 throughout (D1).

Four things S10 and S12 need to know:
- create_order() refuses to run inside a caller's transaction, because D2's one
  retry has to be able to roll back and start again. S14 calls it plainly.
- payment_proof is now the randomized stored filename produced by S10's upload
  handler.
- the invoice sequence is per ORDER date, not per delivery date. Neither PLAN.md
  D2 nor PRD §7.3 says which; an invoice number records when it was issued.
- the box fee is not stored anywhere. orders has no box_fee column (PRD §7.3), so
  the invoice in S15 has to derive it as total_amount minus the sum of
  order_items.subtotal. The promo packaging line is stored as a row; the
  small-box fee is not.

Quantity is still unbounded — S7 flagged that 2.5 million steam produces a total
above orders.total_amount DECIMAL(12,2). create_order does not cap it, so that
insert fails with a driver error rather than a message. Worth a cap before S19.

S10 implemented on branch payment-proof. Upload validation uses finfo on file
contents, stores randomized names outside the web root, and proof.php enforces
order ownership or admin access before streaming.
