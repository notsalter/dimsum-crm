<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/auth.php';
require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/config/config.php';
require_once __DIR__ . '/../../../app/services/capacity.php';
require_once __DIR__ . '/../../../app/services/products.php';
require_once __DIR__ . '/../../../app/services/orders.php';

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $clientMode = post_string('client_mode');
    $clientId   = 0;

    $lines = [];
    foreach ((array) ($_POST['quantities'] ?? []) as $productId => $quantity) {
        if (is_scalar($quantity) && (string) $quantity !== '' && (float) $quantity > 0) {
            $lines[] = ['product_id' => (int) $productId, 'quantity' => (string) $quantity];
        }
    }

    try {
        if ($clientMode === 'new') {
            $newBusiness = post_string('new_client_business');
            $newName     = post_string('new_client_name');
            $newEmail    = post_string('new_client_email');
            $newPhone    = post_string('new_client_phone');
            $newAddress  = post_string('new_client_address');

            if ($newBusiness === '') {
                throw new InvalidArgumentException('Nama perusahaan/bisnis klien baru wajib diisi.');
            }
            if ($newName === '') {
                throw new InvalidArgumentException('Nama PIC klien baru wajib diisi.');
            }
            if ($newEmail === '') {
                throw new InvalidArgumentException('Email klien baru wajib diisi.');
            }
            if (!v_email($newEmail)) {
                throw new InvalidArgumentException('Format email klien baru tidak valid.');
            }
            if ($newPhone !== '' && !v_phone($newPhone)) {
                throw new InvalidArgumentException('Format nomor telepon klien baru tidak valid.');
            }

            // Check if user with this email already exists
            $existing = auth_find_by_email($db, $newEmail);
            if ($existing !== null) {
                $clientId = (int) $existing['id'];
            } else {
                // Pre-register an unclaimed client account (password marked !UNCLAIMED:)
                $unclaimedToken = bin2hex(random_bytes(16));
                $stmt = $db->prepare("
                    INSERT INTO users (name, business_name, email, phone, company_address, role, password)
                    VALUES (:name, :business_name, :email, :phone, :company_address, 'client', :password)
                ");
                $stmt->execute([
                    'name'            => $newName,
                    'business_name'   => $newBusiness,
                    'email'           => $newEmail,
                    'phone'           => $newPhone !== '' ? $newPhone : null,
                    'company_address' => $newAddress !== '' ? $newAddress : null,
                    'password'        => '!UNCLAIMED:' . $unclaimedToken,
                ]);
                $clientId = (int) $db->lastInsertId();
            }
        } else {
            $clientId = (int) post_string('client_id');
            $clientStmt = $db->prepare("SELECT id FROM users WHERE id = :id AND role = 'client' LIMIT 1");
            $clientStmt->execute(['id' => $clientId]);
            if ($clientStmt->fetchColumn() === false) {
                throw new InvalidArgumentException('Klien wajib dipilih.');
            }
        }

        $deliveryDate = order_valid_date(post_string('delivery_date'));
        $quote = byob_quote($lines, order_catalog($db));
        $remaining = capacity_remaining($db, $deliveryDate);
        if ($quote['total_pcs'] > $remaining) {
            if (!isset($_POST['capacity_override'])) {
                throw new CapacityException('Kapasitas tanggal tersebut tidak mencukupi.');
            }
            $reason = post_string('override_reason');
            $capacityStmt = $db->prepare(
                'SELECT max_pcs, booked_pcs FROM production_capacities WHERE capacity_date = :date LIMIT 1'
            );
            $capacityStmt->execute(['date' => $deliveryDate]);
            $capacityRow = $capacityStmt->fetch();
            $currentMax = $capacityRow === false ? DEFAULT_CAPACITY : (int) $capacityRow['max_pcs'];
            $bookedPcs = $capacityRow === false ? 0 : (int) $capacityRow['booked_pcs'];
            capacity_override($db, $deliveryDate, max($currentMax, $bookedPcs + $quote['total_pcs']), $reason);
        }

        $orderId = create_order($db, $clientId, [
            'lines' => $lines,
            'delivery_date' => $deliveryDate,
            'delivery_method' => post_string('delivery_method'),
            'notes' => post_string('notes'),
        ]);
        flash('Pesanan back-office berhasil dicatat.');
        redirect('/admin/orders/detail.php?id=' . $orderId);
    } catch (InvalidArgumentException | CapacityException $ex) {
        flash_old($_POST);
        flash($ex->getMessage(), 'error');
        redirect('/admin/orders/create.php');
    }
}

$clientsStmt = $db->prepare("SELECT id, name, business_name FROM users WHERE role = 'client' ORDER BY business_name, name");
$clientsStmt->execute();
$clients = $clientsStmt->fetchAll();
$allProducts = products_all($db);
$customizableProducts = [];
$fixedProducts = [];
$catalog = [];
foreach ($allProducts as $product) {
    if ($product['name'] === LARGE_BOX_PRODUCT_NAME) {
        continue;
    }
    $id = (int) $product['id'];
    $catalog[$id] = [
        'id' => $id,
        'name' => $product['name'],
        'description' => $product['description'],
        'price' => (float) $product['price'],
        'pcs_per_unit' => (int) $product['pcs_per_unit'],
        'is_customizable' => (bool) $product['is_customizable'],
        'image' => $product['image'] ?? null,
    ];
    if ((int) $product['is_customizable'] === 1) {
        $customizableProducts[] = $product;
    } else {
        $fixedProducts[] = $product;
    }
}

$catalogJson = json_encode($catalog, JSON_UNESCAPED_UNICODE);
$checkoutAction = '/admin/orders/create.php';
$capacityUrl = '/admin/orders/capacity.php';
$checkoutActor = 'Dipilih pada formulir klien';
$checkoutHeading = 'Catat Pesanan Walk-in / Telepon';
$checkoutBackUrl = '/admin/orders/';
$checkoutBackLabel = 'Kembali ke antrean';
$isAdminEntry = true;
$title = $checkoutHeading;

ob_start();
require __DIR__ . '/../../../app/views/klien/checkout.php';
$content = ob_get_clean();
require __DIR__ . '/../../../app/views/layouts/main.php';
