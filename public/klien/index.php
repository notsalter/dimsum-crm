<?php require_once __DIR__ . '/../../app/middleware/guard_client.php';

require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';

$title = 'Dashboard Klien';

ob_start();
?>
<h1 class="text-2xl font-semibold tracking-tight">Dashboard Klien</h1>
<p class="mt-2 text-slate-600">
    <?= e(auth_user()['business_name']) ?> &middot; PIC <?= e(auth_user()['name']) ?>
</p>
<p class="mt-6 text-sm text-slate-500">Katalog dan pemesanan belum tersedia.</p>
<?php
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
