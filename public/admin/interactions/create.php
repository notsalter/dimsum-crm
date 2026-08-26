<?php require_once __DIR__ . '/../../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../../app/lib/csrf.php';
require_once __DIR__ . '/../../../app/lib/flash.php';
require_once __DIR__ . '/../../../app/lib/helpers.php';
require_once __DIR__ . '/../../../app/lib/validate.php';
require_once __DIR__ . '/../../../app/lib/db.php';
require_once __DIR__ . '/../../../app/services/interactions.php';

$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $input = [
        'user_id' => post_string('user_id'),
        'interaction_type' => post_string('interaction_type'),
        'notes' => post_string('notes'),
    ];
    try {
        interaction_create(
            $db,
            (int) $input['user_id'],
            (int) auth_user()['id'],
            $input['interaction_type'],
            $input['notes']
        );
        flash('Interaksi klien berhasil dicatat.');
        redirect('/admin/interactions/');
    } catch (InvalidArgumentException $ex) {
        flash_old($input);
        flash($ex->getMessage(), 'error');
        redirect('/admin/interactions/create.php');
    }
}

$clients = interaction_clients($db);
$selectedUserId = get_int('user_id');
$title = 'Catat Interaksi Klien';
ob_start();
require __DIR__ . '/../../../app/views/admin/interactions/form.php';
$content = ob_get_clean();
require __DIR__ . '/../../../app/views/layouts/main.php';
