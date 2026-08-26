<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Kapasitas Produksi</h1>
        <p class="mt-1 text-sm text-slate-600">
            Monitoring kuota produksi 60 hari ke depan (standar <?= e(DEFAULT_CAPACITY) ?> pcs/hari) dan antrean verifikasi pesanan.
        </p>
    </div>
    <div class="text-right text-xs text-slate-500">
        Default plafon: <span class="font-medium text-slate-700"><?= e(DEFAULT_CAPACITY) ?> pcs/hari</span>
    </div>
</div>

<div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-600">
            <tr>
                <th class="px-4 py-3 font-medium">Tanggal</th>
                <th class="px-4 py-3 text-right font-medium">Plafon</th>
                <th class="px-4 py-3 text-right font-medium">Terpesan</th>
                <th class="px-4 py-3 text-right font-medium">Sisa</th>
                <th class="px-4 py-3 text-right font-medium">Pending</th>
                <th class="px-4 py-3 font-medium">Catatan Override</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($capacities === []): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada data kapasitas.</td>
                </tr>
            <?php endif; ?>

            <?php
            $daysIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $monthsIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $today = date('Y-m-d');
            ?>

            <?php foreach ($capacities as $row): ?>
                <?php
                $rawDate   = $row['capacity_date'];
                $time      = strtotime($rawDate);
                $dayName   = $daysIndo[(int) date('w', $time)];
                $dayNum    = date('j', $time);
                $monthName = $monthsIndo[(int) date('n', $time)];
                $year      = date('Y', $time);
                $formattedDate = $dayName . ', ' . $dayNum . ' ' . $monthName . ' ' . $year;

                $maxPcs     = (int) $row['max_pcs'];
                $bookedPcs  = (int) $row['booked_pcs'];
                $remaining  = $maxPcs - $bookedPcs;
                $pendingPcs = (int) $row['pending_pcs'];
                $hasOverride = !empty($row['override_reason']) || $maxPcs !== DEFAULT_CAPACITY;
                $isToday    = ($rawDate === $today);
                ?>
                <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50 <?= $isToday ? 'bg-amber-50/40' : '' ?>">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-slate-900"><?= e($formattedDate) ?></span>
                            <?php if ($isToday): ?>
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">HARI INI</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-xs text-slate-400"><?= e($rawDate) ?></div>
                    </td>
                    <td class="px-4 py-3 text-right font-medium text-slate-900">
                        <?= e($maxPcs) ?> pcs
                        <?php if ($maxPcs !== DEFAULT_CAPACITY): ?>
                            <span class="block text-[11px] font-normal text-indigo-600">
                                <?= $maxPcs > DEFAULT_CAPACITY ? '+' : '' ?><?= e($maxPcs - DEFAULT_CAPACITY) ?> dari std
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right text-slate-700">
                        <?= e($bookedPcs) ?> pcs
                    </td>
                    <td class="px-4 py-3 text-right">
                        <?php if ($remaining > 0): ?>
                            <span class="font-semibold text-emerald-700"><?= e($remaining) ?> pcs</span>
                        <?php elseif ($remaining === 0): ?>
                            <span class="inline-block rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                0 pcs (Penuh)
                            </span>
                        <?php else: ?>
                            <span class="inline-block rounded bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-800">
                                <?= e($remaining) ?> pcs (Overbook)
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <?php if ($pendingPcs > 0): ?>
                            <span class="inline-block rounded bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-700">
                                <?= e($pendingPcs) ?> pcs
                            </span>
                            <?php if ($pendingPcs > $remaining && $remaining > 0): ?>
                                <span class="block text-[10px] text-amber-600" title="Antrean verifikasi melebihi sisa kapasitas">
                                    melebihi sisa
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-xs text-slate-400">0 pcs</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <?php if (!empty($row['override_reason'])): ?>
                            <div class="text-xs text-slate-700" title="<?= e($row['override_reason']) ?>">
                                <?= e($row['override_reason']) ?>
                            </div>
                        <?php else: ?>
                            <span class="text-xs text-slate-400">&mdash;</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="/admin/capacity/override.php?date=<?= e($rawDate) ?>"
                           class="inline-block rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                            Override
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
