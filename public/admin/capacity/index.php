<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/config/config.php';

$db = db();

// Query the next 60 days starting from today. Uses a recursive CTE to ensure
// exactly 60 calendar days are produced even if dates past the seeded window
// have not had rows created yet (PRD §4, PLAN.md D1).
$stmt = $db->prepare(
    "WITH RECURSIVE days (n) AS (
        SELECT 0
        UNION ALL
        SELECT n + 1 FROM days WHERE n < 59
    ),
    date_range AS (
        SELECT DATE_ADD(CURDATE(), INTERVAL n DAY) AS d
        FROM days
    )
    SELECT 
        dr.d AS capacity_date,
        COALESCE(pc.max_pcs, :default_capacity) AS max_pcs,
        COALESCE(pc.booked_pcs, 0) AS booked_pcs,
        pc.override_reason,
        COALESCE((
            SELECT SUM(o.total_pcs) 
            FROM orders o 
            WHERE o.delivery_date = dr.d 
              AND o.status = 'Menunggu Verifikasi'
        ), 0) AS pending_pcs
    FROM date_range dr
    LEFT JOIN production_capacities pc ON pc.capacity_date = dr.d
    ORDER BY dr.d ASC"
);
$stmt->execute(['default_capacity' => DEFAULT_CAPACITY]);
$capacities = $stmt->fetchAll();

$title = 'Kapasitas Produksi';

ob_start();
require __DIR__ . '/../../../app/views/admin/capacity/index.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
