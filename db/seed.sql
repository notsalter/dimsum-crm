-- Seed for a fresh database: run db/schema.sql first.
-- Re-running this file fails on the UNIQUE indexes rather than duplicating rows.

USE dimsum_crm;

-- Password is DimsumAdmin2026 — hashed with password_hash(PASSWORD_DEFAULT), so
-- password_verify() in app/lib/auth.php reads it directly. Local demo credential.
INSERT INTO users (name, business_name, email, phone, company_address, role, password) VALUES
    ('Administrator', 'Dimsum Jakarta', 'admin@dimsumjakarta.test', NULL, NULL, 'admin',
     '$2y$12$r6rVwLH196H0kvPyZgYS5.X3lGrzggCFaGWIcn.mR4uDrrbOf17Be');

-- PRD §3.2. Neither is a BYOB component, so both are is_customizable = 0.
INSERT INTO products (name, description, price, pcs_per_unit, is_customizable) VALUES
    ('Kotak Pax Isi Lengkap', '4 Steam + 1 Lumpia + 1 Box', 22000.00, 5, 0),
    ('Kotak Gede (Platter)', '40 Steam + 5 Lumpia', 185000.00, 45, 0);

-- BYOB components at PRD §3.1 unit prices. §3.2 lists only the two bundles above,
-- but §3.3 has clients composing custom volumes of steam and lumpia, which needs
-- orderable per-piece rows — the four steam varieties and the fried line that
-- §3.1 names, priced as it prices them.
INSERT INTO products (name, description, price, pcs_per_unit, is_customizable) VALUES
    ('Siomay',  'Steam, dijual per pcs', 4000.00, 1, 1),
    ('Hakau',   'Steam, dijual per pcs', 4000.00, 1, 1),
    ('Fenkau',  'Steam, dijual per pcs', 4000.00, 1, 1),
    ('Isitmey', 'Steam, dijual per pcs', 4000.00, 1, 1),
    ('Lumpia',  'Fried, dijual per pcs', 5000.00, 1, 1);

-- The packaging line PRD §3.3 has the promo record at IDR 0.00 needs a real
-- products row, because order_items.product_id is NOT NULL behind a RESTRICT
-- foreign key. pcs_per_unit is 0 so packaging never counts toward production
-- capacity, which is denominated in food pieces (PRD §4). The name is the lookup
-- key in config.php — renaming it here breaks order creation for promo carts.
INSERT INTO products (name, description, price, pcs_per_unit, is_customizable) VALUES
    ('Kotak Besar (Promo)', 'Upgrade kemasan gratis saat promo BYOB (PRD §3.3)', 0.00, 0, 0);

-- 60 days from whenever the seed is run, not fixed dates: the capacity-aware date
-- picker (PRD §8.2) only has something to show for delivery dates in the future.
INSERT INTO production_capacities (capacity_date, max_pcs, booked_pcs)
WITH RECURSIVE day_offset (n) AS (
    SELECT 0
    UNION ALL
    SELECT n + 1 FROM day_offset WHERE n < 59
)
SELECT DATE_ADD(CURDATE(), INTERVAL n DAY), 300, 0  -- PRD §4
FROM day_offset;
