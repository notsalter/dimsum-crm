<?php require_once __DIR__ . '/../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../app/lib/db.php';
require_once __DIR__ . '/../../app/lib/csrf.php';
require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';
require_once __DIR__ . '/../../app/services/analytics.php';
require_once __DIR__ . '/../../app/services/rfm.php';

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $updated = rfm_recalculate($db);
    flash("Segmentasi RFM berhasil dihitung ulang ($updated klien diproses).", 'success');
    redirect('/admin/');
}

$lastCalculatedAt = analytics_last_calculated_at($db);
$tierCounts       = analytics_tier_counts($db);
$segments         = analytics_segment_distribution($db);
$atRiskClients    = analytics_at_risk_clients($db);

$title = 'Dashboard Admin & Analitik CRM';

ob_start();
require __DIR__ . '/../../app/views/admin/dashboard.php';
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
