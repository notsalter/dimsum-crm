<?php

require_once __DIR__ . '/../lib/db.php';

function analytics_last_calculated_at(PDO $db): ?string
{
    $stmt = $db->query('SELECT MAX(calculated_at) FROM crm_rfm_metrics');
    $val = $stmt->fetchColumn();
    return $val ?: null;
}

function analytics_tier_counts(PDO $db): array
{
    $stmt = $db->query('
        SELECT tier_label, COUNT(*) AS count
        FROM crm_rfm_metrics
        GROUP BY tier_label
    ');
    $raw = $stmt->fetchAll();

    $counts = [
        'Gold'   => 0,
        'Silver' => 0,
        'Bronze' => 0,
    ];

    foreach ($raw as $row) {
        if (isset($counts[$row['tier_label']])) {
            $counts[$row['tier_label']] = (int) $row['count'];
        }
    }

    return $counts;
}

function analytics_segment_distribution(PDO $db): array
{
    $stmt = $db->query('
        SELECT segment_label, tier_label, COUNT(*) AS count
        FROM crm_rfm_metrics
        GROUP BY segment_label, tier_label
        ORDER BY count DESC
    ');
    $rows = $stmt->fetchAll();

    $defaultSegments = [
        'Champions' => [
            'segment_label' => 'Champions',
            'tier_label'    => 'Gold',
            'count'         => 0,
            'description'   => 'R ≥ 4 & F ≥ 4 · Prioritas konfirmasi & slot pengiriman',
        ],
        'Loyal Customers' => [
            'segment_label' => 'Loyal Customers',
            'tier_label'    => 'Silver',
            'count'         => 0,
            'description'   => 'F ≥ 3, bukan Champions · Penanganan standar',
        ],
        'New / About to Sleep' => [
            'segment_label' => 'New / About to Sleep',
            'tier_label'    => 'Bronze',
            'count'         => 0,
            'description'   => 'Semua klien lainnya · Penanganan standar',
        ],
    ];

    foreach ($rows as $row) {
        if (isset($defaultSegments[$row['segment_label']])) {
            $defaultSegments[$row['segment_label']]['count'] = (int) $row['count'];
        }
    }

    return array_values($defaultSegments);
}

function analytics_at_risk_clients(PDO $db): array
{
    // PRD §9.2 — At-Risk: R <= 2 and F >= 3
    $stmt = $db->query("
        SELECT u.id, u.name, u.business_name, u.email, u.phone,
               m.recency_days, m.frequency_count, m.monetary_value,
               m.rfm_score, m.segment_label, m.tier_label, m.calculated_at,
               (SELECT MAX(ci.interaction_date) FROM client_interactions ci WHERE ci.user_id = u.id) AS last_interaction_date
        FROM crm_rfm_metrics m
        JOIN users u ON u.id = m.user_id
        WHERE m.is_at_risk = 1 AND u.role = 'client'
        ORDER BY m.recency_days DESC, m.frequency_count DESC
    ");
    return $stmt->fetchAll();
}

function client_360_find(PDO $db, int $clientId): ?array
{
    // PRD §8.6 — Unified 360 view for client
    $stmt = $db->prepare("
        SELECT u.id, u.name, u.business_name, u.email, u.phone, u.company_address, u.created_at AS registered_at,
               (u.password LIKE '!UNCLAIMED:%') AS is_unclaimed,
               m.recency_days, m.frequency_count, m.monetary_value,
               m.rfm_score, m.segment_label, m.tier_label, m.is_at_risk, m.calculated_at
        FROM users u
        LEFT JOIN crm_rfm_metrics m ON m.user_id = u.id
        WHERE u.id = :id AND u.role = 'client'
        LIMIT 1
    ");
    $stmt->execute(['id' => $clientId]);
    $client = $stmt->fetch();

    if ($client === false) {
        return null;
    }

    if ($client['tier_label'] === null) {
        $client['tier_label']      = 'Bronze';
        $client['segment_label']   = 'New / About to Sleep';
        $client['rfm_score']       = '111';
        $client['is_at_risk']      = 0;
        $client['recency_days']    = null;
        $client['frequency_count'] = 0;
        $client['monetary_value']  = '0.00';
    }

    $orderStmt = $db->prepare('
        SELECT o.id, o.invoice_number, o.order_date, o.delivery_date, o.delivery_method,
               o.total_pcs, o.total_amount, o.promo_applied, o.status, o.created_at
        FROM orders o
        WHERE o.user_id = :user_id
        ORDER BY o.order_date DESC, o.id DESC
    ');
    $orderStmt->execute(['user_id' => $clientId]);
    $client['orders'] = $orderStmt->fetchAll();

    $interactionStmt = $db->prepare('
        SELECT ci.id, ci.interaction_type, ci.notes, ci.interaction_date,
               a.name AS admin_name
        FROM client_interactions ci
        JOIN users a ON a.id = ci.admin_id
        WHERE ci.user_id = :user_id
        ORDER BY ci.interaction_date DESC, ci.id DESC
    ');
    $interactionStmt->execute(['user_id' => $clientId]);
    $client['interactions'] = $interactionStmt->fetchAll();

    return $client;
}

function clients_list(PDO $db, array $filters = []): array
{
    $where = ["u.role = 'client'"];
    $params = [];

    if (!empty($filters['search'])) {
        $where[] = '(u.name LIKE :search OR u.business_name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    if (!empty($filters['tier'])) {
        $where[] = "COALESCE(m.tier_label, 'Bronze') = :tier";
        $params['tier'] = $filters['tier'];
    }

    if (isset($filters['is_at_risk']) && $filters['is_at_risk'] !== '') {
        $where[] = 'COALESCE(m.is_at_risk, 0) = :is_at_risk';
        $params['is_at_risk'] = (int) $filters['is_at_risk'];
    }

    $whereClause = implode(' AND ', $where);

    $sql = "
        SELECT u.id, u.name, u.business_name, u.email, u.phone, u.company_address, u.created_at,
               (u.password LIKE '!UNCLAIMED:%') AS is_unclaimed,
               COALESCE(m.tier_label, 'Bronze') AS tier_label,
               COALESCE(m.segment_label, 'New / About to Sleep') AS segment_label,
               COALESCE(m.is_at_risk, 0) AS is_at_risk,
               m.rfm_score, m.recency_days, m.frequency_count, m.monetary_value,
               (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS total_orders,
               (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.user_id = u.id AND o.status != 'Dibatalkan') AS total_spent
        FROM users u
        LEFT JOIN crm_rfm_metrics m ON m.user_id = u.id
        WHERE {$whereClause}
        ORDER BY u.business_name ASC, u.id ASC
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

