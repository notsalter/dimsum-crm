<?php
$typeLabels = [
    'follow_up' => 'Follow-up',
    'komplain' => 'Komplain',
    'penawaran' => 'Penawaran',
    'lainnya' => 'Lainnya',
];
?>
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold">Log Interaksi Klien</h1>
        <p class="mt-1 text-sm text-slate-600">Riwayat kontak yang dicatat oleh admin.</p>
    </div>
    <a href="/admin/interactions/create.php" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">Catat Interaksi</a>
</div>

<form method="get" class="mt-6 flex flex-wrap items-end gap-3 border-y border-slate-200 py-4 text-sm">
    <div>
        <label for="user_id" class="block text-xs font-medium text-slate-600">Klien</label>
        <select id="user_id" name="user_id" class="mt-1 rounded-md border border-slate-300 px-3 py-2">
            <option value="">Semua klien</option>
            <?php foreach ($clients as $client): ?>
                <option value="<?= e($client['id']) ?>" <?= (int) $filters['user_id'] === (int) $client['id'] ? 'selected' : '' ?>>
                    <?= e($client['business_name']) ?> - <?= e($client['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="interaction_type" class="block text-xs font-medium text-slate-600">Jenis</label>
        <select id="interaction_type" name="interaction_type" class="mt-1 rounded-md border border-slate-300 px-3 py-2">
            <option value="">Semua jenis</option>
            <?php foreach ($typeLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['interaction_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="rounded-md border border-slate-300 px-3 py-2">Filter</button>
</form>

<div class="mt-5 overflow-x-auto border border-slate-200 bg-white">
    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-600">
            <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Klien</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Catatan</th><th class="px-4 py-3">Admin</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($interactions === []): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada interaksi.</td></tr>
            <?php endif; ?>
            <?php foreach ($interactions as $interaction): ?>
                <tr>
                    <td class="whitespace-nowrap px-4 py-3"><?= e(date('d/m/Y H:i', strtotime($interaction['interaction_date']))) ?></td>
                    <td class="px-4 py-3"><div class="font-medium"><?= e($interaction['business_name']) ?></div><div class="text-xs text-slate-500"><?= e($interaction['client_name']) ?></div></td>
                    <td class="px-4 py-3"><?= e($typeLabels[$interaction['interaction_type']]) ?></td>
                    <td class="max-w-md whitespace-pre-wrap px-4 py-3 text-slate-700"><?= e($interaction['notes']) ?></td>
                    <td class="px-4 py-3"><?= e($interaction['admin_name']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($pager['pages'] > 1): ?>
    <div class="mt-4 flex justify-end gap-2 text-sm">
        <?php $query = array_filter($filters); ?>
        <?php if ($pager['page'] > 1): ?><a class="rounded border px-3 py-1.5" href="?<?= e(http_build_query($query + ['page' => $pager['page'] - 1])) ?>">Sebelumnya</a><?php endif; ?>
        <?php if ($pager['page'] < $pager['pages']): ?><a class="rounded border px-3 py-1.5" href="?<?= e(http_build_query($query + ['page' => $pager['page'] + 1])) ?>">Berikutnya</a><?php endif; ?>
    </div>
<?php endif; ?>
