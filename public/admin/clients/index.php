<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/analytics.php';

$db = db();

$filters = [
    'search'     => isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '',
    'tier'       => isset($_GET['tier']) && in_array($_GET['tier'], ['Gold', 'Silver', 'Bronze'], true) ? $_GET['tier'] : '',
    'is_at_risk' => isset($_GET['is_at_risk']) && in_array($_GET['is_at_risk'], ['0', '1'], true) ? $_GET['is_at_risk'] : '',
];

$clients = clients_list($db, $filters);

$title = 'Daftar Akun Klien';

ob_start();
require __DIR__ . '/../../../app/views/admin/clients/index.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
