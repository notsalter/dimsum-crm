<?php
$daysIndo   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$formattedCalc = null;
if (!empty($lastCalculatedAt)) {
    $timeCalc = strtotime($lastCalculatedAt);
    $formattedCalc = date('j', $timeCalc) . ' ' . $monthsIndo[(int) date('n', $timeCalc)] . ' ' . date('Y H:i', $timeCalc) . ' WIB';
}
?>

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Dashboard Admin & Analitik CRM</h1>
        <p class="mt-1 text-sm text-slate-600">Selamat datang, <?= e(auth_user()['name']) ?>. Monitoring antrean, kapasitas, dan segmentasi RFM.</p>
    </div>

    <!-- Recalculation Trigger (PRD §9) -->
    <form method="post" action="/admin/index.php" class="flex items-center gap-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="recalculate_rfm">
        <div class="text-right">
            <div class="text-xs text-slate-500">Status Segmentasi</div>
            <div class="text-xs font-medium text-slate-700">
                <?= $formattedCalc ? e($formattedCalc) : '<span class="text-amber-600">Belum dihitung</span>' ?>
            </div>
        </div>
        <button type="submit" class="rounded-md bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
            Hitung Ulang Segmentasi
        </button>
    </form>
</div>

<!-- Navigation Shortcut Cards -->
<div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
    <a href="/admin/orders/" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-400">
        <span class="font-medium text-slate-900">Antrean Pesanan</span>
        <span class="mt-1 block text-xs text-slate-500">Verifikasi pembayaran & antrean status.</span>
    </a>
    <a href="/admin/clients/" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-400">
        <span class="font-medium text-slate-900">Daftar Klien</span>
        <span class="mt-1 block text-xs text-slate-500">Direktori akun, segmen RFM & WhatsApp.</span>
    </a>
    <a href="/admin/orders/create.php" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-400">
        <span class="font-medium text-slate-900">Catat Pesanan</span>
        <span class="mt-1 block text-xs text-slate-500">Order offline / telepon untuk klien.</span>
    </a>
    <a href="/admin/products/" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-400">
        <span class="font-medium text-slate-900">Kelola Produk</span>
        <span class="mt-1 block text-xs text-slate-500">Katalog dan konfigurasi BYOB.</span>
    </a>
    <a href="/admin/capacity/" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-400">
        <span class="font-medium text-slate-900">Kapasitas Produksi</span>
        <span class="mt-1 block text-xs text-slate-500">Kuota 60 hari & override harian.</span>
    </a>
    <a href="/admin/interactions/" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-400">
        <span class="font-medium text-slate-900">Log Interaksi</span>
        <span class="mt-1 block text-xs text-slate-500">Catat follow-up, komplain, penawaran.</span>
    </a>
</div>

<!-- Section: Loyalty Tiers Summary (PRD §9.2) -->
<div class="mt-8">
    <h2 class="text-base font-semibold text-slate-900">Distribusi Loyalty Tier (RFM)</h2>
    <p class="text-xs text-slate-500">Segmentasi dihitung berdasarkan frekuensi, recency, dan transaksi selesai (PRD §9.2).</p>

    <div class="mt-3 grid gap-4 sm:grid-cols-3">
        <!-- Gold Card -->
        <div class="rounded-lg border border-amber-200 bg-amber-50/50 p-5">
            <div class="flex items-center justify-between">
                <span class="inline-block rounded border border-amber-300 bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">
                    Tier Gold
                </span>
                <span class="text-2xl font-bold text-amber-900"><?= (int) ($tierCounts['Gold'] ?? 0) ?></span>
            </div>
            <div class="mt-3 text-sm font-semibold text-amber-950">Champions</div>
            <div class="mt-1 text-xs text-amber-800/80">Kriteria: R ≥ 4 dan F ≥ 4. Prioritas konfirmasi & delivery slot.</div>
        </div>

        <!-- Silver Card -->
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <span class="inline-block rounded border border-slate-300 bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">
                    Tier Silver
                </span>
                <span class="text-2xl font-bold text-slate-900"><?= (int) ($tierCounts['Silver'] ?? 0) ?></span>
            </div>
            <div class="mt-3 text-sm font-semibold text-slate-900">Loyal Customers</div>
            <div class="mt-1 text-xs text-slate-500">Kriteria: F ≥ 3, bukan Champions. Penanganan pesanan standar.</div>
        </div>

        <!-- Bronze Card -->
        <div class="rounded-lg border border-orange-200 bg-orange-50/30 p-5">
            <div class="flex items-center justify-between">
                <span class="inline-block rounded border border-orange-200 bg-orange-50 px-2 py-0.5 text-xs font-bold text-orange-800">
                    Tier Bronze
                </span>
                <span class="text-2xl font-bold text-orange-950"><?= (int) ($tierCounts['Bronze'] ?? 0) ?></span>
            </div>
            <div class="mt-3 text-sm font-semibold text-orange-950">New / About to Sleep</div>
            <div class="mt-1 text-xs text-orange-800/80">Kriteria: Semua klien lainnya. Klien baru atau frekuensi rendah.</div>
        </div>
    </div>
</div>

<!-- Section: At-Risk Clients (PRD §9.2 & §8.6) -->
<div class="mt-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-slate-900">
                Klien Berisiko Churn (At-Risk Accounts)
            </h2>
            <p class="text-xs text-slate-500">
                Trigger retensi PRD §9.2: Klien dengan frekuensi tinggi (F ≥ 3) namun sudah lama tidak memesan (R ≤ 2).
            </p>
        </div>
        <span class="inline-block rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
            <?= count($atRiskClients) ?> Akun
        </span>
    </div>

    <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Perusahaan / Klien</th>
                    <th class="px-4 py-3 font-medium">Tier & Segment</th>
                    <th class="px-4 py-3 text-right font-medium">Hari Sejak Order (R)</th>
                    <th class="px-4 py-3 text-right font-medium">Order Selesai (F)</th>
                    <th class="px-4 py-3 text-right font-medium">Total Belanja (M)</th>
                    <th class="px-4 py-3 text-center font-medium">Skor RFM</th>
                    <th class="px-4 py-3 font-medium">Kontak Terakhir</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if ($atRiskClients === []): ?>
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                            Tidak ada klien yang masuk dalam kategori At-Risk saat ini.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($atRiskClients as $client): ?>
                    <tr class="hover:bg-rose-50/30">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900"><?= e($client['business_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= e($client['name']) ?> &middot; <?= e($client['phone'] ?? $client['email']) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-block rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700">
                                <?= e($client['tier_label']) ?> &middot; <?= e($client['segment_label']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-rose-700 font-semibold">
                            <?= e($client['recency_days']) ?> hari lalu
                        </td>
                        <td class="px-4 py-3 text-right text-slate-700">
                            <?= e($client['frequency_count']) ?>x
                        </td>
                        <td class="px-4 py-3 text-right text-slate-900 font-medium">
                            <?= e(rupiah($client['monetary_value'])) ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-block rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800">
                                <?= e($client['rfm_score']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">
                            <?php if (!empty($client['last_interaction_date'])): ?>
                                <?= e(date('d/m/Y', strtotime($client['last_interaction_date']))) ?>
                            <?php else: ?>
                                <span class="text-amber-600">Belum ada kontak</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                            <?php if (!empty($client['phone'])): ?>
                                <?php $followUpMsg = wa_templates($client['name'], $client['business_name'])['follow_up']; ?>
                                <a href="<?= e(wa_link($client['phone'], $followUpMsg)) ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700"
                                   title="Buka WhatsApp dengan pesan follow-up">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    <span>Chat WA</span>
                                </a>
                            <?php endif; ?>
                            <a href="/admin/clients/detail.php?id=<?= e($client['id']) ?>"
                               class="inline-block rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:text-slate-900">
                                Profil 360
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

