<?php require_once __DIR__ . '/../../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/paginate.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/order_queries.php';

$db = db();
$userId = (int) auth_user()['id'];

$filters = [
    'user_id' => $userId,
    'status'  => isset($_GET['status']) && $_GET['status'] !== '' ? trim((string) $_GET['status']) : null,
];

$totalCount = orders_count($db, $filters);
$pager      = paginate($totalCount, 10, get_int('page', 1));
$orders     = orders_page($db, $filters, $pager['per_page'], $pager['offset']);

$title = 'Pesanan Saya';

ob_start();
require __DIR__ . '/../../../app/views/klien/orders/index.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';

