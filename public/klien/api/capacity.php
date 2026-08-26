<?php require_once __DIR__ . '/../../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/config/config.php';
require_once __DIR__ . '/../../../app/services/capacity.php';

header('Content-Type: application/json; charset=utf-8');

$db = db();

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
        COALESCE(pc.booked_pcs, 0) AS booked_pcs
    FROM date_range dr
    LEFT JOIN production_capacities pc ON pc.capacity_date = dr.d
    ORDER BY dr.d ASC"
);
$stmt->execute(['default_capacity' => DEFAULT_CAPACITY]);
$rows = $stmt->fetchAll();

$daysIndo   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$data = [];
$map  = [];

foreach ($rows as $row) {
    $rawDate   = $row['capacity_date'];
    $maxPcs    = (int) $row['max_pcs'];
    $bookedPcs = (int) $row['booked_pcs'];
    $remaining = $maxPcs - $bookedPcs;

    $time          = strtotime($rawDate);
    $dayName       = $daysIndo[(int) date('w', $time)];
    $dayNum        = date('j', $time);
    $monthName     = $monthsIndo[(int) date('n', $time)];
    $year          = date('Y', $time);
    $formattedDate = $dayName . ', ' . $dayNum . ' ' . $monthName . ' ' . $year;

    $entry = [
        'date'           => $rawDate,
        'formatted_date' => $formattedDate,
        'max_pcs'        => $maxPcs,
        'booked_pcs'     => $bookedPcs,
        'remaining'      => $remaining,
        'is_full'        => $remaining <= 0,
    ];

    $data[]         = $entry;
    $map[$rawDate]  = $entry;
}

echo json_encode([
    'success' => true,
    'dates'   => $data,
    'by_date' => $map,
], JSON_UNESCAPED_UNICODE);
