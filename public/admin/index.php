<?php require_once __DIR__ . '/../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';

$title = 'Dashboard Admin';

ob_start();
?>
<h1 class="text-2xl font-semibold tracking-tight">Dashboard Admin</h1>
<p class="mt-2 text-slate-600"><?= e(auth_user()['name']) ?></p>
<p class="mt-6 text-sm text-slate-500">Belum ada modul yang terpasang.</p>
<?php
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
