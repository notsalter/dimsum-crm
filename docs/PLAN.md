# PLAN

Reference document for coding agents. Sequencing lives in `EXECUTION_GUIDE.md`. Business rules live in `PRD.md`.

## 1. Stack

Native PHP 8.2+ · MySQL 8.0+ · PDO prepared statements · Tailwind via CDN · Laragon · phpMyAdmin.
No framework, no Composer, no autoloader, no build step. Explicit `require_once`.

## 2. Directory layout

```
dimsum-crm/
├── AGENTS.md              conventions (gitignored)
├── CLAUDE.md              one line: @AGENTS.md (gitignored)
├── .gitignore
├── docs/
│   ├── PRD.md             business rules — source of truth
│   ├── PLAN.md            this file
│   ├── EXECUTION_GUIDE.md slice prompts
│   └── PROGRESS.md        tracker (gitignored)
├── public/                ← Laragon document root
│   ├── index.php  login.php  register.php  logout.php
│   ├── proof.php          authenticated file serving
│   ├── klien/             client pages
│   ├── admin/             admin pages
│   └── assets/            css, js, img
├── app/
│   ├── config/config.php  credentials + constants (gitignored)
│   ├── lib/               db, auth, csrf, validate, flash, paginate,
│   │                      upload, helpers
│   ├── middleware/        guard_admin.php, guard_client.php
│   ├── services/          pricing, capacity, orders, order_queries,
│   │                      products, invoice, interactions, rfm
│   └── views/             layouts, partials, klien, admin
├── db/                    schema.sql, seed.sql, demo_seed.sql
├── storage/payment_proofs/  outside web root (gitignored)
└── tests/                 test_pricing.php, test_capacity.php, test_rfm.php
```

Constants in `config.php`: `BOX_FEE=1000`, `PROMO_THRESHOLD=150000`, `DEFAULT_CAPACITY=300`.

## 3. Frozen contracts

Written as signatures with docblocks in `app/services/_contracts.php` during S1. Agents implement against these; they do not redesign them.

```php
// pricing.php — pure, no DB, no I/O, no globals
function byob_quote(array $lines, array $catalog): array;
/* $lines   = [['product_id'=>1,'quantity'=>10], ...]
   $catalog = product_id => ['price'=>float,'pcs_per_unit'=>int,'is_customizable'=>bool]
   returns  = ['items'=>[['product_id'=>?,'quantity'=>?,'subtotal'=>?], ...],
               'total_pcs'=>int, 'food_subtotal'=>float, 'box_fee'=>float,
               'promo_applied'=>bool, 'total_amount'=>float] */

// capacity.php
function capacity_remaining(PDO $db, string $date): int;
function capacity_commit(PDO $db, string $date, int $pcs): void;    // throws CapacityException
function capacity_release(PDO $db, string $date, int $pcs): void;
function capacity_override(PDO $db, string $date, int $maxPcs, string $reason): void;

// orders.php
function next_invoice_number(PDO $db, string $date): string;        // INV/YYYYMMDD/SEQ
function create_order(PDO $db, int $userId, array $payload): int;
function verify_order(PDO $db, int $orderId, int $adminId): void;
function reject_order(PDO $db, int $orderId, string $reason): void;
function cancel_order(PDO $db, int $orderId): void;

// rfm.php
function rfm_score_dimensions(int $recencyDays, int $freq, float $monetary): array;  // pure
function rfm_recalculate(PDO $db): int;                             // rows written
```

## 4. Decisions

**D1 — capacity is committed at verification, not order creation.**
Per PRD §8.4. Consequence: several unverified orders on one date can collectively oversell. Mitigation: the admin capacity screen shows a *pending pcs* column (sum of `total_pcs` where status = `Menunggu Verifikasi`) so the human absorbs the risk. Accepted limitation — document in *kendala yang ditemukan*.

**D2 — invoice sequence.**
`INV/YYYYMMDD/SEQ`. Per-day max read with `SELECT ... FOR UPDATE` inside the order-creation transaction; `UNIQUE` index on `invoice_number` as backstop with one retry.

## 5. Schema freeze

`db/schema.sql` is written once in S2 from PRD §7 and never edited afterwards. If a later slice needs a column, amend PRD §7 first, then regenerate `schema.sql` wholesale and re-seed. Sequence diagrams must reference only entities that exist in it (PRD §1.2).

## 6. BA artefact schedule

PRD §11 artefacts carry the assessment weight. Produce each while the slice is fresh.

| After | Artefact |
|---|---|
| S2 | ERD / class diagram — must match the frozen schema |
| S3 | user matrix & role, stakeholder list, personas |
| S7 | black-box test table for pricing (reuse the 8 cases verbatim) |
| S9 | use case + scenario, checkout sequence diagram |
| S12 | state modeling diagram, verification sequence diagram |
| S18 | RFM recalculation sequence diagram |
| S19 | laporan hasil implementasi, kendala yang ditemukan (include D1) |

## 7. Open blockers

- Delete any prior Laravel install — PRD §2 specifies native PHP.
- Delete the duplicate database `dimsum-crm`; keep `dimsum_crm`.
- Laragon document root must resolve to `/public`.
- Owner interview: COGS per product line — blocks cost–benefit in BAB III, not the build.
