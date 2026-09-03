-- Migration: Add image column to products table
USE dimsum_crm;

ALTER TABLE products
    ADD COLUMN image VARCHAR(255) NULL AFTER is_customizable;

-- Assign initial imagery to the primary bundles
UPDATE products SET image = 'paket-kotak-pax.jpg' WHERE name = 'Kotak Pax Isi Lengkap';
UPDATE products SET image = 'paket-kotak-gede.jpg' WHERE name = 'Kotak Gede (Platter)';

-- Assign individual dim sum item photography
UPDATE products SET image = 'item-siomay.jpg' WHERE name = 'Siomay';
UPDATE products SET image = 'item-hakau.jpg' WHERE name = 'Hakau';
UPDATE products SET image = 'item-fenkau.jpg' WHERE name = 'Fenkau';
UPDATE products SET image = 'item-isitmey.jpg' WHERE name = 'Isitmey';
UPDATE products SET image = 'item-lumpia.jpg' WHERE name = 'Lumpia';
