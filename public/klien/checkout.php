<?php require_once __DIR__ . '/../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../app/lib/csrf.php';
require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';
require_once __DIR__ . '/../../app/lib/validate.php';
require_once __DIR__ . '/../../app/lib/upload.php';
require_once __DIR__ . '/../../app/lib/db.php';
require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/services/products.php';
require_once __DIR__ . '/../../app/services/orders.php';

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $paymentProof = null;

    // A stepper left at zero is not an order line, so those are dropped rather
    // than sent on for byob_quote() to reject.
    $lines = [];

    foreach ((array) ($_POST['quantities'] ?? []) as $productId => $quantity) {
        if (is_scalar($quantity) && (string) $quantity !== '' && (int) $quantity > 0) {
            $lines[] = ['product_id' => (int) $productId, 'quantity' => (string) (int) $quantity];
        }
    }

    try {
        $paymentProof = upload_payment_proof($_FILES['payment_proof'] ?? []);
        $orderId = create_order($db, (int) auth_user()['id'], [
            'lines'           => $lines,
            'delivery_date'   => post_string('delivery_date'),
            'delivery_method' => post_string('delivery_method'),
            'notes'           => post_string('notes'),
            'payment_proof'   => $paymentProof,
            // Nothing here reads a client total. The form has no total field, and
            // create_order() would ignore one anyway (PRD §2.2).
        ]);

        $stmt = $db->prepare('SELECT invoice_number, total_amount FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);
        $created = $stmt->fetch();

        flash(
            'Pesanan ' . $created['invoice_number'] . ' diterima sebesar '
            . rupiah($created['total_amount']) . '. Menunggu verifikasi pembayaran.'
        );
        redirect('/klien/');
    } catch (InvalidArgumentException $ex) {
        if ($paymentProof !== null) {
            @unlink(__DIR__ . '/../../storage/payment_proofs/' . $paymentProof);
        }
        // Only bad input is reported back. A missing packaging product or a driver
        // fault is a deployment problem, not something the client can act on, so
        // those propagate instead of being flashed as advice.
        flash($ex->getMessage(), 'error');
        redirect('/klien/checkout.php');
    } catch (Throwable $ex) {
        if ($paymentProof !== null) {
            @unlink(__DIR__ . '/../../storage/payment_proofs/' . $paymentProof);
        }
        throw $ex;
    }
}

$allProducts = products_all($db);

$customizableProducts = [];
$fixedProducts        = [];
$catalog              = [];

foreach ($allProducts as $product) {
    // The promo packaging row exists so the order line PRD §3.3 requires can be
    // stored. It is not something a client orders, so it is kept out of the
    // configurator and out of the price-preview catalog.
    if ($product['name'] === LARGE_BOX_PRODUCT_NAME) {
        continue;
    }

    $id = (int) $product['id'];
    $catalog[$id] = [
        'id'              => $id,
        'name'            => $product['name'],
        'description'     => $product['description'],
        'price'           => (float) $product['price'],
        'pcs_per_unit'    => (int) $product['pcs_per_unit'],
        'is_customizable' => (bool) $product['is_customizable'],
        'image'           => $product['image'] ?? null,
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
