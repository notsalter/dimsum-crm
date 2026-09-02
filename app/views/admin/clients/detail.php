<?php
$tierBadges = [
    'Gold'   => 'bg-amber-100 text-amber-900 border-amber-300',
    'Silver' => 'bg-slate-100 text-slate-800 border-slate-300',
    'Bronze' => 'bg-orange-50 text-orange-900 border-orange-200',
];

$statusBadges = [
    'Menunggu Verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200',
    'Diproses'            => 'bg-sky-50 text-sky-800 border-sky-200',
    'Selesai'             => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'Ditolak'             => 'bg-rose-50 text-rose-800 border-rose-200',
    'Dibatalkan'          => 'bg-slate-100 text-slate-700 border-slate-200',
];

$typeLabels = [
    'follow_up' => 'Follow-up',
    'komplain'  => 'Komplain',
    'penawaran' => 'Penawaran',
    'lainnya'   => 'Lainnya',
];

$tierClass = $tierBadges[$client['tier_label']] ?? $tierBadges['Bronze'];
?>

<div class="mb-4 flex items-center justify-between">
    <a href="/admin/" class="text-sm font-medium text-slate-500 hover:text-slate-900">&larr; Kembali ke Dashboard Admin</a>
    <a href="/admin/interactions/" class="text-sm font-medium text-slate-500 hover:text-slate-900">Semua Log Interaksi &rarr;</a>
</div>

<!-- Header Card: Client 360 Title & Badges -->
<div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900"><?= e($client['business_name']) ?></h1>
                <span class="inline-block rounded border px-2.5 py-0.5 text-xs font-bold <?= $tierClass ?>">
                    Tier <?= e($client['tier_label']) ?>
                </span>
                <span class="inline-block rounded border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                    <?= e($client['segment_label']) ?>
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600">PIC: <span class="font-medium text-slate-900"><?= e($client['name']) ?></span> &middot; Terdaftar sejak <?= e(date('d/m/Y', strtotime($client['registered_at']))) ?></p>
        </div>

        <div class="flex items-center gap-2">
            <span class="rounded bg-slate-100 px-3 py-1.5 font-mono text-sm font-bold text-slate-800" title="Skor RFM (R/F/M)">
                RFM: <?= e($client['rfm_score']) ?>
            </span>
        </div>
    </div>

    <!-- At-Risk Banner (PRD §9.2 & §8.6) -->
    <?php if (!empty($client['is_at_risk'])): ?>
        <div class="mt-4 rounded-md border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <div class="flex items-start gap-2.5">
                <svg class="h-5 w-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>
                    <span class="font-bold">Akun Berisiko (At-Risk Trigger PRD §9.2):</span>
                    Klien memiliki frekuensi repeat order tinggi (<?= e($client['frequency_count']) ?> order selesai), namun sudah <?= e($client['recency_days']) ?> hari tidak melakukan pemesanan (Recency skor <?= e($client['rfm_score'][0]) ?> ≤ 2).
                    Gunakan formulir di bawah untuk mencatat follow-up atau penawaran retensi.
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Grid: Client Profile & RFM Dimensions -->
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <!-- Profile Info Card -->
    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Profil Klien</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div>
                <dt class="text-xs text-slate-500">Nama Perusahaan / Bisnis</dt>
                <dd class="font-medium text-slate-900"><?= e($client['business_name']) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Nama Kontak (PIC)</dt>
                <dd class="font-medium text-slate-900"><?= e($client['name']) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Email</dt>
                <dd class="font-medium text-slate-900"><?= e($client['email']) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Telepon / WhatsApp</dt>
                <dd class="mt-0.5 flex items-center gap-2 font-medium text-slate-900">
                    <span><?= e($client['phone'] ?? '-') ?></span>
                    <?php if (!empty($client['phone'])): ?>
                        <a href="<?= e(wa_link($client['phone'])) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-200"
                           title="Buka chat WhatsApp">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            <span>Chat WA</span>
                        </a>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Alamat Pengiriman / Kantor</dt>
                <dd class="font-medium text-slate-900"><?= nl2br(e($client['company_address'] ?? '-')) ?></dd>
            </div>
        </dl>
    </div>

    <!-- RFM Metric Breakdown -->
    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Rincian Metrik RFM (PRD §9.1)</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <div class="rounded border border-slate-100 bg-slate-50 p-3">
                <div class="text-xs text-slate-500">Recency (R)</div>
                <div class="mt-1 text-lg font-bold text-slate-900">
                    <?= $client['recency_days'] !== null ? e($client['recency_days']) . ' hari' : '-' ?>
                </div>
                <div class="mt-0.5 text-xs text-slate-600">Skor R: <span class="font-bold"><?= e($client['rfm_score'][0]) ?></span> / 5</div>
            </div>
            <div class="rounded border border-slate-100 bg-slate-50 p-3">
                <div class="text-xs text-slate-500">Frequency (F)</div>
                <div class="mt-1 text-lg font-bold text-slate-900">
                    <?= e($client['frequency_count']) ?> order
                </div>
                <div class="mt-0.5 text-xs text-slate-600">Skor F: <span class="font-bold"><?= e($client['rfm_score'][1]) ?></span> / 5</div>
            </div>
            <div class="rounded border border-slate-100 bg-slate-50 p-3">
                <div class="text-xs text-slate-500">Monetary (M)</div>
                <div class="mt-1 text-lg font-bold text-slate-900">
                    <?= e(rupiah($client['monetary_value'])) ?>
                </div>
                <div class="mt-0.5 text-xs text-slate-600">Skor M: <span class="font-bold"><?= e($client['rfm_score'][2]) ?></span> / 5</div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
            <div>Tier: <span class="font-semibold text-slate-900"><?= e($client['tier_label']) ?></span> &middot; Segment: <span class="font-semibold text-slate-900"><?= e($client['segment_label']) ?></span></div>
            <div>Dihitung: <?= $client['calculated_at'] ? e(date('d/m/Y H:i', strtotime($client['calculated_at']))) : 'Belum dihitung' ?></div>
        </div>
    </div>
</div>

<!-- Section: Interaction Logging & History (PRD §8.6) -->
<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <!-- Log Interaction Form -->
    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Catat Interaksi</h2>
        <p class="mt-0.5 text-xs text-slate-500">Catat follow-up, keluhan, atau penawaran khusus.</p>

        <form method="post" action="/admin/clients/detail.php?id=<?= e($client['id']) ?>" class="mt-4 space-y-3" id="interactionForm">
            <?= csrf_field() ?>
            <div>
                <label for="interaction_type" class="block text-xs font-medium text-slate-700">Jenis Interaksi</label>
                <select id="interaction_type" name="interaction_type" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                    <?php foreach ($typeLabels as $value => $label): ?>
                        <option value="<?= e($value) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- WhatsApp Quick Action & Editable Template Box -->
            <?php if (!empty($client['phone'])): ?>
                <div class="rounded-md border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
                    <div class="flex items-center justify-between">
                        <label for="waMessageText" class="font-semibold text-emerald-900 flex items-center gap-1.5 cursor-pointer">
                            <svg class="h-4 w-4 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>Pesan WhatsApp (Dapat Diedit)</span>
                        </label>
                        <a id="waDirectBtn" href="#" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                           title="Buka WhatsApp dengan pesan di bawah ini">
                            <span>Buka WA</span>
                        </a>
                    </div>
                    
                    <textarea id="waMessageText" rows="3"
                              class="mt-2 w-full rounded border border-emerald-300 bg-white p-2.5 text-xs text-slate-800 focus:border-emerald-500 focus:outline-none leading-relaxed"
                              placeholder="Ketik atau sesuaikan pesan WhatsApp di sini..."></textarea>

                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>Penerima: <strong class="text-slate-800"><?= e($client['phone']) ?></strong></span>
                        <div class="flex items-center gap-2">
                            <button type="button" id="resetTemplateBtn" class="text-slate-500 underline hover:text-slate-700" title="Kembalikan pesan ke template bawaan">
                                Reset Template
                            </button>
                            <span class="text-slate-300">|</span>
                            <button type="button" id="useTemplateBtn" class="text-emerald-700 font-semibold underline hover:text-emerald-900">
                                Salin ke Catatan &darr;
                            </button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="rounded-md border border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-500">
                    ℹ️ Nomor telepon belum dicantumkan di akun klien ini.
                </div>
            <?php endif; ?>

            <div>
                <label for="notes" class="block text-xs font-medium text-slate-700">Catatan Kontak</label>
                <textarea id="notes" name="notes" rows="4" required placeholder="Hasil komunikasi, keluhan, atau respons penawaran..." class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none"></textarea>
            </div>
            <button type="submit" class="w-full rounded-md bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Simpan Interaksi
            </button>
        </form>
    </div>

    <!-- Interaction History List -->
    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
        <h2 class="text-base font-semibold text-slate-900">Riwayat Kontak & Interaksi</h2>
        <p class="mt-0.5 text-xs text-slate-500">Semua catatan interaksi admin dengan klien ini (PRD §8.6).</p>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Waktu</th>
                        <th class="px-3 py-2">Jenis</th>
                        <th class="px-3 py-2">Catatan</th>
                        <th class="px-3 py-2">Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($client['interactions'] === []): ?>
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-xs text-slate-500">
                                Belum ada interaksi yang dicatat untuk klien ini.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($client['interactions'] as $int): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-3 py-2.5 text-xs text-slate-500">
                                <?= e(date('d/m/Y H:i', strtotime($int['interaction_date']))) ?>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-800">
                                    <?= e($typeLabels[$int['interaction_type']] ?? $int['interaction_type']) ?>
                                </span>
                            </td>
                            <td class="max-w-xs whitespace-pre-wrap px-3 py-2.5 text-xs text-slate-700">
                                <?= e($int['notes']) ?>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-xs text-slate-500">
                                <?= e($int['admin_name']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Section: Order History -->
<div class="mt-8 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Riwayat Pesanan</h2>
            <p class="text-xs text-slate-500">Daftar seluruh pesanan katering dan korporat oleh klien ini.</p>
        </div>
        <span class="text-xs text-slate-500">Total <?= count($client['orders']) ?> pesanan</span>
    </div>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Invoice</th>
                    <th class="px-4 py-2.5">Tgl Order</th>
                    <th class="px-4 py-2.5">Tgl Kirim & Metode</th>
                    <th class="px-4 py-2.5 text-right">Pcs</th>
                    <th class="px-4 py-2.5 text-right">Total Tagihan</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if ($client['orders'] === []): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">
                            Klien belum memiliki riwayat pesanan.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($client['orders'] as $ord): ?>
                    <?php $statusClass = $statusBadges[$ord['status']] ?? 'bg-slate-50 text-slate-700 border-slate-200'; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-semibold text-slate-900">
                            <?= e($ord['invoice_number']) ?>
                        </td>
                        <td class="px-4 py-2.5 text-xs text-slate-500">
                            <?= e(date('d/m/Y H:i', strtotime($ord['order_date']))) ?>
                        </td>
                        <td class="px-4 py-2.5 text-xs text-slate-700">
                            <?= e(date('d/m/Y', strtotime($ord['delivery_date']))) ?>
                            <span class="ml-1 inline-block rounded bg-slate-100 px-1 py-0.5 text-[10px] text-slate-600">
                                <?= e($ord['delivery_method']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-right text-xs font-medium text-slate-700">
                            <?= e($ord['total_pcs']) ?> pcs
                        </td>
                        <td class="px-4 py-2.5 text-right text-xs font-semibold text-slate-900">
                            <?= e(rupiah($ord['total_amount'])) ?>
                        </td>
                        <td class="px-4 py-2.5">
                            <span class="inline-block rounded border px-2 py-0.5 text-xs font-semibold <?= $statusClass ?>">
                                <?= e($ord['status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            <a href="/admin/orders/detail.php?id=<?= e($ord['id']) ?>" class="inline-block rounded border border-slate-300 bg-white px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Detail &rarr;
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const waTemplates = <?= json_encode(wa_templates($client['name'], $client['business_name']), JSON_UNESCAPED_UNICODE) ?>;
    const clientPhone = <?= json_encode(format_wa_number($client['phone'])) ?>;
    const typeSelect = document.getElementById('interaction_type');
    const waMessageText = document.getElementById('waMessageText');
    const waDirectBtn = document.getElementById('waDirectBtn');
    const resetTemplateBtn = document.getElementById('resetTemplateBtn');
    const useTemplateBtn = document.getElementById('useTemplateBtn');
    const notesArea = document.getElementById('notes');

    function syncWaLink() {
        if (!waDirectBtn) return;
        const currentText = waMessageText ? waMessageText.value : '';
        if (clientPhone) {
            waDirectBtn.href = 'https://wa.me/' + clientPhone + '?text=' + encodeURIComponent(currentText);
            waDirectBtn.classList.remove('opacity-50', 'pointer-events-none');
        } else {
            waDirectBtn.href = '#';
            waDirectBtn.classList.add('opacity-50', 'pointer-events-none');
        }
    }

    function applyTemplate() {
        const selectedType = typeSelect ? typeSelect.value : 'follow_up';
        const template = waTemplates[selectedType] || waTemplates['follow_up'] || '';
        if (waMessageText) {
            waMessageText.value = template;
        }
        syncWaLink();
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', applyTemplate);
        applyTemplate();
    }

    // Real-time link update whenever admin edits the prefilled textbox
    if (waMessageText) {
        waMessageText.addEventListener('input', syncWaLink);
    }

    if (resetTemplateBtn) {
        resetTemplateBtn.addEventListener('click', applyTemplate);
    }

    if (useTemplateBtn && notesArea) {
        useTemplateBtn.addEventListener('click', function () {
            const textToCopy = waMessageText ? waMessageText.value : '';
            notesArea.value = textToCopy;
            notesArea.focus();
        });
    }

    if (waDirectBtn && notesArea) {
        waDirectBtn.addEventListener('click', function () {
            if (notesArea.value.trim() === '') {
                const textToCopy = waMessageText ? waMessageText.value : '';
                notesArea.value = '[WhatsApp Dikirim]\n' + textToCopy;
            }
        });
    }
});
</script>


