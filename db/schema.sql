-- Schema per PRD §7. Frozen at S2 — read docs/PLAN.md §5 before changing
-- anything here: the ERD and every sequence diagram are drawn against this file,
-- and a column added later means amending PRD §7, regenerating this file
-- wholesale, and re-seeding.
--
-- PRD §7 states VARCHAR without lengths; the lengths below are chosen, not
-- specified. Everything §7 does not mark "Null" is NOT NULL.
--
-- Run db/000_create_database.sql first.

USE dimsum_crm;

-- created_at and updated_at carry defaults on every table so that no INSERT can
-- silently omit them and no service has to remember to touch updated_at. MySQL
-- fires ON UPDATE only when a column value actually changes.
CREATE TABLE users (
    id              BIGINT                  NOT NULL AUTO_INCREMENT,
    name            VARCHAR(100)            NOT NULL,
    business_name   VARCHAR(150)            NOT NULL,
    email           VARCHAR(255)            NOT NULL,
    phone           VARCHAR(30)                 NULL,
    company_address TEXT                        NULL,
    role            ENUM('admin', 'client') NOT NULL,
    password        VARCHAR(255)            NOT NULL,
    created_at      DATETIME                NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME                NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE products (
    id              BIGINT        NOT NULL AUTO_INCREMENT,
    name            VARCHAR(150)  NOT NULL,
    description     TEXT              NULL,
    price           DECIMAL(10,2) NOT NULL,
    pcs_per_unit    INT           NOT NULL,
    is_customizable TINYINT(1)    NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE orders (
    id               BIGINT        NOT NULL AUTO_INCREMENT,
    invoice_number   VARCHAR(30)   NOT NULL,
    user_id          BIGINT        NOT NULL,
    order_date       DATETIME      NOT NULL,
    delivery_date    DATE          NOT NULL,
    delivery_method  ENUM('GoSend', 'Kurir Toko', 'Pickup') NOT NULL,
    total_pcs        INT           NOT NULL,
    total_amount     DECIMAL(12,2) NOT NULL,
    promo_applied    TINYINT(1)    NOT NULL,
    payment_proof    VARCHAR(255)      NULL,
    verified_by      BIGINT            NULL,
    verified_at      DATETIME          NULL,
    rejection_reason TEXT              NULL,
    status           ENUM('Menunggu Verifikasi', 'Ditolak', 'Diproses', 'Selesai', 'Dibatalkan') NOT NULL,
    notes            TEXT              NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_invoice_number (invoice_number),
    -- Capacity reads orders by date and status: booked pcs for 'Diproses'
    -- (PRD §4) and pending pcs for 'Menunggu Verifikasi' (PLAN.md D1).
    KEY idx_orders_delivery_date_status (delivery_date, status),
    -- The admin queue filters on status alone (PRD §5.3).
    KEY idx_orders_status (status),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    -- PRD §7.3 states no action for verified_by. RESTRICT keeps the verification
    -- audit trail intact, matching client_interactions.admin_id.
    CONSTRAINT fk_orders_verified_by FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id         BIGINT        NOT NULL AUTO_INCREMENT,
    order_id   BIGINT        NOT NULL,
    product_id BIGINT        NOT NULL,
    quantity   INT           NOT NULL,
    -- 0.00 on the free large box line the promo writes (PRD §3.3).
    subtotal   DECIMAL(12,2) NOT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE production_capacities (
    id              BIGINT   NOT NULL AUTO_INCREMENT,
    capacity_date   DATE     NOT NULL,
    max_pcs         INT      NOT NULL DEFAULT 300,  -- PRD §4
    booked_pcs      INT      NOT NULL DEFAULT 0,
    override_reason TEXT         NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_production_capacities_date (capacity_date)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE crm_rfm_metrics (
    id              BIGINT        NOT NULL AUTO_INCREMENT,
    user_id         BIGINT        NOT NULL,
    recency_days    INT           NOT NULL,
    frequency_count INT           NOT NULL,
    monetary_value  DECIMAL(12,2) NOT NULL,
    rfm_score       VARCHAR(3)    NOT NULL,
    segment_label   VARCHAR(50)   NOT NULL,
    tier_label      VARCHAR(10)   NOT NULL,
    is_at_risk      TINYINT(1)    NOT NULL,
    calculated_at   DATETIME      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- One row per client, which is also what makes the recalculation an upsert
    -- rather than a delete-and-reinsert (PRD §9).
    UNIQUE KEY uq_crm_rfm_metrics_user (user_id),
    CONSTRAINT fk_crm_rfm_metrics_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE client_interactions (
    id               BIGINT   NOT NULL AUTO_INCREMENT,
    user_id          BIGINT   NOT NULL,
    admin_id         BIGINT   NOT NULL,
    interaction_type ENUM('follow_up', 'komplain', 'penawaran', 'lainnya') NOT NULL,
    notes            TEXT     NOT NULL,
    interaction_date DATETIME NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_client_interactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    -- RESTRICT per PRD §7.7: the log records who made contact, so an admin with
    -- history cannot be deleted out from under it.
    CONSTRAINT fk_client_interactions_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
