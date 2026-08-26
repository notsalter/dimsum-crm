<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/paginate.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/services/products.php';

$db       = db();
$pager    = paginate(products_count($db), 10, get_int('page', 1));
$products = products_page($db, $pager['per_page'], $pager['offset']);

$title = 'Kelola Produk';

ob_start();
require __DIR__ . '/../../../app/views/admin/products/index.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
