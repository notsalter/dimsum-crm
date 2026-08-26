<?php

// PRD §9.1 — band boundaries from the owner interview.
// Each dimension is scored 5→1 top-down; the first matching band wins.
// Boundaries are inclusive (≤ for recency, ≥ for frequency and monetary).
function rfm_score_dimensions(int $recencyDays, int $frequency, string $monetary): array
{
    $r = match (true) {
        $recencyDays <= 15 => 5,
        $recencyDays <= 30 => 4,
        $recencyDays <= 45 => 3,
        $recencyDays <= 60 => 2,
        default            => 1,
    };

    $f = match (true) {
        $frequency >= 8 => 5,
        $frequency >= 5 => 4,
        $frequency >= 3 => 3,
        $frequency >= 2 => 2,
        default         => 1,
    };

    $m = match (true) {
        bccomp($monetary, '1000000.00', 2) >= 0 => 5,
        bccomp($monetary, '500000.00', 2) >= 0  => 4,
        bccomp($monetary, '250000.00', 2) >= 0  => 3,
        bccomp($monetary, '100000.00', 2) >= 0  => 2,
        default                                  => 1,
    };

    // PRD §9.2
    if ($r >= 4 && $f >= 4) {
        $segment = 'Champions';
        $tier    = 'Gold';
    } elseif ($f >= 3) {
        $segment = 'Loyal Customers';
        $tier    = 'Silver';
    } else {
        $segment = 'New / About to Sleep';
        $tier    = 'Bronze';
    }

    // PRD §9 at-risk flag: high past frequency but gone quiet
    $isAtRisk = ($r <= 2 && $f >= 3) ? 1 : 0;

    return [
        'r'             => $r,
        'f'             => $f,
        'm'             => $m,
        'rfm_score'     => "{$r}{$f}{$m}",
        'segment_label' => $segment,
        'tier_label'    => $tier,
        'is_at_risk'    => $isAtRisk,
    ];
}

// PRD §9 — on-demand recalculation triggered from the analytics dashboard.
// Aggregates only 'Selesai' orders per client, scores each, upserts
// crm_rfm_metrics, and stamps calculated_at.  Clients with no completed
// orders get R=1 F=1 M=1 (the floor of every dimension).
function rfm_recalculate(PDO $db): int
{
    $now = date('Y-m-d H:i:s');

    // One query: R/F/M raw values for every client who has at least one
    // completed order.  DATEDIFF returns days since the most recent one.
    $stmt = $db->prepare("
        SELECT u.id                                      AS user_id,
               DATEDIFF(:now_r, MAX(o.order_date))       AS recency_days,
               COUNT(o.id)                               AS frequency_count,
               COALESCE(SUM(o.total_amount), 0)          AS monetary_value
          FROM users u
          LEFT JOIN orders o ON o.user_id = u.id
                            AND o.status  = 'Selesai'
         WHERE u.role = 'client'
         GROUP BY u.id
    ");
    $stmt->execute([':now_r' => $now]);
    $rows = $stmt->fetchAll();

    $upsert = $db->prepare("
        INSERT INTO crm_rfm_metrics
               (user_id, recency_days, frequency_count, monetary_value,
                rfm_score, segment_label, tier_label, is_at_risk, calculated_at)
        VALUES (:user_id, :recency_days, :frequency_count, :monetary_value,
                :rfm_score, :segment_label, :tier_label, :is_at_risk, :calculated_at)
        ON DUPLICATE KEY UPDATE
               recency_days    = VALUES(recency_days),
               frequency_count = VALUES(frequency_count),
               monetary_value  = VALUES(monetary_value),
               rfm_score       = VALUES(rfm_score),
               segment_label   = VALUES(segment_label),
               tier_label      = VALUES(tier_label),
               is_at_risk      = VALUES(is_at_risk),
               calculated_at   = VALUES(calculated_at)
    ");

    $count = 0;

    foreach ($rows as $row) {
        $recencyDays = $row['frequency_count'] === 0
            ? 9999
            : (int) $row['recency_days'];
        $frequency   = (int) $row['frequency_count'];
        // DECIMAL comes back as string from PDO — keep it that way for bccomp
        $monetary    = $row['frequency_count'] === 0
            ? '0.00'
            : (string) $row['monetary_value'];

        $scores = rfm_score_dimensions($recencyDays, $frequency, $monetary);

        $upsert->execute([
            ':user_id'         => $row['user_id'],
            ':recency_days'    => $recencyDays,
            ':frequency_count' => $frequency,
            ':monetary_value'  => $monetary,
            ':rfm_score'       => $scores['rfm_score'],
            ':segment_label'   => $scores['segment_label'],
            ':tier_label'      => $scores['tier_label'],
            ':is_at_risk'      => $scores['is_at_risk'],
            ':calculated_at'   => $now,
        ]);

        $count++;
    }

    return $count;
}
