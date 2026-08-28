-- Demo Seed for Dimsum Jakarta CRM (PRD §9, §8.6, §4, §5.3)
-- Seeds realistic 6-month operational history, RFM segments, capacity ceilings, and demo workflows.
-- Run on a fresh or existing database to populate full demo dataset.

USE dimsum_crm;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE client_interactions;
TRUNCATE TABLE crm_rfm_metrics;
TRUNCATE TABLE order_items;
TRUNCATE TABLE orders;
TRUNCATE TABLE production_capacities;
TRUNCATE TABLE products;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. USERS: Administrator & 5 Corporate Clients
-- Password for admin: DimsumAdmin2026
-- Password for all clients: password123
-- =====================================================================

INSERT INTO users (id, name, business_name, email, phone, company_address, role, password, created_at) VALUES
(1, 'Administrator', 'Dimsum Jakarta', 'admin@dimsumjakarta.test', '081100001111', 'Dapur Utama Dimsum Jakarta, Jakarta Pusat', 'admin', '$2y$12$r6rVwLH196H0kvPyZgYS5.X3lGrzggCFaGWIcn.mR4uDrrbOf17Be', DATE_SUB(CURDATE(), INTERVAL 180 DAY)),
(2, 'Hendra Wijaya', 'PT Bank Megah Tbk', 'hendra@bankmegah.test', '081211112222', 'Menara Bank Megah Lt. 15, Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan', 'client', '$2y$12$8sQG2LKlBTM1kl0NZCPVjeGF9OtqcWb1lbc4ogULpHLGen2eMjv9W', DATE_SUB(CURDATE(), INTERVAL 170 DAY)),
(3, 'Dian Permata', 'PT Nusantara Solusi Digital', 'dian@nusantaradigital.test', '081233334444', 'Gedung Cyber 2 Lt. 8, Jl. HR Rasuna Said, Jakarta Selatan', 'client', '$2y$12$8sQG2LKlBTM1kl0NZCPVjeGF9OtqcWb1lbc4ogULpHLGen2eMjv9W', DATE_SUB(CURDATE(), INTERVAL 150 DAY)),
(4, 'Rian Pratama', 'CV Kreasi Mandiri', 'rian@kreasimandiri.test', '081255556666', 'Ruko Grand Orchard Blok C-12, Kelapa Gading, Jakarta Utara', 'client', '$2y$12$8sQG2LKlBTM1kl0NZCPVjeGF9OtqcWb1lbc4ogULpHLGen2eMjv9W', DATE_SUB(CURDATE(), INTERVAL 160 DAY)),
(5, 'Sarah Amanda', 'PT Inovasi Media Kreatif', 'sarah@mediakreatif.test', '081277778888', 'Green Office Park 9, BSD City, Tangerang Selatan', 'client', '$2y$12$8sQG2LKlBTM1kl0NZCPVjeGF9OtqcWb1lbc4ogULpHLGen2eMjv9W', DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(6, 'Anton Kurniawan', 'PT Berkah Jaya Abadi', 'anton@berkahjaya.test', '081299990000', 'Kawasan Industri Pulogadung Blok A-5, Jakarta Timur', 'client', '$2y$12$8sQG2LKlBTM1kl0NZCPVjeGF9OtqcWb1lbc4ogULpHLGen2eMjv9W', DATE_SUB(CURDATE(), INTERVAL 10 DAY));

-- =====================================================================
-- 2. PRODUCTS CATALOG (PRD §3.1, §3.2, §3.3)
-- =====================================================================

INSERT INTO products (id, name, description, price, pcs_per_unit, is_customizable) VALUES
(1, 'Kotak Pax Isi Lengkap', '4 Steam + 1 Lumpia + 1 Box', 22000.00, 5, 0),
(2, 'Kotak Gede (Platter)', '40 Steam + 5 Lumpia', 185000.00, 45, 0),
(3, 'Siomay', 'Steam, dijual per pcs', 4000.00, 1, 1),
(4, 'Hakau', 'Steam, dijual per pcs', 4000.00, 1, 1),
(5, 'Fenkau', 'Steam, dijual per pcs', 4000.00, 1, 1),
(6, 'Isitmey', 'Steam, dijual per pcs', 4000.00, 1, 1),
(7, 'Lumpia', 'Fried, dijual per pcs', 5000.00, 1, 1),
(8, 'Kotak Besar (Promo)', 'Upgrade kemasan gratis saat promo BYOB (PRD §3.3)', 0.00, 0, 0);

-- =====================================================================
-- 3. PRODUCTION CAPACITIES (60 Days rolling from CURDATE)
-- Day +1: booked 285 pcs (near ceiling 300, demo capacity block on >= 20 pcs)
-- Day +2: booked 300 pcs (100% full, disabled on date picker)
-- =====================================================================

INSERT INTO production_capacities (capacity_date, max_pcs, booked_pcs)
WITH RECURSIVE day_offset (n) AS (
    SELECT 0
    UNION ALL
    SELECT n + 1 FROM day_offset WHERE n < 59
)
SELECT 
    DATE_ADD(CURDATE(), INTERVAL n DAY),
    300,
    CASE 
        WHEN n = 1 THEN 285
        WHEN n = 2 THEN 300
        ELSE 0
    END
FROM day_offset;

-- =====================================================================
-- 4. HISTORICAL ORDERS & ITEMS (6-Month Operating Log)
-- =====================================================================

-- Client 2 (Hendra Wijaya - PT Bank Megah Tbk) -> Champion (Gold Tier: 555)
-- 8 Completed Orders across 6 months, spend Rp1.920.000, Recency 5 days
INSERT INTO orders (id, invoice_number, user_id, order_date, delivery_date, delivery_method, total_pcs, total_amount, promo_applied, verified_by, verified_at, status, notes) VALUES
(1, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 160 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 160 DAY), DATE_SUB(CURDATE(), INTERVAL 160 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 160 DAY), 'Selesai', 'Catering meeting divisi IT'),
(2, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 138 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 138 DAY), DATE_SUB(CURDATE(), INTERVAL 138 DAY), 'Kurir Toko', 40, 176000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 138 DAY), 'Selesai', 'Snack box training karyawan'),
(3, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 115 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 115 DAY), DATE_SUB(CURDATE(), INTERVAL 115 DAY), 'Kurir Toko', 90, 370000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 115 DAY), 'Selesai', '2x Platter rapat direksi'),
(4, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 92 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 92 DAY), DATE_SUB(CURDATE(), INTERVAL 92 DAY), 'Kurir Toko', 55, 229000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 92 DAY), 'Selesai', 'Platter + Kotak Pax'),
(5, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 68 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 68 DAY), DATE_SUB(CURDATE(), INTERVAL 68 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 68 DAY), 'Selesai', 'Platter gathering cabang'),
(6, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 45 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'Kurir Toko', 50, 220000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 45 DAY), 'Selesai', '10 Kotak Pax'),
(7, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 22 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 22 DAY), DATE_SUB(CURDATE(), INTERVAL 22 DAY), 'Kurir Toko', 90, 370000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 22 DAY), 'Selesai', '2x Platter workshop Q3'),
(8, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '%Y%m%d'), '/001'), 2, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 5 DAY), 'Selesai', 'Platter meeting mingguan');

INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES
(1, 2, 1, 185000.00),
(2, 1, 8, 176000.00),
(3, 2, 2, 370000.00),
(4, 2, 1, 185000.00), (4, 1, 2, 44000.00),
(5, 2, 1, 185000.00),
(6, 1, 10, 220000.00),
(7, 2, 2, 370000.00),
(8, 2, 1, 185000.00);

-- Client 3 (Dian Permata - PT Nusantara Solusi Digital) -> Loyal Customers (Silver Tier: 334)
-- 4 Completed Orders, spend Rp699.000, Recency 35 days
INSERT INTO orders (id, invoice_number, user_id, order_date, delivery_date, delivery_method, total_pcs, total_amount, promo_applied, verified_by, verified_at, status, notes) VALUES
(9, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 140 DAY), '%Y%m%d'), '/001'), 3, DATE_SUB(NOW(), INTERVAL 140 DAY), DATE_SUB(CURDATE(), INTERVAL 140 DAY), 'GoSend', 35, 154000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 140 DAY), 'Selesai', 'Meeting internal divisi dev'),
(10, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 104 DAY), '%Y%m%d'), '/001'), 3, DATE_SUB(NOW(), INTERVAL 104 DAY), DATE_SUB(CURDATE(), INTERVAL 104 DAY), 'GoSend', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 104 DAY), 'Selesai', 'Platter demo day'),
(11, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 70 DAY), '%Y%m%d'), '/001'), 3, DATE_SUB(NOW(), INTERVAL 70 DAY), DATE_SUB(CURDATE(), INTERVAL 70 DAY), 'Kurir Toko', 40, 175000.00, 1, 1, DATE_SUB(NOW(), INTERVAL 70 DAY), 'Selesai', 'Custom BYOB promo 35 steam + 1 lumpia'),
(12, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 35 DAY), '%Y%m%d'), '/001'), 3, DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(CURDATE(), INTERVAL 35 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 35 DAY), 'Selesai', 'Platter onboarding batch 5');

INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES
(9, 1, 7, 154000.00),
(10, 2, 1, 185000.00),
(11, 3, 35, 140000.00), (11, 7, 7, 35000.00), (11, 8, 1, 0.00),
(12, 2, 1, 185000.00);

-- Client 4 (Rian Pratama - CV Kreasi Mandiri) -> At-Risk Account (Silver Tier, is_at_risk = 1)
-- 5 Completed Orders, spend Rp925.000, Recency 75 days (Low Recency R=1, High Frequency F=4)
INSERT INTO orders (id, invoice_number, user_id, order_date, delivery_date, delivery_method, total_pcs, total_amount, promo_applied, verified_by, verified_at, status, notes) VALUES
(13, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 155 DAY), '%Y%m%d'), '/001'), 4, DATE_SUB(NOW(), INTERVAL 155 DAY), DATE_SUB(CURDATE(), INTERVAL 155 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 155 DAY), 'Selesai', 'Pesanan rutin bulanan'),
(14, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 134 DAY), '%Y%m%d'), '/001'), 4, DATE_SUB(NOW(), INTERVAL 134 DAY), DATE_SUB(CURDATE(), INTERVAL 134 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 134 DAY), 'Selesai', 'Pesanan rutin bulanan'),
(15, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 118 DAY), '%Y%m%d'), '/001'), 4, DATE_SUB(NOW(), INTERVAL 118 DAY), DATE_SUB(CURDATE(), INTERVAL 118 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 118 DAY), 'Selesai', 'Pesanan rutin bulanan'),
(16, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 96 DAY), '%Y%m%d'), '/001'), 4, DATE_SUB(NOW(), INTERVAL 96 DAY), DATE_SUB(CURDATE(), INTERVAL 96 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 96 DAY), 'Selesai', 'Pesanan rutin bulanan'),
(17, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 75 DAY), '%Y%m%d'), '/001'), 4, DATE_SUB(NOW(), INTERVAL 75 DAY), DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'Kurir Toko', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 75 DAY), 'Selesai', 'Pesanan terakhir sebelum berhenti');

INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES
(13, 2, 1, 185000.00),
(14, 2, 1, 185000.00),
(15, 2, 1, 185000.00),
(16, 2, 1, 185000.00),
(17, 2, 1, 185000.00);

-- Client 5 (Sarah Amanda - PT Inovasi Media Kreatif) -> Bronze Tier (512)
-- 1 Completed Order, spend Rp185.000, Recency 12 days
INSERT INTO orders (id, invoice_number, user_id, order_date, delivery_date, delivery_method, total_pcs, total_amount, promo_applied, verified_by, verified_at, status, notes) VALUES
(18, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), '%Y%m%d'), '/001'), 5, DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Pickup', 45, 185000.00, 0, 1, DATE_SUB(NOW(), INTERVAL 12 DAY), 'Selesai', 'Platter syukuran kantor baru');

INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES
(18, 2, 1, 185000.00);

-- Client 6 (Anton Kurniawan - PT Berkah Jaya Abadi) -> Live Workflow Demo Orders
-- Order 19: Live Verification Demo (Menunggu Verifikasi with payment proof)
-- Order 20: Live Re-upload Demo (Ditolak with rejection reason)
INSERT INTO orders (id, invoice_number, user_id, order_date, delivery_date, delivery_method, total_pcs, total_amount, promo_applied, payment_proof, status, rejection_reason, notes) VALUES
(19, CONCAT('INV/', DATE_FORMAT(CURDATE(), '%Y%m%d'), '/001'), 6, NOW(), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Kurir Toko', 45, 185000.00, 0, 'demo_payment_proof.png', 'Menunggu Verifikasi', NULL, 'Pesanan live demo verifikasi admin'),
(20, CONCAT('INV/', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '%Y%m%d'), '/001'), 6, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Kurir Toko', 25, 110000.00, 0, 'demo_payment_proof.png', 'Ditolak', 'Bukti transfer buram dan nominal transfer tidak terbaca. Mohon unggah ulang bukti transfer yang jelas.', 'Pesanan live demo re-upload klien');

INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES
(19, 2, 1, 185000.00),
(20, 1, 5, 110000.00);

-- =====================================================================
-- 5. CLIENT INTERACTIONS LOG (PRD §8.6)
-- =====================================================================

INSERT INTO client_interactions (id, user_id, admin_id, interaction_type, notes, interaction_date) VALUES
(1, 4, 1, 'follow_up', 'Menghubungi PIC Rian Pratama melalui WhatsApp untuk follow-up status kebutuhan katering kantor bulan ini.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 2, 1, 'penawaran', 'Mengirimkan proposal penawaran paket katering korporat dan diskon early bird HUT Bank Megah.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 3, 1, 'komplain', 'Menerima masukan terkait saus sambal yang kurang pada pengiriman sebelumnya, telah dikirimkan kompensasi.', DATE_SUB(NOW(), INTERVAL 34 DAY));

