<?php

require_once __DIR__ . '/../lib/db.php';

function orders_count(PDO $db, array $filters = []): int
{
    $where = [];
    $params = [];

    if (!empty($filters['status'])) {
        $where[] = 'orders.status = :status';
        $params['status'] = $filters['status'];
    }

    if (!empty($filters['delivery_date'])) {
        $where[] = 'orders.delivery_date = :delivery_date';
        $params['delivery_date'] = $filters['delivery_date'];
    }

    if (!empty($filters['user_id'])) {
        $where[] = 'orders.user_id = :user_id';
        $params['user_id'] = (int) $filters['user_id'];
    }

    $sql = 'SELECT COUNT(*) FROM orders';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function orders_page(PDO $db, array $filters, int $limit, int $offset, string $sortBy = 'id', string $sortDir = 'desc'): array
{
    $where = [];
    $params = [];

    if (!empty($filters['status'])) {
        $where[] = 'o.status = :status';
        $params['status'] = $filters['status'];
    }

    if (!empty($filters['delivery_date'])) {
        $where[] = 'o.delivery_date = :delivery_date';
        $params['delivery_date'] = $filters['delivery_date'];
    }

    if (!empty($filters['user_id'])) {
        $where[] = 'o.user_id = :user_id';
        $params['user_id'] = (int) $filters['user_id'];
    }

    $whereClause = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

    $sortMap = [
        'id'            => 'o.id',
        'invoice'       => 'o.invoice_number',
        'order_date'    => 'o.order_date',
        'delivery_date' => 'o.delivery_date',
        'total_pcs'     => 'o.total_pcs',
        'total_amount'  => 'o.total_amount',
        'status'        => 'o.status',
        'client_name'   => 'u.name',
        'business_name' => 'u.business_name',
    ];

    $orderCol = $sortMap[$sortBy] ?? 'o.id';
    $orderDir = strtolower($sortDir) === 'asc' ? 'ASC' : 'DESC';

    $sql = "SELECT o.id, o.invoice_number, o.user_id, o.order_date, o.delivery_date,
                   o.delivery_method, o.total_pcs, o.total_amount, o.promo_applied,
                   o.payment_proof, o.verified_by, o.verified_at, o.rejection_reason,
                   o.status, o.notes, o.created_at, o.updated_at,
                   u.name AS client_name, u.business_name, u.email AS client_email, u.phone AS client_phone,
                   COALESCE(rfm.tier_label, 'Bronze') AS tier_label,
                   COALESCE(rfm.is_at_risk, 0) AS is_at_risk
            FROM orders o
            JOIN users u ON u.id = o.user_id
            LEFT JOIN crm_rfm_metrics rfm ON rfm.user_id = o.user_id
            {$whereClause}
            ORDER BY {$orderCol} {$orderDir}, o.id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $db->prepare($sql);

    foreach ($params as $key => $val) {
        $stmt->bindValue(':' . $key, $val);
    }

    // Explicit int binding to prevent MySQL syntax errors on LIMIT with emulated prepares OFF
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function order_find_with_details(PDO $db, int $orderId, ?int $userId = null): ?array
{
    $where = ['o.id = :id'];
    $params = ['id' => $orderId];

    if ($userId !== null) {
        $where[] = 'o.user_id = :user_id';
        $params['user_id'] = $userId;
    }

    $whereClause = implode(' AND ', $where);

    $sql = "SELECT o.id, o.invoice_number, o.user_id, o.order_date, o.delivery_date,
                   o.delivery_method, o.total_pcs, o.total_amount, o.promo_applied,
                   o.payment_proof, o.verified_by, o.verified_at, o.rejection_reason,
                   o.status, o.notes, o.created_at, o.updated_at,
                   u.name AS client_name, u.business_name, u.email AS client_email,
                   u.phone AS client_phone, u.company_address,
                   v.name AS verifier_name,
                   COALESCE(rfm.tier_label, 'Bronze') AS tier_label,
                   COALESCE(rfm.is_at_risk, 0) AS is_at_risk
            FROM orders o
            JOIN users u ON u.id = o.user_id
            LEFT JOIN users v ON v.id = o.verified_by
            LEFT JOIN crm_rfm_metrics rfm ON rfm.user_id = o.user_id
            WHERE {$whereClause}
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $order = $stmt->fetch();

    if ($order === false) {
        return null;
    }

    $itemStmt = $db->prepare(
        "SELECT oi.id, oi.order_id, oi.product_id, oi.quantity, oi.subtotal,
                p.name AS product_name, p.description AS product_description,
                p.price AS unit_price, p.pcs_per_unit, p.is_customizable
         FROM order_items oi
         JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = :order_id
         ORDER BY oi.id ASC"
    );
    $itemStmt->execute(['order_id' => $orderId]);
    $items = $itemStmt->fetchAll();

    $order['items'] = $items;

    return $order;
}

