<?php
$inputClass = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';

$daysIndo   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$time       = strtotime($date);
$dayName    = $daysIndo[(int) date('w', $time)];
$dayNum     = date('j', $time);
$monthName  = $monthsIndo[(int) date('n', $time)];
$year       = date('Y', $time);
$formattedDate = $dayName . ', ' . $dayNum . ' ' . $monthName . ' ' . $year;

$currentMax       = (int) $capacity['max_pcs'];
$currentBooked    = (int) $capacity['booked_pcs'];
$currentRemaining = $currentMax - $currentBooked;
$currentPending   = (int) $capacity['pending_pcs'];
$currentReason    = $capacity['override_reason'] ?? '';
?>
<div class="mx-auto max-w-lg">
    <div class="mb-4">
        <a href="/admin/capacity/" class="text-sm text-slate-500 hover:text-slate-900">
            &larr; Kembali ke daftar kapasitas
        </a>
    </div>

    <h1 class="text-2xl font-semibold tracking-tight"><?= e($heading) ?></h1>
    <p class="mt-1 text-sm text-slate-600">
        Ubah batas plafon kapasitas produksi untuk tanggal yang dipilih.
    </p>

    <!-- Ringkasan Kondisi Saat Ini -->
    <div class="mt-6 rounded-lg border border-slate-200 bg-white p-4 text-sm">
        <div class="border-b border-slate-100 pb-3">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Tanggal Target</span>
            <div class="mt-0.5 font-semibold text-slate-900"><?= e($formattedDate) ?></div>
            <div class="text-xs text-slate-500"><?= e($date) ?></div>
        </div>

        <div class="mt-3 grid grid-cols-4 gap-2 text-center">
            <div class="rounded bg-slate-50 p-2">
                <div class="text-[11px] text-slate-500">Plafon</div>
                <div class="mt-0.5 font-semibold text-slate-900"><?= e($currentMax) ?></div>
            </div>
            <div class="rounded bg-slate-50 p-2">
                <div class="text-[11px] text-slate-500">Terpesan</div>
                <div class="mt-0.5 font-semibold text-slate-700"><?= e($currentBooked) ?></div>
            </div>
            <div class="rounded bg-slate-50 p-2">
                <div class="text-[11px] text-slate-500">Sisa</div>
                <div class="mt-0.5 font-semibold <?= $currentRemaining > 0 ? 'text-emerald-700' : ($currentRemaining === 0 ? 'text-amber-700' : 'text-rose-700') ?>">
                    <?= e($currentRemaining) ?>
                </div>
            </div>
            <div class="rounded bg-slate-50 p-2">
                <div class="text-[11px] text-slate-500">Pending</div>
                <div class="mt-0.5 font-semibold <?= $currentPending > 0 ? 'text-sky-700' : 'text-slate-400' ?>">
                    <?= e($currentPending) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Override -->
    <form method="post" action="<?= e($action) ?>" class="mt-4 space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <?= csrf_field() ?>
        <input type="hidden" name="date" value="<?= e($date) ?>">

        <div>
            <label for="max_pcs" class="block text-sm font-medium text-slate-700">Plafon baru (pcs)</label>
            <input id="max_pcs" name="max_pcs" type="number" min="0" step="1" required
                   value="<?= e(old('max_pcs', (string) $currentMax)) ?>" class="<?= $inputClass ?>">
            <p class="mt-1 text-xs text-slate-500">
                Plafon standar adalah <?= e(DEFAULT_CAPACITY) ?> pcs. Masukkan angka baru untuk menaikkan kapasitas produksi (PRD §4).
            </p>
        </div>

        <div>
            <label for="reason" class="block text-sm font-medium text-slate-700">Alasan override</label>
            <textarea id="reason" name="reason" rows="3" required
                      placeholder="Contoh: Tambahan lembur staf dapur untuk pesanan catering PT ABC"
                      class="<?= $inputClass ?>"><?= e(old('reason', (string) $currentReason)) ?></textarea>
            <p class="mt-1 text-xs text-slate-500">
                Alasan wajib diisi sebagai dokumentasi audit bisnis dan rekam jejak produksi (PRD §4).
            </p>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Simpan Override
            </button>
            <a href="/admin/capacity/" class="text-sm text-slate-600 underline hover:text-slate-900">Batal</a>
        </div>
    </form>
</div>
