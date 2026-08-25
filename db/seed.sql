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
