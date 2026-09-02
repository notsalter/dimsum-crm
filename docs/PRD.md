# PRODUCT REQUIREMENT DOCUMENT (PRD)

**Project:** Dimsum Jakarta CRM & Corporate Order Management System
**Version:** 11.0
**Audience:** System Evaluators / Academic Project Examiners (UPN "Veteran" Jakarta)

Business rationale and defence arguments are held in *Spesifikasi Bisnis Final v1.0*, which prevails on any conflict. This document governs technical specification, schema, and functional requirements.

---

## 1. Overview

A web-based B2B catering order platform for corporate and event clients — companies ordering in volume for meetings, gatherings, and internal events — replacing manual WhatsApp ordering. It comprises a registered-client storefront, a back office, a native invoice generator, an interaction log, and an RFM segmentation engine mapped to three loyalty tiers. Retail and anonymous ordering are out of scope.

### 1.1 Current Process (As-Is)

Ordering runs entirely through WhatsApp: the client enquires, staff send the menu, the client confirms items, staff request full payment plus delivery cost upfront, and the order is passed to the kitchen verbally. Invoices are produced in a third-party app. Nothing is recorded in a form that supports order history, capacity planning, or client analysis.

This is the source material for BAB III's proses bisnis berjalan and fishbone analysis. It also justifies §8.5 — invoicing is currently an external dependency, not a solved problem.

### 1.2 Deliverable Scope

Per Pedoman FIK 2024 §2.2.3.2, the Junior Business Analyst deliverable centres on analysis and design artefacts (§10), which carry the assessment weight. The pedoman's implementation clause additionally requires *implementasi dari seluruh proses yang dirancang* — every designed process must be built.

This system is therefore delivered as a **complete design specification plus a fully implemented, running system**, demonstrated on site at Dimsum Jakarta. Prototype-only scope is not claimed.

Two consequences follow, and they govern every decision in this document:

- **Design scope and build scope are identical.** Nothing is specified here that is not intended to be built. Any feature added to the design adds a corresponding implementation obligation.
- **The schema in §7 must match the entity classes appearing in the sequence diagrams.** Design the two together rather than sequentially.

---

## 2. Technology Stack

| Layer | Technology |
|---|---|
| Local environment | Laragon (bundles Apache, PHP, MySQL) |
| Backend | Native PHP 8.2+ — no framework |
| Database | MySQL 8.0+, accessed via PDO with prepared statements throughout |
| Frontend | HTML, CSS, JavaScript; Tailwind CSS via CDN |
| Auth & roles | Hand-built: `password_hash()` / `password_verify()`, PHP sessions, role guard included at the top of every protected page |
| Diagramming | draw.io / Lucidchart |
| Wireframing & Hi-Fi | Figma |

**Framework rationale.** Native PHP is chosen over a framework so that every line of the system is authored and explainable by the developer. Peer theses at FIK use the same stack, and the business logic that distinguishes this system (§3.3, §4, §9) is arithmetic and SQL aggregation — none of it depends on framework facilities.

### 2.1 Hand-Built Infrastructure

The following are supplied by frameworks but must be written here. They carry no business logic but are prerequisites for the feature work:

- **Session & authentication** — login, logout, session regeneration on privilege change, role guard.
- **CSRF protection** — token issued per session, verified on every state-changing POST.
- **Input validation & escaping** — server-side validation on all forms; `htmlspecialchars()` on all output.
- **File upload handling** — payment proof uploads validated for MIME type and size, stored under a randomised filename, outside the web root, served through a PHP handler rather than a direct path. This is the highest-risk surface in the system.
- **Pagination** — `LIMIT` / `OFFSET` helpers for admin list views.

### 2.2 BYOB Computation

Without a server-rendering component library, the BYOB pricing rules (§3.3) exist in two implementations: JavaScript for the live price preview as the client adjusts quantities, and PHP for validation at submission.

**The server implementation is authoritative.** The submitted order total is recomputed server-side and the client-supplied figure discarded; if they disagree, the server value is written. The duplicated rules — `ceil(total_items / 5)` and a single threshold comparison — are small enough that divergence risk is low, and the authoritative recomputation makes divergence non-exploitable.

---

## 3. Product Catalog & Pricing

### 3.1 Unit Economics

| Item | Price |
|---|---|
| Steam line — Siomay, Hakau, Fenkau, Isitmey | IDR 4,000 / pc |
| Fried line — Lumpia | IDR 5,000 / pc |
| Small box (holds 5 items) | IDR 1,000 / box |
| Large box | Promotional upgrade, IDR 0 |

### 3.2 Catalog Items

#### Pre-configured Bundles

| Product | Composition | Pieces | Price |
|---|---|---|---|
| Kotak Pax Isi Lengkap | 4 Steam + 1 Lumpia + 1 Box | 5 | IDR 22,000 |
| Kotak Gede (Platter) | 40 Steam + 5 Lumpia | 45 | IDR 185,000 |

Kotak Gede is a standalone catalog item, orderable at any time without cart subtotal restriction. It is the natural unit for event catering, where headcount rather than piece count drives the order.

#### BYOB Components (Per-piece Items)

Orderable units used in the Build Your Own Bundle (BYOB) configurator:

| Product | Category | Pieces | Unit Price | Customizable |
|---|---|---|---|---|
| Siomay | Steam | 1 | IDR 4,000 | Yes (`is_customizable = 1`) |
| Hakau | Steam | 1 | IDR 4,000 | Yes (`is_customizable = 1`) |
| Fenkau | Steam | 1 | IDR 4,000 | Yes (`is_customizable = 1`) |
| Isitmey | Steam | 1 | IDR 4,000 | Yes (`is_customizable = 1`) |
| Lumpia | Fried | 1 | IDR 5,000 | Yes (`is_customizable = 1`) |

#### Packaging Items

| Product | Purpose | Pieces | Price |
|---|---|---|---|
| Kotak Besar (Promo) | Promotional packaging upgrade (food subtotal ≥ IDR 150,000) | 0 | IDR 0 |

### 3.3 Build Your Own Bundle (BYOB)

Clients configure custom volumes of Steam and Lumpia. Packaging is computed automatically:

$$\text{Box Fee} = \lceil \text{Total Items} / 5 \rceil \times \text{IDR 1,000}$$

**Promotional trigger:** when BYOB food subtotal reaches ≥ IDR 150,000, all small box fees are waived and packaging is upgraded to a free large box, recorded as an IDR 0.00 line item.

### 3.4 No Minimum Order Quantity

No MOQ is enforced. Volume orientation arises from the nature of the buyer — corporate and event clients order to headcount — reinforced by product structure (Kotak Gede = 45 pcs per unit), the IDR 150,000 threshold acting as a de facto order-value floor, and the daily capacity ceiling.

---

## 4. Production Capacity

Capacity is denominated in pieces. Each order's draw is the sum of `quantity × pcs_per_unit` across its line items, stored as `orders.total_pcs`.

- Default ceiling: **300 pcs per day**, stored per date in `production_capacities.max_pcs`, adjustable without code change.
- Orders in status `Diproses` sharing a `delivery_date` accumulate in `booked_pcs`.
- Remaining capacity = `max_pcs − booked_pcs`.
- The delivery-date selector shows remaining capacity, disables full dates, and proposes the nearest available alternative.
- Cancellation releases the order's `total_pcs` back to the pool.

All clients draw from the same pool; there is no reserved allocation by tier.

**Override.** Admin may raise `max_pcs` for a given date; `override_reason` is mandatory, preserving the business justification for later review.

---

## 5. Delivery & Payment

### 5.1 Delivery Methods

| Method | Shipping Cost |
|---|---|
| GoSend | Manual entry or flat zone rate |
| Kurir Toko (in-house fleet) | Manual entry |
| Pickup (Ambil Sendiri) | IDR 0 |

### 5.2 Payment

Settled in full before production; no down-payment or credit terms. Account displayed at checkout: **Bank BCA 1234567890 a.n Dimsum Jakarta**. The client uploads a transfer receipt (`payment_proof`) before submitting. Admin verifies or rejects; rejection returns the order for re-upload.

### 5.3 Status Flow

| Status | Owner | Meaning |
|---|---|---|
| `Menunggu Verifikasi` | Admin | Proof uploaded, awaiting review |
| `Ditolak` | Klien Korporat | Invalid proof; re-upload returns order to `Menunggu Verifikasi` |
| `Diproses` | Admin | Funds confirmed; capacity locked; kitchen preparing through to dispatch or pickup |
| `Selesai` | Admin | Received by client; counts toward RFM |
| `Dibatalkan` | Admin | Capacity released; excluded from RFM |

---

## 6. Roles & Permissions

Anonymous checkout is not supported; a stable `user_id` is a prerequisite for RFM computation and for the interaction history that makes the account a relationship rather than a transaction. Clients register with PIC name, company name, email, phone, and company address, and may order immediately on registration.

**There is no separate account-approval gate.** Client screening happens once, at payment verification (§8.4): an account is only ever a prospect until Admin approves its transfer proof, and no production capacity is committed before that point. A second pre-order approval step would add a waiting state without adding control.

| Function | Klien Korporat | Admin |
|---|---|---|
| Register company account | ✓ | — |
| Compose BYOB order | ✓ | ✓ |
| Select delivery date | ✓ | ✓ |
| Upload payment proof | ✓ | — |
| Verify / reject proof | — | ✓ |
| Manage product catalog | — | ✓ |
| Set capacity / override | — | ✓ |
| Update order status | — | ✓ |
| Print invoice | ✓ | ✓ |
| Log client interaction | — | ✓ |
| Recalculate & view RFM analytics | — | ✓ |
| Cancel order | — | ✓ |

**Single admin role.** Dimsum Jakarta is a small operation in which the owner personally reviews orders and confirms payments. Splitting the back office into separate finance and production roles would model a segregation of duties the business does not practise, and would add an actor to every use case, activity, and sequence diagram without reflecting reality.

---

## 7. Database Schema

Seven tables. All carry `created_at` and `updated_at` (DATETIME).

**7.1 `users`** — `id` (PK, BIGINT) · `name` (VARCHAR, PIC) · `business_name` (VARCHAR, company name) · `email` (VARCHAR, Unique) · `phone` (VARCHAR, Null) · `company_address` (TEXT, Null) · `role` (ENUM: `admin`, `client`) · `password` (VARCHAR)

**7.2 `products`** — `id` (PK, BIGINT) · `name` (VARCHAR) · `description` (TEXT, Null) · `price` (DECIMAL(10,2)) · `pcs_per_unit` (INT) · `is_customizable` (TINYINT(1))

**7.3 `orders`** — `id` (PK, BIGINT) · `invoice_number` (VARCHAR, Unique, `INV/YYYYMMDD/[SEQ]`) · `user_id` (FK, CASCADE) · `order_date` (DATETIME) · `delivery_date` (DATE) · `delivery_method` (ENUM: `GoSend`, `Kurir Toko`, `Pickup`) · `total_pcs` (INT) · `total_amount` (DECIMAL(12,2)) · `promo_applied` (TINYINT(1)) · `payment_proof` (VARCHAR, Null) · `verified_by` (FK → users, Null) · `verified_at` (DATETIME, Null) · `rejection_reason` (TEXT, Null) · `status` (ENUM, per §5.3) · `notes` (TEXT, Null)

**7.4 `order_items`** — `id` (PK, BIGINT) · `order_id` (FK, CASCADE) · `product_id` (FK, RESTRICT) · `quantity` (INT) · `subtotal` (DECIMAL(12,2), 0.00 for promo lines)

**7.5 `production_capacities`** — `id` (PK, BIGINT) · `capacity_date` (DATE, Unique) · `max_pcs` (INT, default 300) · `booked_pcs` (INT, default 0) · `override_reason` (TEXT, Null)

**7.6 `crm_rfm_metrics`** — `id` (PK, BIGINT) · `user_id` (FK, CASCADE, Unique) · `recency_days` (INT) · `frequency_count` (INT) · `monetary_value` (DECIMAL(12,2)) · `rfm_score` (VARCHAR, e.g. "555") · `segment_label` (VARCHAR) · `tier_label` (VARCHAR: `Bronze`, `Silver`, `Gold`) · `is_at_risk` (TINYINT(1)) · `calculated_at` (DATETIME)

**7.7 `client_interactions`** — `id` (PK, BIGINT) · `user_id` (FK → users, CASCADE) · `admin_id` (FK → users, RESTRICT) · `interaction_type` (ENUM: `follow_up`, `komplain`, `penawaran`, `lainnya`) · `notes` (TEXT) · `interaction_date` (DATETIME)

---

## 8. Functional Requirements

**8.1 Client onboarding.** Registration captures PIC name, company name, email, phone, company address. The account is active on creation and may place an order at once; screening occurs at payment verification (§6, §8.4).

**8.2 Storefront checkout.**
- *BYOB engine:* live price preview in JavaScript as quantities change, grouping items into small boxes at 5 per box; recomputed authoritatively in PHP on submission (§2.2).
- *Promo injector:* at ≥ IDR 150,000 food subtotal, waives box fees, notifies the client of the free large box, writes the packaging line as IDR 0.00.
- *Capacity-aware date picker:* shows remaining capacity per date, disables full dates, suggests alternatives. Delivery dates are typically fixed by the client's event schedule, so alternatives are advisory rather than substitutive.
- *Transfer portal:* displays bank details, requires proof upload (validated per §2.1), creates the order as `Menunggu Verifikasi`, presents a printable invoice.

**8.3 Back-office order entry.** Admin records walk-in and telephone orders: selects client, delivery date, delivery method, items. Capacity validation applies, subject to §4 override.

**8.4 Payment verification.** Admin either verifies — advancing to `Diproses`, adding `total_pcs` to that date's `booked_pcs`, stamping `verified_by` and `verified_at` — or rejects, recording `rejection_reason` and setting status to `Ditolak`.

**8.5 Native invoicing.** Print-friendly HTML invoice with logo, invoice number, client and company details, delivery channel, itemised costs, payment status, notes. Available to clients on submission and to Admin via a Print Invoice action.

**8.6 Interaction log.** Admin may record a contact against a client account — follow-up call, complaint, quotation offered. Entries are admin-only and never visible to the client. The client detail view shows order history, current tier, At-Risk status, and interaction history on one screen, so that a flagged account (§9.2) can be actioned and the outcome recorded without leaving the system. This closes the retention loop: the RFM engine identifies the account, the admin makes contact, the log records what happened.

---

## 9. RFM Engine & Loyalty Tiers

Only `Selesai` orders are counted. **Recalculation is on demand:** Admin triggers *Hitung Ulang Segmentasi* from the analytics dashboard, which recomputes every client's metrics, writes `crm_rfm_metrics`, and stamps `calculated_at`. The dashboard displays the last calculation timestamp so staleness is visible. No scheduler is required, and the computation can be demonstrated live.

### 9.1 Dimension Scores

The band boundaries below are **not adopted from RFM literature**. They were derived from an interview with the owner of Dimsum Jakarta and reflect the observed ordering rhythm and spend distribution of the business's actual client base. Formalise and cite this interview in BAB III as part of data collection.

| Score | Recency (days since last order) | Frequency (lifetime orders) | Monetary (lifetime spend) |
|---|---|---|---|
| 5 | ≤ 15 | ≥ 8 | ≥ IDR 1,000,000 |
| 4 | ≤ 30 | ≥ 5 | ≥ IDR 500,000 |
| 3 | ≤ 45 | ≥ 3 | ≥ IDR 250,000 |
| 2 | ≤ 60 | ≥ 2 | ≥ IDR 100,000 |
| 1 | > 60 | 1 | < IDR 100,000 |

### 9.2 Segments & Tiers

| Segment | Criteria | Tier | Benefit |
|---|---|---|---|
| Champions | R ≥ 4 AND F ≥ 4 | **Gold** | Priority order confirmation and preferred delivery slot, applied by Admin at scheduling |
| Loyal Customers | F ≥ 3, not Champions | **Silver** | Standard handling |
| New / About to Sleep | All others | **Bronze** | Standard handling |

The Gold benefit is an operational service commitment, not a system-enforced capacity allocation. It matters most to this buyer type: a corporate client catering a meeting cannot move the event date, so confirmation of the requested delivery slot carries real value. The tier is surfaced to Admin on the order queue so scheduling can honour it; capacity is never reserved or partitioned by tier.

**At-Risk flag:** clients with R ≤ 2 AND F ≥ 3 are flagged `is_at_risk = 1` on the admin dashboard — a company that catered its recurring events and then stopped. The flag does not reduce tier; publicly demoting a client damages the relationship the CRM exists to preserve. It is a retention trigger, actioned and recorded through §8.6.

---

## 10. Validation

**Black box testing**, following the peer standard at FIK: each function tested by scenario against expected output, tabulated with pass/fail. Coverage: registration, login, BYOB pricing and promo trigger, capacity rejection, proof upload, verification and rejection, status transitions, invoice printing, interaction logging, RFM recalculation.

Optionally supplemented by a short structured interview with the owner after live use — cheap to run, and it doubles as fieldwork evidence for the lampiran.

---

## 11. Required Business Analysis Artefacts

Per Pedoman FIK 2024 §2.2.3.2 and the Junior BA topic specification. These carry the assessment weight and must not be displaced by implementation work.

**BAB III — Rancangan Produk:** proses bisnis berjalan · fishbone diagram · Business Model Canvas · metodologi pengembangan (Waterfall) · cost–benefit analysis *(blocked on owner interview)* · timeline project

**BAB IV — Implementasi:** wireframe per page · UI/UX Hi-Fi prototype · user matrix & role *(derivable from §6)* · daftar risiko · stakeholder list · personas · user stories · use case & scenario · sequence diagram · state modeling *(derivable from §5.3)* · RACI matrix · tempat & teknik implementasi · kendala yang ditemukan · laporan hasil implementasi

All outstanding except where noted.

---

## 12. Open Questions

**Owner interview:** COGS per product line *(blocks cost–benefit)* · company history, visi-misi, org structure for BAB II · formalise and document the interview that produced the §9.1 bands · signed surat keterangan and visit photos for the lampiran.

**Pembimbing:** sidang target date, for the §3.2 timeline.

**Resolved:** single admin role · screening at payment verification, not registration · capacity ceiling and §9.1 bands stand as specified · full implementation, not prototype · Waterfall · black box testing · title includes "UMKM" · §2.2.3.2 Junior BA sistematika.
