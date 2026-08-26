<?php

// Copy to config.php and fill in the credentials for your own MySQL instance.
// config.php is gitignored; this file is the tracked template.

ini_set('display_errors', '1');
error_reporting(E_ALL);

// Invoice numbers (INV/YYYYMMDD — PLAN.md D2) and RFM recency (PRD §9.1) are
// both derived from the server's idea of today.
date_default_timezone_set('Asia/Jakarta');

const DB_HOST    = 'localhost';
const DB_PORT    = 3306;
const DB_NAME    = 'dimsum_crm';
const DB_USER    = 'dimsum_app';
const DB_PASS    = 'change-me';
const DB_CHARSET = 'utf8mb4';

const BOX_FEE          = 1000;   // PRD §3.1
const PROMO_THRESHOLD  = 150000; // PRD §3.3
const DEFAULT_CAPACITY = 300;    // PRD §4

// PRD §3.3 records the waived packaging as an IDR 0.00 order line, and
// order_items.product_id is NOT NULL, so that line needs a real products row.
// This is how app/services/orders.php finds it — it must match db/seed.sql.
const LARGE_BOX_PRODUCT_NAME = 'Kotak Besar (Promo)';
