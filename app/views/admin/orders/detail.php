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

$itemsSumCents = 0;
foreach ($order['items'] as $item) {
    $parts = explode('.', (string) $item['subtotal'], 2);
    $whole = $parts[0];
    $fraction = $parts[1] ?? '00';
    $itemsSumCents += ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
}
$totalParts = explode('.', (string) $order['total_amount'], 2);
$totalWhole = $totalParts[0];
$totalFraction = $totalParts[1] ?? '00';
$totalCents = ((int) $totalWhole * 100) + (int) str_pad(substr($totalFraction, 0, 2), 2, '0');
$derivedBoxFee = max(0, $totalCents - $itemsSumCents) / 100;
$itemsSum = $itemsSumCents / 100;

$proofExt = !empty($order['payment_proof']) ? strtolower(pathinfo($order['payment_proof'], PATHINFO_EXTENSION)) : '';
$isPdf    = ($proofExt === 'pdf');
?>
<div class="mx-auto max-w-5xl">
    <div class="mb-4">
        <a href="/admin/orders/" class="text-sm text-slate-500 hover:text-slate-900">
            &larr; Kembali ke Antrean Pesanan
        </a>
    </div>

    <!-- Order Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900"><?= e($order['invoice_number']) ?></h1>
                <span class="inline-block rounded border px-2.5 py-0.5 text-xs font-semibold <?= $statusClass ?>">
                    <?= e($order['status']) ?>
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Waktu Pemesanan: <?= e($formattedOrder) ?> &middot; ID Database: #<?= e($order['id']) ?>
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

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Left 7 cols: Details & Items -->
        <div class="space-y-6 lg:col-span-7">
            <!-- Client & Delivery Info Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Client Card -->
                <div class="rounded-lg border border-slate-200 bg-white p-4 text-xs">
                    <span class="font-semibold uppercase tracking-wider text-slate-400">Informasi Klien</span>
                    <div class="mt-2 space-y-1">
                        <div class="text-sm font-semibold text-slate-900"><?= e($order['client_name']) ?></div>
                        <div class="text-slate-600 font-medium"><?= e($order['business_name']) ?></div>
                        <div class="text-slate-500"><?= e($order['client_email']) ?></div>
                        <div class="text-slate-500"><?= e($order['client_phone'] ?? '-') ?></div>
                        <?php if (!empty($order['company_address'])): ?>
                            <div class="mt-2 text-slate-600 border-t border-slate-100 pt-1">
                                <?= e($order['company_address']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Delivery Card -->
                <div class="rounded-lg border border-slate-200 bg-white p-4 text-xs">
                    <span class="font-semibold uppercase tracking-wider text-slate-400">Jadwal & Pengiriman</span>
                    <div class="mt-2 space-y-1">
                        <div class="text-sm font-semibold text-slate-900"><?= e($formattedDeliv) ?></div>
                        <div>
                            <span class="inline-block rounded bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                                Metode: <?= e($order['delivery_method']) ?>
                            </span>
                        </div>
                        <div class="pt-2 text-slate-500">
                            Total Kapasitas: <span class="font-semibold text-slate-800"><?= e($order['total_pcs']) ?> pcs</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes & Status Audit Trail -->
            <?php if (!empty($order['notes']) || !empty($order['verifier_name']) || !empty($order['rejection_reason'])): ?>
                <div class="rounded-lg border border-slate-200 bg-white p-4 text-xs space-y-2">
                    <?php if (!empty($order['notes'])): ?>
                        <div>
                            <span class="font-semibold text-slate-600">Catatan Pemesan:</span>
                            <p class="mt-0.5 text-slate-700"><?= e($order['notes']) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order['verifier_name'])): ?>
                        <div class="border-t border-slate-100 pt-2 text-slate-600">
                            Diverifikasi oleh: <strong><?= e($order['verifier_name']) ?></strong> pada <?= e(date('d/m/Y H:i', strtotime($order['verified_at']))) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order['rejection_reason'])): ?>
                        <div class="border-t border-slate-100 pt-2 text-rose-700">
                            <strong>Alasan Penolakan:</strong> <?= e($order['rejection_reason']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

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

        <!-- Right 5 cols: Actions & Payment Proof Preview -->
        <div class="space-y-6 lg:col-span-5">
            <!-- Action Card: Status Transitions (PRD §5.3 & §8.4) -->
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900 border-b border-slate-100 pb-2">
                    Tindakan Status Pesanan
                </h2>

                <div class="mt-3">
                    <?php if ($order['status'] === 'Menunggu Verifikasi'): ?>
                        <div class="space-y-3">
                            <form method="post" action="/admin/orders/detail.php?id=<?= e($order['id']) ?>"
                                  onsubmit="return confirm('Verifikasi pembayaran pesanan ini? Kuota kapasitas produksi <?= e($order['total_pcs']) ?> pcs akan dikomit untuk tanggal <?= e($order['delivery_date']) ?>.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="verify">
                                <button type="submit" class="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    Verifikasi Pembayaran
                                </button>
                            </form>

                            <div class="border-t border-slate-100 pt-3">
                                <details class="group">
                                    <summary class="flex cursor-pointer items-center justify-between text-xs font-semibold text-rose-700 hover:text-rose-800">
                                        <span>Tolak Pembayaran / Pesanan...</span>
                                        <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </summary>
                                    <form method="post" action="/admin/orders/detail.php?id=<?= e($order['id']) ?>" class="mt-2 space-y-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <div>
                                            <label for="rejection_reason" class="block text-[11px] font-medium text-slate-600">Alasan Penolakan (Wajib)</label>
                                            <textarea id="rejection_reason" name="rejection_reason" rows="3" required
                                                      placeholder="Contoh: Bukti transfer buram, nominal tidak cocok, atau rekening penerima salah..."
                                                      class="mt-1 w-full rounded border border-rose-300 p-2 text-xs text-slate-800 focus:border-rose-500 focus:outline-none"></textarea>
                                        </div>
                                        <button type="submit" class="w-full rounded bg-rose-600 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                                            Konfirmasi Penolakan
                                        </button>
                                    </form>
                                </details>
                            </div>
                        </div>

                    <?php elseif ($order['status'] === 'Diproses'): ?>
                        <div class="space-y-3">
                            <div class="rounded-md border border-sky-200 bg-sky-50 p-2.5 text-xs text-sky-800">
                                Pesanan sedang dalam tahap produksi dapur.
                            </div>

                            <form method="post" action="/admin/orders/detail.php?id=<?= e($order['id']) ?>"
                                  onsubmit="return confirm('Tandai pesanan ini Selesai (sudah dikirim/diterima klien)?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="complete">
                                <button type="submit" class="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                                    Tandai Pesanan Selesai
                                </button>
                            </form>

                            <form method="post" action="/admin/orders/detail.php?id=<?= e($order['id']) ?>"
                                  onsubmit="return confirm('Batalkan pesanan ini? Kuota kapasitas produksi <?= e($order['total_pcs']) ?> pcs akan dikembalikan.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="w-full rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Batalkan Pesanan
                                </button>
                            </form>
                        </div>

                    <?php elseif ($order['status'] === 'Ditolak'): ?>
                        <div class="rounded-md border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                            <div class="font-bold">Status: Pembayaran Ditolak</div>
                            <p class="mt-1 text-slate-700">
                                <strong>Alasan:</strong> <?= e($order['rejection_reason'] ?? 'Bukti tidak valid.') ?>
                            </p>
                            <p class="mt-2 text-[11px] text-slate-500">
                                Menunggu klien mengunggah ulang bukti pembayaran baru melalui portal klien.
                            </p>
                        </div>

                    <?php elseif ($order['status'] === 'Selesai'): ?>
                        <div class="rounded-md border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                            <div class="font-bold">Pesanan Selesai</div>
                            <p class="mt-0.5 text-slate-600">Pesanan telah selesai diproduksi dan dikirim ke klien.</p>
                        </div>

                    <?php elseif ($order['status'] === 'Dibatalkan'): ?>
                        <div class="rounded-md border border-slate-200 bg-slate-100 p-3 text-xs text-slate-700">
                            <div class="font-bold">Pesanan Dibatalkan</div>
                            <p class="mt-0.5 text-slate-500">Kapasitas produksi telah dilepas kembali ke kuota harian.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-semibold text-slate-900">Bukti Pembayaran</h2>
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
                                        class="h-96 w-full" title="Bukti Transfer PDF"></iframe>
                            <?php else: ?>
                                <a href="/proof.php?order_id=<?= e($order['id']) ?>" target="_blank" class="block cursor-zoom-in">
                                    <img src="/proof.php?order_id=<?= e($order['id']) ?>"
                                         alt="Bukti Transfer"
                                         class="max-h-96 w-full object-contain p-2 hover:opacity-95">
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="mt-2 text-center text-[11px] text-slate-400">
                            File disimpan aman di luar direktori web root.
                        </div>
                    <?php else: ?>
                        <div class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500">
                            <svg class="mx-auto h-8 w-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <p class="mt-2">Belum ada bukti pembayaran yang diunggah untuk pesanan ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
