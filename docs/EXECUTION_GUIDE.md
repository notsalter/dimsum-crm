# EXECUTION GUIDE

21 slices, S0 → S20, in order. One slice = one branch = one prompt = one manual test.

## 1. Files

You save three into `docs/`: `PRD.md`, `PLAN.md`, this file.
S0 generates the rest: `AGENTS.md`, `CLAUDE.md`, `.gitignore`, `docs/PROGRESS.md`, folder tree, `db/000_create_database.sql`.

## 2. Per-slice loop

```bash
git checkout main && git checkout -b slice-07     # 1 branch
                                                  # 2 paste the Sn prompt
                                                  # 3 read its plan, say go
git add -A && git commit -m "add capacity service with row locking"
                                                  # 5 test by hand — the "Check:" line
git commit -am "fix: booking allowed past max_pcs when booked_pcs was null"
                                                  # 7 set the PROGRESS row to DONE
git commit -am "mark capacity service reviewed"
git checkout main && git merge slice-07 --no-ff && git push
```

Slice went badly: `git checkout main && git branch -D slice-07`, then re-prompt describing what broke. Don't debug a bad slice.

Commit rules: **commit every time something works — 2–4 times per slice** · each slice below lists its own commit points · push once per slice at merge, never at the end · keep the fix commits · lowercase imperative messages, no slice IDs, no AI mentions · `--no-ff` on merge · never squash.

## 3. Model split

Gemini Flash (frontend): S6, S8, S11, S13, S15, S18.
Claude Opus (everything else).
Every frontend prompt opens with: *the service layer already exists and is tested — call it, do not modify it.*
Antigravity side chat is read-only: use it to review a finished diff against the PRD, or to explain code you don't follow, before merging.

## 4. docs/PROGRESS.md

```markdown
# PROGRESS

<!-- AGENTS: read before starting. Work only the first non-DONE slice.
     At the end set its row to AWAITING_REVIEW, replace Handoff, STOP.
     Never set DONE. Never rewrite this file wholesale. -->

| ID | Slice | Status | Branch | Notes |
|----|-------|--------|--------|-------|
| S1  | Foundation               | TODO |  |  |
| S2  | Schema + seed            | TODO |  |  |
| S3  | Auth end-to-end          | TODO |  |  |
| S4  | Product catalog          | TODO |  |  |
| S5  | Capacity service         | TODO |  |  |
| S6  | Capacity admin UI        | TODO |  |  |
| S7  | Pricing engine           | TODO |  |  |
| S8  | Checkout UI              | TODO |  |  |
| S9  | Order creation           | TODO |  |  |
| S10 | Payment proof upload     | TODO |  |  |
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

## Handoff
Nothing built. Start S1.
```

---

## 5. Prompts

Agents read `docs/PRD.md` themselves. Paste nothing but the block.

### S0 — Bootstrap

Open Claude Code in the empty `dimsum-crm` folder.

```
You are starting in an empty folder inside Laragon's www directory on
Windows. Native PHP 8.2 / MySQL project — no framework, no Composer,
no build step.

In order:

1. git init

2. Create: docs/ public/ app/config/ app/lib/ app/middleware/
   app/services/ app/views/ db/ storage/payment_proofs/ tests/
   Put an empty .gitkeep in storage/payment_proofs/.

3. STOP and ask me to paste three documents into docs/: PRD.md,
   PLAN.md, EXECUTION_GUIDE.md. Wait for all three. Read PRD.md and
   PLAN.md fully before continuing.

4. Write .gitignore exactly:
      app/config/config.php
      storage/payment_proofs/*
      !storage/payment_proofs/.gitkeep
      AGENTS.md
      CLAUDE.md
      .claude/
      .agents/
      docs/PROGRESS.md
      *.log
      .idea/
      .vscode/
      Thumbs.db
      desktop.ini

5. Write AGENTS.md at the root, under 150 lines:
   - Stack and layout: copy from PLAN.md §1 and §2.
   - Coding rules: all queries prepared; all output through e();
     CSRF verified on every state-changing POST; role guard on line 1
     of every protected page; no SQL inside view files.
   - Comment policy: comments explain WHY, not WHAT. No line-restating
     comments, no section banners, no docblocks on obvious functions,
     no mention of AI or generation. Do comment non-obvious choices
     (locking, retries, ordering) and cite PRD sections for business
     rules.
   - Deny rules, verbatim:
       * Never modify app/services/ unless the prompt names that file.
       * Never edit db/schema.sql after S2 is merged.
       * Never run destructive git or SQL commands without asking.
       * Never mark a PROGRESS row DONE — use AWAITING_REVIEW.
   - Tests run as: php tests/test_name.php from the project root.

6. Write CLAUDE.md containing exactly one line: @AGENTS.md

7. Write docs/PROGRESS.md from EXECUTION_GUIDE.md §4.

8. Write db/000_create_database.sql — CREATE DATABASE dimsum_crm,
   utf8mb4 / utf8mb4_unicode_ci. Do not connect to MySQL.

9. git add -A && git commit -m "project skeleton and conventions"

No application code. Stop after step 9.
```

**Then:** phpMyAdmin → SQL → paste `db/000_create_database.sql` → Go. Delete the stray `dimsum-crm` database.

**Commits:** `project skeleton and conventions` → merge, push

---

### S1 — Foundation

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S1 — Foundation.
Build per docs/PLAN.md §2:
- app/config/config.php + config.example.php (dummy credentials)
- app/lib/db.php — PDO, ERRMODE_EXCEPTION, emulated prepares OFF
- app/lib/helpers.php — e(), redirect(), rupiah(), old()
- app/lib/flash.php
- app/views/layouts/main.php + nav partial, Tailwind via CDN
- app/services/_contracts.php — signatures from PLAN.md §3,
  docblocks only, NO function bodies

Nothing else. No tables, no queries, no auth, no features.

Done when a stub page renders in the layout, and a deliberately wrong
DB password shows a visible exception rather than a blank page.

Set PROGRESS row S1 to AWAITING_REVIEW. Stop.
```
**Check:** stub page loads; break the DB password and confirm you see the error.

**Commits:** `add pdo connection and helpers` → `add base layout and contracts` → fixes → `mark foundation reviewed` → merge, push

---

### S2 — Schema + seed

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S2 — Database schema. Read docs/PRD.md §7 in full.

Build:
- db/schema.sql — all 7 tables exactly per §7. Exact column names,
  types, ENUM values, FK actions (orders.user_id CASCADE,
  order_items.product_id RESTRICT, client_interactions.admin_id
  RESTRICT), UNIQUE on users.email, orders.invoice_number,
  production_capacities.capacity_date, crm_rfm_metrics.user_id.
  created_at and updated_at DATETIME on every table.
- db/seed.sql — 1 admin, the 2 products from §3.2, 60 days of
  production_capacities at max_pcs 300.
- tests/verify_schema.php — prints SHOW CREATE TABLE for all 7.

Do NOT invent columns. If §7 looks incomplete, STOP and tell me.

Done when both files run clean on a fresh database and
verify_schema.php output matches §7 column for column.

Set PROGRESS row S2 to AWAITING_REVIEW. Stop.
```
**Check:** read `verify_schema.php` output against PRD §7 line by line. Schema freezes here — your ERD must match it.

**Commits:** `add database schema` → `add seed data` → fixes → `mark schema reviewed` → merge, push

---

### S3 — Auth

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S3 — Authentication. Read docs/PRD.md §2.1, §6, §8.1.

Build:
- app/lib/csrf.php — token per session, verified on every
  state-changing POST
- app/lib/validate.php
- app/lib/auth.php — password_hash/password_verify,
  session_regenerate_id(true) on privilege change
- app/middleware/guard_admin.php, guard_client.php
- public/register.php, login.php, logout.php + views
- public/klien/index.php, public/admin/index.php as empty stubs

Registration captures PIC name, company name, email, phone, company
address. Account is ACTIVE immediately — no approval gate (§6).

No product, order or catalog features.

Done when: register → login → correct dashboard; client hitting
/admin/ gets 403; POST without CSRF token rejected; duplicate email
shows a validation message, not a 500.

Set PROGRESS row S3 to AWAITING_REVIEW. Stop.
```
**Check:** all four by hand. Log in as client, type the admin URL manually.

**Commits:** `add csrf and validation helpers` → `add authentication and role guards` → `add login and registration pages` → fixes → `mark auth reviewed` → merge, push

---

### S4 — Product catalog

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S4 — Product catalog. Read docs/PRD.md §3.

Build:
- app/services/products.php — queries only, no HTML
- app/lib/paginate.php — LIMIT/OFFSET helper
- admin list (paginated), create, edit, delete
- client read-only catalog page

Deleting a product referenced in order_items fails on the RESTRICT
foreign key. Catch it and show a friendly message.

This sets the pattern every later admin screen copies: service →
list → form → validate → flash → redirect. Make it clean.

Set PROGRESS row S4 to AWAITING_REVIEW. Stop.
```
**Check:** create, edit, delete a throwaway product. Read this diff carefully — you're approving a pattern that recurs six times.

**Commits:** `add product service` → `add product admin crud` → `add client catalog page` → fixes → `mark catalog reviewed` → merge, push

---

### S5 — Capacity service

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S5 — Capacity service. BACKEND ONLY, no UI, no HTML anywhere.
Read docs/PRD.md §4 and the contracts in docs/PLAN.md §3.

Build app/services/capacity.php: capacity_remaining, capacity_commit,
capacity_release, capacity_override.

capacity_commit runs in a transaction with SELECT ... FOR UPDATE on
the capacity row and throws CapacityException when
booked_pcs + pcs > max_pcs. capacity_override requires a non-empty
reason.

Build tests/test_capacity.php: commit within limit, commit exceeding
limit, release restores prior value, override raises ceiling and the
reason persists. RUN IT and paste the output.

Set PROGRESS row S5 to AWAITING_REVIEW. Stop.
```
**Check:** the pasted test output. If it wrote tests without running them, make it run them.

**Commits:** `add capacity service` → `add capacity tests` → fixes → `mark capacity service reviewed` → merge, push

---

### S6 — Capacity admin UI *(Gemini)*

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S6 — Capacity admin screens.
app/services/capacity.php already exists and is tested. Do NOT modify it.

Build:
- admin capacity list for the next 60 days: date, max_pcs, booked_pcs,
  remaining, and a "pending pcs" column (sum of total_pcs for orders
  on that date with status 'Menunggu Verifikasi' — see PLAN.md D1).
  The orders table is empty for now; write the query anyway.
- override form: raise max_pcs for a date, reason mandatory, calls
  capacity_override().

Set PROGRESS row S6 to AWAITING_REVIEW. Stop.
```

**Commits:** `add capacity admin views` → `add capacity override form` → fixes → `mark capacity ui reviewed` → merge, push

---

### S7 — Pricing engine ★

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S7 — BYOB pricing. PURE PHP, NO DATABASE, NO UI, NO JAVASCRIPT.
Read docs/PRD.md §3.1, §3.2, §3.3.

Build app/services/pricing.php with byob_quote() per the signature in
PLAN.md §3. Pure function: no PDO, no session, no globals, no I/O.
Catalog is passed in as an argument.

Rules: box fee = ceil(total_items / 5) x 1000. When BYOB food subtotal
reaches 150000 or more: box fees waived, packaging becomes a free
large box written as a line item with subtotal 0.00,
promo_applied = true.

Build tests/test_pricing.php with exactly these and RUN IT:
 1. 4 steam + 1 lumpia            → 1 box, fee 1000, no promo
 2. 5 steam                       → 1 box, fee 1000
 3. 6 steam                       → 2 boxes, fee 2000
 4. food subtotal exactly 150000  → promo ON, box fee 0
 5. food subtotal 149000          → promo OFF
 6. 1x Kotak Gede                 → total_pcs 45, no box fee
 7. empty cart                    → rejected
 8. negative or fractional qty    → rejected

Paste the output.

Set PROGRESS row S7 to AWAITING_REVIEW. Stop.
```
★ Never merge with S8. Cases 4 and 5 are a one-rupiah boundary; if it's wrong and the UI already exists you'll spend an evening blaming JavaScript.
**Check:** compute cases 1, 3, 4 on paper.

**Commits:** `add byob pricing engine` → `add pricing tests` → fixes → `mark pricing reviewed` → merge, push

---

### S8 — Checkout UI *(Gemini)*

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S8 — Checkout front end. NO ORDER SUBMISSION.
Read docs/PRD.md §8.2, §5.1, §5.2.

Build:
- public/klien/checkout.php: BYOB configurator (Steam and Lumpia
  quantity controls), Kotak Gede as a separate item, live price preview
- public/assets/js/byob.js: mirrors app/services/pricing.php FOR
  DISPLAY ONLY. Do not modify pricing.php.
- capacity-aware date picker: small PHP endpoint returning remaining
  capacity per date; full dates disabled; nearest available date
  suggested as advice, not a substitution
- delivery method selector (GoSend / Kurir Toko / Pickup), bank panel
  (Bank BCA 1234567890 a.n Dimsum Jakarta), payment proof file input
- review screen showing the final quote

The form must NOT submit anywhere. Stop at the review screen.

Done when the JS preview matches tests/test_pricing.php on all 8
cases. Verify and report.

Set PROGRESS row S8 to AWAITING_REVIEW. Stop.
```

**Commits:** `add checkout configurator` → `add live price preview` → `add capacity aware date picker` → fixes → `mark checkout ui reviewed` → merge, push

---

### S9 — Order creation

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S9 — Order creation backend.
Read docs/PRD.md §5.3, §7.3, §7.4 and docs/PLAN.md §4 (D1, D2).

Build in app/services/orders.php:
- next_invoice_number() — INV/YYYYMMDD/SEQ, per-day max read with
  SELECT ... FOR UPDATE inside the creation transaction, UNIQUE index
  as backstop with one retry (D2)
- create_order() — recompute the quote by calling byob_quote()
  server-side and DISCARD any client-supplied total; insert orders +
  order_items in ONE transaction; status 'Menunggu Verifikasi'; store
  total_pcs, total_amount, promo_applied

Per D1, do NOT commit capacity here.

Wire the S8 review screen to submit here.

Done when a tampered client-side total still stores the correct server
value, and a forced mid-transaction failure leaves no orphan
order_items rows.

Set PROGRESS row S9 to AWAITING_REVIEW. Stop.
```
**Check:** dev tools → edit the hidden total to 1 → submit → confirm the database has the real figure.

**Commits:** `add invoice number generator` → `add order creation` → `wire checkout submission` → fixes → `mark order creation reviewed` → merge, push

---

### S10 — Payment proof ★

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S10 — Payment proof upload and serving. SECURITY-CRITICAL.
Read docs/PRD.md §2.1.

Build:
- app/lib/upload.php: validate MIME with finfo on actual file
  contents, NOT the client-supplied type; whitelist jpg/png/pdf; cap
  at 2MB; rename to bin2hex(random_bytes(16)) + extension; store in
  /storage/payment_proofs, outside the web root
- wire into the S9 submit handler
- public/proof.php: check session and ownership (requester owns the
  order, or is admin) before streaming

Verify and report on each:
 1. a PHP file renamed .jpg is rejected
 2. a direct URL to /storage/payment_proofs/... returns 404
 3. client A cannot fetch client B's proof via proof.php

Set PROGRESS row S10 to AWAITING_REVIEW. Stop.
```
★ Review this one with a second model before merging.

**Commits:** `add upload validation` → `add authenticated proof serving` → fixes → `mark upload reviewed` → merge, push

---

### S11 — Admin order queue *(Gemini)*

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S11 — Admin order queue. READ-ONLY.
Read docs/PRD.md §5.3, §6.

Build:
- app/services/order_queries.php — list with status and date filters,
  pagination; single order detail with items and client
- admin queue view
- admin order detail view with payment proof preview via proof.php

No buttons that change anything.

Set PROGRESS row S11 to AWAITING_REVIEW. Stop.
```

**Commits:** `add order query service` → `add admin order queue` → fixes → `mark order queue reviewed` → merge, push

---

### S12 — Status transitions

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S12 — Order status transitions.
Read docs/PRD.md §5.3, §8.4 and docs/PLAN.md D1.

First build an explicit transition whitelist — an array of
[from_status => allowed_to_statuses] per §5.3. Every state change goes
through it. Anything not listed is refused.

Then in app/services/orders.php:
- verify_order(): status → 'Diproses', capacity_commit() with the
  order's total_pcs on its delivery_date, stamp verified_by and
  verified_at. ONE transaction — if capacity_commit throws, the status
  change rolls back too.
- reject_order(): status → 'Ditolak', store rejection_reason
- cancel_order(): status → 'Dibatalkan', capacity_release() if the
  order was 'Diproses'
- mark 'Selesai'

Add the client re-upload path: an order in 'Ditolak' accepts a new
proof and returns to 'Menunggu Verifikasi'.

Done when every §5.3 transition works and no other is reachable;
verify-then-cancel returns booked_pcs to its starting value;
verifying an order for a full date fails cleanly with status unchanged.

Set PROGRESS row S12 to AWAITING_REVIEW. Stop.
```
**Check:** verify-then-cancel against the capacity screen. The number must return exactly to where it started.

**Commits:** `add transition whitelist` → `add verify and reject` → `add cancel and capacity release` → fixes → `mark transitions reviewed` → merge, push

---

### S13 — Client order views *(Gemini)*

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S13 — Client order list and detail.
A client sees only their own orders: status, delivery date, items,
total, and when status is 'Ditolak' the rejection reason plus a
re-upload form.

Reuse app/services/order_queries.php. Do not duplicate its queries.

Set PROGRESS row S13 to AWAITING_REVIEW. Stop.
```

**Commits:** `add client order views` → fixes → `mark client views reviewed` → merge, push

---

### S14 — Back-office order entry

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S14 — Admin order entry for walk-in and telephone orders.
Read docs/PRD.md §8.3.

Admin selects client, delivery date, delivery method, items, submits.
Reuse the S8 configurator markup and call the EXISTING byob_quote()
and create_order(). Capacity override per §4 is permitted here.

Write ZERO new pricing logic. If you find yourself reimplementing box
fees or the promo threshold, STOP and tell me.

Set PROGRESS row S14 to AWAITING_REVIEW. Stop.
```

**Commits:** `add back office order entry` → fixes → `mark back office reviewed` → merge, push

---

### S15 — Invoice *(Gemini)*

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S15 — Native invoice. Read docs/PRD.md §8.5.

Build app/services/invoice.php (data assembly) and a print-friendly
view: logo, invoice number, client PIC and company details, delivery
channel, itemised lines INCLUDING the IDR 0.00 promo packaging line,
payment status, notes. @media print CSS hides nav and chrome.

Access: owning client and any admin only.

Done when Chrome print preview shows a clean single page.

Set PROGRESS row S15 to AWAITING_REVIEW. Stop.
```

**Commits:** `add invoice service` → `add printable invoice view` → fixes → `mark invoice reviewed` → merge, push

---

### S16 — Interaction log

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S16 — Client interaction log. Read docs/PRD.md §8.6, §7.7.

Build app/services/interactions.php plus an admin form and list.
Types: follow_up, komplain, penawaran, lainnya. Records admin_id.

ADMIN ONLY. No client-facing route may expose these. Confirm this
explicitly when you report back.

Set PROGRESS row S16 to AWAITING_REVIEW. Stop.
```

**Commits:** `add interaction log` → fixes → `mark interaction log reviewed` → merge, push

---

### S17 — RFM engine ★

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S17 — RFM engine. BACKEND ONLY, NO UI.
Read docs/PRD.md §9 in full.

Build app/services/rfm.php:
- rfm_score_dimensions() — PURE, no DB. Bands exactly per §9.1.
  Boundaries are INCLUSIVE (<= and >=).
- rfm_recalculate() — aggregate ONLY orders with status 'Selesai';
  compute R/F/M per client; score each; concatenate rfm_score; derive
  segment and tier per §9.2; set is_at_risk = 1 where R <= 2 AND
  F >= 3; upsert crm_rfm_metrics; stamp calculated_at.

Build tests/test_rfm.php with a seeded fixture and hand-checkable
expected values. Include: a client with zero 'Selesai' orders; a
client exactly on the boundaries (15 days, 8 orders, IDR 1,000,000);
an at-risk client (low R, high F); a client whose only orders are
'Dibatalkan'. RUN IT and paste the output. Run it a second time and
confirm the result is identical — the upsert must not duplicate rows.

Set PROGRESS row S17 to AWAITING_REVIEW. Stop.
```
★ This is what distinguishes the thesis. A boundary off-by-one is invisible in the UI and surfaces at the sidang.
**Check:** the boundary client's expected score, on paper.

**Commits:** `add rfm scoring` → `add rfm recalculation` → `add rfm tests` → fixes → `mark rfm reviewed` → merge, push

---

### S18 — Analytics + client 360 *(Gemini)*

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S18 — Analytics dashboard and client 360.
Read docs/PRD.md §9.2, §8.6. Do not modify app/services/rfm.php.

Build:
- analytics queries: segment distribution, tier counts, At-Risk list
- admin dashboard showing those plus the calculated_at timestamp, and
  a "Hitung Ulang Segmentasi" button calling rfm_recalculate()
- client 360 screen: order history + current tier + At-Risk flag +
  interaction history, all on ONE page (§8.6)
- tier badge (Bronze/Silver/Gold) on admin order queue rows (§9.2)

Done when this loop is walkable without leaving the system: see an
At-Risk client on the dashboard, open them, log a follow-up, see it
in their history.

Set PROGRESS row S18 to AWAITING_REVIEW. Stop.
```

**Commits:** `add analytics queries` → `add admin dashboard` → `add client detail view` → fixes → `mark analytics reviewed` → merge, push

---

### S19 — Black box testing

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S19 — Black box test documentation. Read docs/PRD.md §10.

Produce docs/BLACKBOX_TESTS.md in Indonesian, table columns:
No | Skenario | Input | Hasil yang Diharapkan | Hasil Aktual | Kesimpulan

Cover: registration, login, BYOB pricing and promo trigger, capacity
rejection, proof upload, verification, rejection, every status
transition, invoice printing, interaction logging, RFM recalculation.
Reuse the 8 cases from tests/test_pricing.php verbatim for pricing.

Then execute every row against the running system, fill in Hasil
Aktual, and list what failed. Report first — fix nothing yet.

Set PROGRESS row S19 to AWAITING_REVIEW. Stop.
```
Goes straight into BAB IV.

**Commits:** `add black box test document` → one commit per fix → `mark testing complete` → merge, push

---

### S20 — Demo seed

```
Read AGENTS.md and docs/PROGRESS.md first.

SLICE S20 — Demo data.
Build db/demo_seed.sql: a 6-month history such that rfm_recalculate()
yields at least one Champion (Gold), one Loyal (Silver), one Bronze,
one At-Risk. Also:
- two upcoming delivery dates near the 300 pcs ceiling, to demo the
  capacity block
- one order at 'Menunggu Verifikasi' with a proof, for a live
  verification demo
- one order at 'Ditolak', for the re-upload demo

Confirm by running rfm_recalculate() and printing the segments.

Set PROGRESS row S20 to AWAITING_REVIEW. Stop.
```

---

## 6. Rules

1. Branch before every slice; delete the branch when it goes wrong. Re-prompting costs minutes, untangling costs evenings.
2. Never accept a diff you can't read. "It works" and "I can defend this at the sidang" are different states.
3. The agent saying it works is not evidence. Make it paste test output; run the **Check** yourself.
4. Log deviations in PROGRESS.md immediately — they become *kendala yang ditemukan*.
5. Draw the BA artefacts on the schedule in PLAN.md §6, while the slice is fresh.

**Commits:** `add demo seed data` → fixes → `mark demo seed reviewed` → merge, push
