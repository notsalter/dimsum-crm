<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/config/config.php';

header('Content-Type: application/json; charset=utf-8');

$stmt = db()->prepare(
    "WITH RECURSIVE days (n) AS (
        SELECT 0 UNION ALL SELECT n + 1 FROM days WHERE n < 59
    )
    SELECT DATE_ADD(CURDATE(), INTERVAL days.n DAY) AS capacity_date,
           COALESCE(pc.max_pcs, :default_capacity) AS max_pcs,
           COALESCE(pc.booked_pcs, 0) AS booked_pcs
    FROM days
    LEFT JOIN production_capacities pc
      ON pc.capacity_date = DATE_ADD(CURDATE(), INTERVAL days.n DAY)
    ORDER BY capacity_date"
);
$stmt->execute(['default_capacity' => DEFAULT_CAPACITY]);

$daysIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$data = [];
$map = [];
foreach ($stmt->fetchAll() as $row) {
    $time = strtotime($row['capacity_date']);
    $remaining = (int) $row['max_pcs'] - (int) $row['booked_pcs'];
    $entry = [
        'date' => $row['capacity_date'],
        'formatted_date' => $daysIndo[(int) date('w', $time)] . ', ' . date('j', $time) . ' ' . $monthsIndo[(int) date('n', $time)] . ' ' . date('Y', $time),
        'max_pcs' => (int) $row['max_pcs'],
        'booked_pcs' => (int) $row['booked_pcs'],
        'remaining' => $remaining,
        'is_full' => $remaining <= 0,
    ];
    $data[] = $entry;
    $map[$entry['date']] = $entry;
}

echo json_encode(['success' => true, 'dates' => $data, 'by_date' => $map], JSON_UNESCAPED_UNICODE);
