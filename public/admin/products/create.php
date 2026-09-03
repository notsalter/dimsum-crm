<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/upload.php';
require_once __DIR__ . '/../../../app/services/products.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $input = [
        'name'            => post_string('name'),
        'description'     => post_string('description'),
        'price'           => post_string('price'),
        'pcs_per_unit'    => post_string('pcs_per_unit'),
        // Normalised here rather than in the view: an unchecked box sends
        // nothing, so old() needs an explicit '0' to read back.
        'is_customizable' => isset($_POST['is_customizable']) ? '1' : '0',
        'image'           => null,
    ];

    $errors = [];

    $uploadedImage = null;
    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $uploadedImage = upload_product_image($_FILES['image']);
            $input['image'] = $uploadedImage;
        } catch (InvalidArgumentException | RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!v_required($input['name'])) {
        $errors[] = 'Nama produk wajib diisi.';
    } elseif (!v_max($input['name'], 150)) {
        $errors[] = 'Nama produk maksimal 150 karakter.';
    }

    if (!v_required($input['price'])) {
        $errors[] = 'Harga wajib diisi.';
    } elseif (!v_decimal($input['price'], 8, 2)) {
        $errors[] = 'Harga harus berupa angka dengan maksimal 2 desimal.';
    }

    if (!v_int($input['pcs_per_unit'], 1, 2147483647)) {
        $errors[] = 'Pcs per unit harus bilangan bulat minimal 1.';
    }

    if ($errors === []) {
        product_create(db(), $input);
        flash('Produk "' . $input['name'] . '" ditambahkan.');
        redirect('/admin/products/');
    }

    if ($uploadedImage !== null) {
        delete_product_image($uploadedImage);
        $input['image'] = null;
    }

    flash_old($input);

    foreach ($errors as $error) {
        flash($error, 'error');
    }

    redirect('/admin/products/create.php');
}

$product = null;
$heading = 'Tambah produk';
$action  = '/admin/products/create.php';
$title   = $heading;

ob_start();
require __DIR__ . '/../../../app/views/admin/products/form.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
