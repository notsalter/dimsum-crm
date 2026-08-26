<?php require_once __DIR__ . '/../../app/middleware/guard_admin.php';

require_once __DIR__ . '/../../app/lib/flash.php';
require_once __DIR__ . '/../../app/lib/helpers.php';

$title = 'Dashboard Admin';

ob_start();
?>
<h1 class="text-2xl font-semibold tracking-tight">Dashboard Admin</h1>
<p class="mt-2 text-slate-600"><?= e(auth_user()['name']) ?></p>

<div class="mt-6 grid gap-3 sm:grid-cols-2">
    <a href="/admin/orders/" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Antrean pesanan</span>
        <span class="mt-1 block text-sm text-slate-500">Daftar pesanan masuk, filter status, dan rincian bukti bayar.</span>
    </a>
    <a href="/admin/orders/create.php" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Catat pesanan</span>
        <span class="mt-1 block text-sm text-slate-500">Pesanan walk-in atau telepon untuk klien terdaftar.</span>
    </a>
    <a href="/admin/products/" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Kelola produk</span>
        <span class="mt-1 block text-sm text-slate-500">Katalog, harga, dan komponen BYOB.</span>
    </a>
    <a href="/admin/capacity/" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Kapasitas produksi</span>
        <span class="mt-1 block text-sm text-slate-500">Monitoring kuota 60 hari ke depan dan override kapasitas.</span>
    </a>
    <a href="/admin/interactions/" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-slate-400">
        <span class="font-medium text-slate-900">Interaksi klien</span>
        <span class="mt-1 block text-sm text-slate-500">Catat follow-up, komplain, penawaran, dan kontak lainnya.</span>
    </a>
</div>
<?php
$content = ob_get_clean();

require __DIR__ . '/../../app/views/layouts/main.php';
