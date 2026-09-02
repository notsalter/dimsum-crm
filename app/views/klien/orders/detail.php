<?php
$daysIndo   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$timeDeliv      = strtotime($order['delivery_date']);
$formattedDeliv = $daysIndo[(int) date('w', $timeDeliv)] . ', ' . date('j', $timeDeliv) . ' ' . $monthsIndo[(int) date('n', $timeDeliv)] . ' ' . date('Y', $timeDeliv);

$timeOrder      = strtotime($order['order_date']);
$formattedOrder = date('d/m/Y H:i', $timeOrder);

$statusBadges = [
    'Menunggu Verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200',
    'Diproses'            => 'bg-sky-50 text-sky-800 border-sky-200',
    'Selesai'             => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'Ditolak'             => 'bg-rose-50 text-rose-800 border-rose-200',
    'Dibatalkan'          => 'bg-slate-100 text-slate-700 border-slate-200',
];
$statusClass = $statusBadges[$order['status']] ?? 'bg-slate-50 text-slate-700 border-slate-200';

$itemsSum = 0.0;
foreach ($order['items'] as $item) {
    $itemsSum += (float) $item['subtotal'];
}
$derivedBoxFee = max(0.0, (float) $order['total_amount'] - $itemsSum);

$isRejected = ($order['status'] === 'Ditolak');
$proofExt   = !empty($order['payment_proof']) ? strtolower(pathinfo($order['payment_proof'], PATHINFO_EXTENSION)) : '';
$isPdf      = ($proofExt === 'pdf');
?>
<div class="mx-auto max-w-4xl">
    <div class="mb-4">
        <a href="/klien/orders/" class="text-sm text-slate-500 hover:text-slate-900">
            &larr; Kembali ke Daftar Pesanan
        </a>
    </div>

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900"><?= e($order['invoice_number']) ?></h1>
                <span class="inline-block rounded border px-2.5 py-0.5 text-xs font-semibold <?= $statusClass ?>">
                    <?= e($order['status']) ?>
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Waktu Pemesanan: <?= e($formattedOrder) ?>
            </p>
        </div>
        <div>
            <a href="/invoice.php?id=<?= e($order['id']) ?>" target="_blank"
               class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 shadow-sm">
                <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Cetak Invoice
            </a>
        </div>
    </div>

    <!-- Rejection & Re-upload Box (PRD §5.3, §8.4) -->
    <?php if ($isRejected): ?>
        <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50/70 p-6 text-sm">
            <div class="flex items-start gap-3">
                <div class="rounded-full bg-rose-100 p-2 text-rose-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="font-semibold text-rose-900">Bukti Pembayaran Ditolak oleh Admin</h2>
                    <?php if (!empty($order['rejection_reason'])): ?>
                        <div class="mt-1 rounded-md bg-white/80 p-3 border border-rose-200 text-xs text-rose-800">
                            <strong>Alasan Penolakan:</strong> <?= e($order['rejection_reason']) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="/klien/reupload.php" enctype="multipart/form-data" class="mt-4 space-y-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">

                        <div>
                            <label for="payment_proof" class="block text-xs font-semibold text-rose-900">
                                Unggah Ulang Bukti Transfer Baru
                            </label>
                            <input type="file" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required
                                   class="mt-1.5 w-full rounded-md border border-rose-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded file:border-0 file:bg-rose-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-rose-800 hover:file:bg-rose-200">
                            <p class="mt-1 text-[11px] text-rose-600">Format yang diterima: JPG, PNG, PDF (maks 2MB).</p>
                        </div>

                        <button type="submit" class="rounded-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-rose-700">
                            Unggah Ulang & Ajukan Ulang Verifikasi
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Left 7 cols: Delivery & Items Details -->
        <div class="space-y-6 lg:col-span-7">
            <!-- Delivery Info Card -->
            <div class="rounded-lg border border-slate-200 bg-white p-4 text-xs">
                <span class="font-semibold uppercase tracking-wider text-slate-400">Jadwal & Pengiriman</span>
                <div class="mt-2 space-y-1.5">
                    <div class="text-sm font-semibold text-slate-900"><?= e($formattedDeliv) ?></div>
                    <div>
                        <span class="inline-block rounded bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                            Metode: <?= e($order['delivery_method']) ?>
                        </span>
                    </div>
                    <div class="text-slate-500">
                        Total Pesanan: <span class="font-semibold text-slate-800"><?= e($order['total_pcs']) ?> pcs</span>
                    </div>
                    <?php if (!empty($order['notes'])): ?>
                        <div class="mt-2 border-t border-slate-100 pt-2 text-slate-600">
                            <strong>Catatan Khusus:</strong> <?= e($order['notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Itemised Table -->
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-slate-900">Rincian Item Pesanan</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 font-medium">Produk</th>
                                <th class="px-3 py-2 text-center font-medium">Qty</th>
                                <th class="px-3 py-2 text-right font-medium">Pcs</th>
                                <th class="px-3 py-2 text-right font-medium">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($order['items'] as $item): ?>
                                <?php
                                $isPromoBox = ((float) $item['subtotal'] === 0.0 && (int) $item['pcs_per_unit'] === 0);
                                ?>
                                <tr class="<?= $isPromoBox ? 'bg-emerald-50/50 text-emerald-900' : '' ?>">
                                    <td class="px-3 py-2.5">
                                        <div class="font-medium text-slate-900">
                                            <?= $isPromoBox ? '<span class="text-xs font-semibold text-emerald-700 mr-1">[Promo]</span>' : '' ?><?= e($item['product_name']) ?>
                                        </div>
                                        <?php if (!empty($item['product_description'])): ?>
                                            <div class="text-[11px] text-slate-500"><?= e($item['product_description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 text-center text-slate-700 font-medium">
                                        <?= e($item['quantity']) ?>
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-slate-700">
                                        <?= e((int) $item['quantity'] * (int) $item['pcs_per_unit']) ?> pcs
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-medium text-slate-900">
                                        <?= e(rupiah($item['subtotal'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Price Summary -->
                <div class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Makanan:</span>
                        <span class="font-medium text-slate-900"><?= e(rupiah($itemsSum)) ?></span>
                    </div>

                    <div class="flex justify-between text-slate-600">
                        <span>Biaya Box Kecil:</span>
                        <span class="font-medium text-slate-900"><?= e(rupiah($derivedBoxFee)) ?></span>
                    </div>

                    <?php if ((int) $order['promo_applied'] === 1): ?>
                        <div class="rounded bg-emerald-50 px-2.5 py-1 text-emerald-800 font-medium">
                            Promo Upgrade Box Gede Aktif (Biaya box kecil gratis).
                        </div>
                    <?php endif; ?>

                    <div class="flex justify-between border-t border-slate-200 pt-2 text-sm font-bold text-slate-900">
                        <span>Total Tagihan (<?= e($order['total_pcs']) ?> pcs):</span>
                        <span class="text-base text-slate-900"><?= e(rupiah($order['total_amount'])) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 5 cols: Payment Proof & Bank Info -->
        <div class="space-y-6 lg:col-span-5">
            <!-- Bank Info -->
            <div class="rounded-lg border border-slate-200 bg-white p-4 text-xs">
                <span class="font-semibold uppercase tracking-wider text-slate-400">Tujuan Pembayaran</span>
                <div class="mt-2 space-y-1">
                    <div class="text-sm font-bold text-slate-900">Bank BCA 1234567890</div>
                    <div class="text-slate-600 font-medium">a.n Dimsum Jakarta</div>
                    <div class="pt-2 text-slate-500">
                        Nominal Transfer: <strong class="text-slate-900"><?= e(rupiah($order['total_amount'])) ?></strong>
                    </div>
                </div>
            </div>

            <!-- Current Proof Preview -->
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-semibold text-slate-900">Bukti Transfer Anda</h2>
                    <?php if (!empty($order['payment_proof'])): ?>
                        <a href="/proof.php?order_id=<?= e($order['id']) ?>" target="_blank"
                           class="text-xs text-indigo-600 hover:text-indigo-800 underline font-medium">
                            Buka File &rarr;
                        </a>
                    <?php endif; ?>
                </div>

                <div class="mt-4">
                    <?php if (!empty($order['payment_proof'])): ?>
                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                            <?php if ($isPdf): ?>
                                <iframe src="/proof.php?order_id=<?= e($order['id']) ?>"
                                        class="h-80 w-full" title="Bukti Transfer PDF"></iframe>
                            <?php else: ?>
                                <a href="/proof.php?order_id=<?= e($order['id']) ?>" target="_blank" class="block cursor-zoom-in">
                                    <img src="/proof.php?order_id=<?= e($order['id']) ?>"
                                         alt="Bukti Transfer"
                                         class="max-h-80 w-full object-contain p-2 hover:opacity-95">
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                            Belum ada bukti pembayaran yang diunggah.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

