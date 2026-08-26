<?php require_once __DIR__ . '/../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../app/lib/csrf.php';
require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';
require_once __DIR__ . '/../../app/lib/db.php';
require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/services/products.php';

$db = db();
$allProducts = products_all($db);

$customizableProducts = [];
$fixedProducts        = [];
$catalog              = [];

foreach ($allProducts as $product) {
    $id = (int) $product['id'];
    $catalog[$id] = [
        'id'              => $id,
        'name'            => $product['name'],
        'description'     => $product['description'],
        'price'           => (float) $product['price'],
        'pcs_per_unit'    => (int) $product['pcs_per_unit'],
        'is_customizable' => (bool) $product['is_customizable'],
    ];

    if ((int) $product['is_customizable'] === 1) {
        $customizableProducts[] = $product;
    } else {
        $fixedProducts[] = $product;
    }
}

$catalogJson = json_encode($catalog, JSON_UNESCAPED_UNICODE);
$title       = 'Pemesanan & BYOB Configurator';

ob_start();
require __DIR__ . '/../../app/views/klien/checkout.php';
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
