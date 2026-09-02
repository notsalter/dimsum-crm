<?php
$tierBadges = [
    'Gold'   => 'bg-amber-100 text-amber-800 border-amber-300',
    'Silver' => 'bg-slate-100 text-slate-700 border-slate-300',
    'Bronze' => 'bg-orange-50 text-orange-800 border-orange-200',
];
?>

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Daftar Akun Klien</h1>
        <p class="mt-1 text-sm text-slate-600">Direktori seluruh akun klien korporat, segmen loyalitas RFM, dan riwayat belanja.</p>
    </div>
    <div>
        <a href="/admin/interactions/create.php" class="inline-flex items-center gap-1.5 rounded-md bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800 shadow-sm">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            <span>Catat Interaksi Klien</span>
        </a>
    </div>
</div>

<!-- Filters Bar -->
<div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
    <form method="get" action="/admin/clients/" class="flex flex-wrap items-end gap-3 text-sm">
        <div class="min-w-[220px] flex-1">
            <label for="search" class="block text-xs font-medium text-slate-600">Pencarian</label>
            <input type="text" id="search" name="search"
                   value="<?= e($filters['search']) ?>"
                   placeholder="Cari nama PIC, perusahaan, email, telp..."
                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label for="tier" class="block text-xs font-medium text-slate-600">Tier RFM</label>
            <select id="tier" name="tier" class="mt-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                <option value="">Semua Tier</option>
                <option value="Gold" <?= $filters['tier'] === 'Gold' ? 'selected' : '' ?>>Gold (Champions)</option>
                <option value="Silver" <?= $filters['tier'] === 'Silver' ? 'selected' : '' ?>>Silver (Loyal)</option>
                <option value="Bronze" <?= $filters['tier'] === 'Bronze' ? 'selected' : '' ?>>Bronze</option>
            </select>
        </div>

        <div>
            <label for="is_at_risk" class="block text-xs font-medium text-slate-600">Status At-Risk</label>
            <select id="is_at_risk" name="is_at_risk" class="mt-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                <option value="">Semua Akun</option>
                <option value="1" <?= $filters['is_at_risk'] === '1' ? 'selected' : '' ?>>Hanya At-Risk (Churn)</option>
                <option value="0" <?= $filters['is_at_risk'] === '0' ? 'selected' : '' ?>>Aktif / Aman</option>
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-slate-900 px-3.5 py-1.5 font-medium text-white hover:bg-slate-800">
                Filter
            </button>
            <?php if (!empty($filters['search']) || !empty($filters['tier']) || $filters['is_at_risk'] !== ''): ?>
                <a href="/admin/clients/" class="rounded-md border border-slate-300 px-3 py-1.5 text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Clients Table -->
<div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-600">
            <tr>
                <th class="px-4 py-3 font-medium">Perusahaan & PIC</th>
                <th class="px-4 py-3 font-medium">Kontak & WhatsApp</th>
                <th class="px-4 py-3 font-medium">Tier & Segmen RFM</th>
                <th class="px-4 py-3 text-center font-medium">Pesanan</th>
                <th class="px-4 py-3 text-right font-medium">Total Belanja</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($clients === []): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                        Tidak ada data klien yang cocok dengan kriteria pencarian.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($clients as $c): ?>
                <?php
                $tierClass = $tierBadges[$c['tier_label'] ?? 'Bronze'] ?? $tierBadges['Bronze'];
                $waNumber  = format_wa_number($c['phone'] ?? null);
                ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="font-semibold text-slate-900"><?= e($c['business_name']) ?></span>
                            <?php if (!empty($c['is_unclaimed'])): ?>
                                <span class="inline-block rounded border border-amber-300 bg-amber-50 px-1.5 py-0.2 text-[10px] font-semibold text-amber-700" title="Akun dibuat admin via order manual/telepon, belum diklaim klien">
                                    Belum Diklaim
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="text-xs text-slate-500">
                            PIC: <span class="font-medium text-slate-700"><?= e($c['name']) ?></span>
                        </div>
                        <?php if (!empty($c['company_address'])): ?>
                            <div class="mt-0.5 text-xs text-slate-500 truncate max-w-xs" title="<?= e($c['company_address']) ?>">
                                <span class="text-slate-400">Alamat:</span> <?= e($c['company_address']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-xs text-slate-700"><?= e($c['email']) ?></div>
                        <div class="mt-1 flex items-center gap-1.5">
                            <span class="text-xs text-slate-500"><?= e($c['phone'] ?: '-') ?></span>
                            <?php if ($waNumber): ?>
                                <a href="<?= e(wa_link($c['phone'], 'Halo ' . $c['name'] . ', salam dari Dimsum Jakarta.')) ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-700 border border-emerald-200 hover:bg-emerald-100"
                                   title="Buka WhatsApp">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    <span>WA</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-block rounded border px-2 py-0.5 text-xs font-semibold <?= $tierClass ?>">
                                <?= e($c['tier_label']) ?>
                            </span>
                            <?php if (!empty($c['is_at_risk'])): ?>
                                <span class="inline-block rounded border border-rose-300 bg-rose-50 px-1.5 py-0.5 text-[11px] font-bold text-rose-700" title="At-Risk Client: Tidak ada pesanan > 60 hari">
                                    At-Risk
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="mt-1 text-xs text-slate-500">
                            <?= e($c['segment_label']) ?>
                            <?php if (!empty($c['rfm_score'])): ?>
                                &middot; <span class="text-[11px] text-slate-400 font-mono">RFM <?= e($c['rfm_score']) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-center text-xs font-medium text-slate-700">
                        <?= e($c['total_orders']) ?>x order
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="font-semibold text-slate-900"><?= e(rupiah($c['total_spent'])) ?></div>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="/admin/clients/detail.php?id=<?= e($c['id']) ?>"
                           class="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900 shadow-sm">
                            <span>Profil 360</span> &rarr;
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="mt-4 text-xs text-slate-500">
    Total <?= count($clients) ?> akun klien terdaftar.
</div>
