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
$tierBadges = [
    'Gold'   => 'bg-amber-100 text-amber-800 border-amber-300',
    'Silver' => 'bg-slate-100 text-slate-700 border-slate-300',
    'Bronze' => 'bg-orange-50 text-orange-800 border-orange-200',
];

$buildSortUrl = function (string $column) use ($filters, $sortBy, $sortDir): string {
    $newDir = ($sortBy === $column && $sortDir === 'asc') ? 'desc' : 'asc';
    $params = array_filter([
        'status'        => $filters['status'] ?? '',
        'delivery_date' => $filters['delivery_date'] ?? '',
        'sort'          => $column,
        'dir'           => $newDir,
    ]);
    return '/admin/orders/?' . http_build_query($params);
};

$sortIndicator = function (string $column) use ($sortBy, $sortDir): string {
    if ($sortBy !== $column) {
        return '<span class="text-slate-300 ml-1">⇅</span>';
    }
    return $sortDir === 'asc' ? '<span class="text-slate-900 ml-1 font-bold">▲</span>' : '<span class="text-slate-900 ml-1 font-bold">▼</span>';
};
?>
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Antrean Pesanan</h1>
        <p class="mt-1 text-sm text-slate-600">Daftar pesanan masuk dari klien korporat dan katering.</p>
    </div>
</div>

<!-- Filters & Sorting Bar -->
<div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
    <form method="get" action="/admin/orders/" class="flex flex-wrap items-end gap-3 text-sm">
        <div>
            <label for="status" class="block text-xs font-medium text-slate-600">Status</label>
            <select id="status" name="status" class="mt-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                <option value="">Semua Status</option>
                <?php foreach (['Menunggu Verifikasi', 'Diproses', 'Selesai', 'Ditolak', 'Dibatalkan'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>>
                        <?= e($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="delivery_date" class="block text-xs font-medium text-slate-600">Tanggal Pengiriman</label>
            <input type="date" id="delivery_date" name="delivery_date"
                   value="<?= e($filters['delivery_date'] ?? '') ?>"
                   class="mt-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label for="sort_select" class="block text-xs font-medium text-slate-600">Urutkan</label>
            <select id="sort_select" name="sort_select"
                    onchange="const p = this.value.split(':'); document.getElementById('input_sort').value = p[0]; document.getElementById('input_dir').value = p[1]; this.form.submit();"
                    class="mt-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                <option value="id:desc" <?= ($sortBy === 'id' && $sortDir === 'desc') ? 'selected' : '' ?>>Pesanan Terbaru (Default)</option>
                <option value="id:asc" <?= ($sortBy === 'id' && $sortDir === 'asc') ? 'selected' : '' ?>>Pesanan Terlama</option>
                <option value="delivery_date:asc" <?= ($sortBy === 'delivery_date' && $sortDir === 'asc') ? 'selected' : '' ?>>Tgl Kirim Terdekat</option>
                <option value="delivery_date:desc" <?= ($sortBy === 'delivery_date' && $sortDir === 'desc') ? 'selected' : '' ?>>Tgl Kirim Terjauh</option>
                <option value="total_amount:desc" <?= ($sortBy === 'total_amount' && $sortDir === 'desc') ? 'selected' : '' ?>>Total Tagihan Tertinggi</option>
                <option value="total_amount:asc" <?= ($sortBy === 'total_amount' && $sortDir === 'asc') ? 'selected' : '' ?>>Total Tagihan Terendah</option>
                <option value="total_pcs:desc" <?= ($sortBy === 'total_pcs' && $sortDir === 'desc') ? 'selected' : '' ?>>Total Pcs Terbanyak</option>
                <option value="status:asc" <?= ($sortBy === 'status' && $sortDir === 'asc') ? 'selected' : '' ?>>Status Pesanan</option>
            </select>
            <input type="hidden" id="input_sort" name="sort" value="<?= e($sortBy) ?>">
            <input type="hidden" id="input_dir" name="dir" value="<?= e($sortDir) ?>">
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-slate-900 px-3 py-1.5 font-medium text-white hover:bg-slate-800">
                Filter
            </button>
            <?php if (!empty($filters['status']) || !empty($filters['delivery_date']) || $sortBy !== 'id' || $sortDir !== 'desc'): ?>
                <a href="/admin/orders/" class="rounded-md border border-slate-300 px-3 py-1.5 text-slate-600 hover:bg-slate-50">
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
                <th class="px-4 py-3 font-medium">
                    <a href="<?= e($buildSortUrl('id')) ?>" class="inline-flex items-center hover:text-slate-900" title="Klik untuk mengurutkan berdasarkan waktu pembuatan">
                        <span>Invoice</span><?= $sortIndicator('id') ?>
                    </a>
                </th>
                <th class="px-4 py-3 font-medium">
                    <a href="<?= e($buildSortUrl('business_name')) ?>" class="inline-flex items-center hover:text-slate-900" title="Klik untuk mengurutkan berdasarkan nama perusahaan">
                        <span>Klien</span><?= $sortIndicator('business_name') ?>
                    </a>
                </th>
                <th class="px-4 py-3 font-medium">
                    <a href="<?= e($buildSortUrl('delivery_date')) ?>" class="inline-flex items-center hover:text-slate-900" title="Klik untuk mengurutkan berdasarkan tanggal pengiriman">
                        <span>Tgl Kirim & Metode</span><?= $sortIndicator('delivery_date') ?>
                    </a>
                </th>
                <th class="px-4 py-3 text-right font-medium">
                    <a href="<?= e($buildSortUrl('total_pcs')) ?>" class="inline-flex items-center justify-end w-full hover:text-slate-900" title="Klik untuk mengurutkan berdasarkan total pcs">
                        <span>Total Pcs</span><?= $sortIndicator('total_pcs') ?>
                    </a>
                </th>
                <th class="px-4 py-3 text-right font-medium">
                    <a href="<?= e($buildSortUrl('total_amount')) ?>" class="inline-flex items-center justify-end w-full hover:text-slate-900" title="Klik untuk mengurutkan berdasarkan nominal tagihan">
                        <span>Total Tagihan</span><?= $sortIndicator('total_amount') ?>
                    </a>
                </th>
                <th class="px-4 py-3 font-medium">Bukti Bayar</th>
                <th class="px-4 py-3 font-medium">
                    <a href="<?= e($buildSortUrl('status')) ?>" class="inline-flex items-center hover:text-slate-900" title="Klik untuk mengurutkan berdasarkan status">
                        <span>Status</span><?= $sortIndicator('status') ?>
                    </a>
                </th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($orders === []): ?>
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                        Tidak ada pesanan yang sesuai filter.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($orders as $order): ?>
                <?php
                $timeDeliv     = strtotime($order['delivery_date']);
                $formattedDeliv = $daysIndo[(int) date('w', $timeDeliv)] . ', ' . date('j', $timeDeliv) . ' ' . $monthsIndo[(int) date('n', $timeDeliv)] . ' ' . date('Y', $timeDeliv);
                $statusClass   = $statusBadges[$order['status']] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                $tierClass     = $tierBadges[$order['tier_label'] ?? 'Bronze'] ?? $tierBadges['Bronze'];
                ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900"><?= e($order['invoice_number']) ?></div>
                        <div class="text-xs text-slate-400"><?= e(date('d/m/Y H:i', strtotime($order['order_date']))) ?></div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <a href="/admin/clients/detail.php?id=<?= e($order['user_id']) ?>" class="font-medium text-slate-900 hover:underline">
                                <?= e($order['client_name']) ?>
                            </a>
                            <span class="inline-block rounded border px-1.5 py-0.5 text-[10px] font-semibold <?= $tierClass ?>">
                                <?= e($order['tier_label'] ?? 'Bronze') ?>
                            </span>
                            <?php if (!empty($order['is_at_risk'])): ?>
                                <span class="inline-block rounded border border-rose-300 bg-rose-50 px-1 py-0.5 text-[10px] font-bold text-rose-700" title="At-Risk Client">
                                    At-Risk
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="text-xs text-slate-500"><?= e($order['business_name']) ?></div>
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
                        <?php if (!empty($order['payment_proof'])): ?>
                            <span class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700 border border-emerald-200">
                                Ada Bukti
                            </span>
                        <?php else: ?>
                            <span class="text-xs text-slate-400">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-block rounded border px-2 py-0.5 text-xs font-semibold <?= $statusClass ?>">
                            <?= e($order['status']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="/admin/orders/detail.php?id=<?= e($order['id']) ?>"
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
            'status'        => $filters['status'] ?? '',
            'delivery_date' => $filters['delivery_date'] ?? '',
            'sort'          => $sortBy !== 'id' ? $sortBy : '',
            'dir'           => $sortDir !== 'desc' ? $sortDir : '',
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
