<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/config/config.php';
require_once __DIR__ . '/../../../app/services/capacity.php';

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $date   = post_string('date');
    $maxPcs = post_string('max_pcs');
    $reason = post_string('reason');

    $errors = [];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = 'Format tanggal tidak valid.';
    }

    if (!v_int($maxPcs, 0, 2147483647)) {
        $errors[] = 'Plafon baru harus berupa bilangan bulat non-negatif.';
    }

    // PRD §4: override reason is strictly mandatory
    if (!v_required($reason)) {
        $errors[] = 'Alasan override wajib diisi.';
    }

    if ($errors === []) {
        try {
            capacity_override($db, $date, (int) $maxPcs, $reason);
            flash('Kapasitas tanggal ' . $date . ' berhasil diatur menjadi ' . $maxPcs . ' pcs.');
            redirect('/admin/capacity/');
        } catch (Throwable $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    flash_old($_POST);

    foreach ($errors as $error) {
        flash($error, 'error');
    }

    redirect('/admin/capacity/override.php?date=' . urlencode($date));
}

$date = $_GET['date'] ?? '';

if (!is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
    flash('Tanggal tidak valid.', 'error');
    redirect('/admin/capacity/');
}

$stmt = $db->prepare(
    'SELECT max_pcs, booked_pcs, override_reason
     FROM production_capacities
     WHERE capacity_date = ?
     LIMIT 1'
);
$stmt->execute([$date]);
$row = $stmt->fetch();

$pendingStmt = $db->prepare(
    "SELECT COALESCE(SUM(total_pcs), 0)
     FROM orders
     WHERE delivery_date = ? AND status = 'Menunggu Verifikasi'"
);
$pendingStmt->execute([$date]);
$pendingPcs = (int) $pendingStmt->fetchColumn();

$capacity = [
    'max_pcs'         => $row !== false ? (int) $row['max_pcs'] : DEFAULT_CAPACITY,
    'booked_pcs'      => $row !== false ? (int) $row['booked_pcs'] : 0,
    'override_reason' => $row !== false ? (string) ($row['override_reason'] ?? '') : '',
    'pending_pcs'     => $pendingPcs,
];

$heading = 'Override Kapasitas Produksi';
$action  = '/admin/capacity/override.php';
$title   = $heading;

ob_start();
require __DIR__ . '/../../../app/views/admin/capacity/form.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
