<?php
$daysIndo   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$statusBadges = [
    'Menunggu Verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200',
    'Diproses'            => 'bg-sky-50 text-sky-800 border-sky-200',
    'Selesai'             => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'Ditolak'             => 'bg-rose-50 text-rose-800 border-rose-200',
    'Dibatalkan'          => 'bg-slate-100 text-slate-700 border-slate-200',
];
?>
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Pesanan Saya</h1>
        <p class="mt-1 text-sm text-slate-600">Riwayat dan status pemesanan katering Dimsum Jakarta.</p>
    </div>
    <a href="/klien/checkout.php" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
        + Buat Pesanan Baru
    </a>
</div>

<!-- Filters Bar -->
<div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
    <form method="get" action="/klien/orders/" class="flex flex-wrap items-end gap-3 text-sm">
        <div>
            <label for="status" class="block text-xs font-medium text-slate-600">Status Pesanan</label>
            <select id="status" name="status" class="mt-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                <option value="">Semua Status</option>
                <?php foreach (['Menunggu Verifikasi', 'Diproses', 'Selesai', 'Ditolak', 'Dibatalkan'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>>
                        <?= e($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-slate-900 px-3 py-1.5 font-medium text-white hover:bg-slate-800">
                Filter
            </button>
            <?php if (!empty($filters['status'])): ?>
                <a href="/klien/orders/" class="rounded-md border border-slate-300 px-3 py-1.5 text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Orders Table -->
<div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-600">
            <tr>
                <th class="px-4 py-3 font-medium">Invoice</th>
                <th class="px-4 py-3 font-medium">Tgl Kirim & Metode</th>
                <th class="px-4 py-3 text-right font-medium">Total Pcs</th>
                <th class="px-4 py-3 text-right font-medium">Total Tagihan</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($orders === []): ?>
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center">
                        <p class="text-slate-500">Belum ada pesanan yang dibuat.</p>
                        <a href="/klien/checkout.php" class="mt-3 inline-block rounded-md bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                            Pesan Sekarang
                        </a>
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($orders as $order): ?>
                <?php
                $timeDeliv      = strtotime($order['delivery_date']);
                $formattedDeliv = $daysIndo[(int) date('w', $timeDeliv)] . ', ' . date('j', $timeDeliv) . ' ' . $monthsIndo[(int) date('n', $timeDeliv)] . ' ' . date('Y', $timeDeliv);
                $statusClass    = $statusBadges[$order['status']] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                $isRejected     = ($order['status'] === 'Ditolak');
                ?>
                <tr class="hover:bg-slate-50 <?= $isRejected ? 'bg-rose-50/20' : '' ?>">
                    <td class="px-4 py-3">
                        <a href="/klien/orders/detail.php?id=<?= e($order['id']) ?>" class="font-semibold text-slate-900 hover:underline">
                            <?= e($order['invoice_number']) ?>
                        </a>
                        <div class="text-xs text-slate-400"><?= e(date('d/m/Y H:i', strtotime($order['order_date']))) ?></div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-900"><?= e($formattedDeliv) ?></div>
                        <span class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">
                            <?= e($order['delivery_method']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right text-slate-700 font-medium">
                        <?= e($order['total_pcs']) ?> pcs
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="font-semibold text-slate-900"><?= e(rupiah($order['total_amount'])) ?></div>
                        <?php if ((int) $order['promo_applied'] === 1): ?>
                            <span class="inline-block rounded bg-emerald-50 px-1.5 py-0.2 text-[10px] font-medium text-emerald-700">
                                Promo Box Gede
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-block rounded border px-2 py-0.5 text-xs font-semibold <?= $statusClass ?>">
                            <?= e($order['status']) ?>
                        </span>
                        <?php if ($isRejected): ?>
                            <span class="block text-[11px] font-medium text-rose-600 mt-0.5">
                                Perlu unggah ulang bukti
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="/klien/orders/detail.php?id=<?= e($order['id']) ?>"
                           class="inline-block rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                            Lihat Detail
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="mt-4 flex items-center justify-between text-sm">
    <span class="text-slate-500">
        Halaman <?= e($pager['page']) ?> dari <?= e($pager['pages']) ?> &middot; Total <?= e($pager['total']) ?> pesanan
    </span>

    <?php if ($pager['pages'] > 1): ?>
        <?php
        $queryParams = array_filter([
            'status' => $filters['status'] ?? '',
        ]);
        ?>
        <div class="flex gap-2">
            <?php if ($pager['page'] > 1): ?>
                <?php $prevQuery = http_build_query(array_merge($queryParams, ['page' => $pager['page'] - 1])); ?>
                <a href="?<?= e($prevQuery) ?>"
                   class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Sebelumnya</a>
            <?php endif; ?>
            <?php if ($pager['page'] < $pager['pages']): ?>
                <?php $nextQuery = http_build_query(array_merge($queryParams, ['page' => $pager['page'] + 1])); ?>
                <a href="?<?= e($nextQuery) ?>"
                   class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Berikutnya</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

