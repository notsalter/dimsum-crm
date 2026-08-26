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

<div class="mt-6 grid gap-3 sm:grid-cols-3">
    <a href="/klien/orders/" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Pesanan saya</span>
        <span class="mt-1 block text-sm text-slate-500">Lihat status pesanan, rincian item, dan unggah ulang bukti.</span>
    </a>
    <a href="/klien/checkout.php" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Pemesanan & BYOB</span>
        <span class="mt-1 block text-sm text-slate-500">Rancang paket katering kustom dan tinjau total harga.</span>
    </a>
    <a href="/klien/catalog.php" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Lihat katalog</span>
        <span class="mt-1 block text-sm text-slate-500">Daftar produk dan harga.</span>
    </a>
</div>
<?php
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
