<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/paginate.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/interactions.php';

$db = db();
$filters = [
    'user_id' => get_int('user_id'),
    'interaction_type' => isset($_GET['interaction_type']) && is_string($_GET['interaction_type'])
        ? trim($_GET['interaction_type']) : '',
];

try {
    $pager = paginate(interactions_count($db, $filters), 15, get_int('page', 1));
    $interactions = interactions_page($db, $filters, $pager['per_page'], $pager['offset']);
} catch (InvalidArgumentException) {
    redirect('/admin/interactions/');
}
$clients = interaction_clients($db);
$title = 'Log Interaksi Klien';

ob_start();
require __DIR__ . '/../../../app/views/admin/interactions/index.php';
$content = ob_get_clean();
require __DIR__ . '/../../../app/views/layouts/main.php';
