<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/services/analytics.php';
require_once __DIR__ . '/../../../app/services/interactions.php';

$db = db();
$clientId = get_int('id');

if ($clientId <= 0) {
    redirect('/admin/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $type  = post_string('interaction_type');
    $notes = post_string('notes');

    try {
        interaction_create($db, $clientId, (int) auth_user()['id'], $type, $notes);
        flash('Interaksi klien berhasil dicatat.', 'success');
    } catch (InvalidArgumentException $ex) {
        flash($ex->getMessage(), 'error');
    }

    redirect('/admin/clients/detail.php?id=' . $clientId);
}

$client = client_360_find($db, $clientId);

if ($client === null) {
    flash('Klien tidak ditemukan.', 'error');
    redirect('/admin/');
}

$title = 'Profil 360 — ' . $client['business_name'];

ob_start();
require __DIR__ . '/../../../app/views/admin/clients/detail.php';
$content = ob_get_clean();

require __DIR__ . '/../../../app/views/layouts/main.php';

