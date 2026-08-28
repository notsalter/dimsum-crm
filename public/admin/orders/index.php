<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/paginate.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/order_queries.php';

$db = db();

$filters = [
    'status'        => isset($_GET['status']) && $_GET['status'] !== '' ? trim((string) $_GET['status']) : null,
    'delivery_date' => isset($_GET['delivery_date']) && $_GET['delivery_date'] !== '' ? trim((string) $_GET['delivery_date']) : null,
];

$sortBy  = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : 'id';
$sortDir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc' ? 'asc' : 'desc';

$totalCount = orders_count($db, $filters);
$pager      = paginate($totalCount, 10, get_int('page', 1));
$orders     = orders_page($db, $filters, $pager['per_page'], $pager['offset'], $sortBy, $sortDir);

$title = 'Antrean Pesanan';

ob_start();
require __DIR__ . '/../../../app/views/admin/orders/index.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';

