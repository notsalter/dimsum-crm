<?php require_once __DIR__ . '/../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';
require_once __DIR__ . '/../../app/services/products.php';

$products = products_all(db());

$title = 'Katalog';

ob_start();
require __DIR__ . '/../../app/views/klien/catalog.php';
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
