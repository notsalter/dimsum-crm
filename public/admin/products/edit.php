<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/services/products.php';

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // The id comes from the form, not the query string, so an edit cannot be
    // retargeted at another row by changing the URL after the form was rendered.
    $id      = (int) post_string('id');
    $product = product_find($db, $id);

    if ($product === null) {
        flash('Produk tidak ditemukan.', 'error');
        redirect('/admin/products/');
    }

    $input = [
        'name'            => post_string('name'),
        'description'     => post_string('description'),
        'price'           => post_string('price'),
        'pcs_per_unit'    => post_string('pcs_per_unit'),
        'is_customizable' => isset($_POST['is_customizable']) ? '1' : '0',
    ];

    $errors = [];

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
        product_update($db, $id, $input);
        flash('Produk "' . $input['name'] . '" disimpan.');
        redirect('/admin/products/');
    }

    flash_old($input);

    foreach ($errors as $error) {
        flash($error, 'error');
    }

    redirect('/admin/products/edit.php?id=' . $id);
}

$product = product_find($db, get_int('id'));

if ($product === null) {
    flash('Produk tidak ditemukan.', 'error');
    redirect('/admin/products/');
}

$heading = 'Ubah produk';
$action  = '/admin/products/edit.php';
$title   = $heading;

ob_start();
require __DIR__ . '/../../../app/views/admin/products/form.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';
