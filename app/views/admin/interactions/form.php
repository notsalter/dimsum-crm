<div class="mx-auto max-w-xl">
    <a href="/admin/interactions/" class="text-sm text-slate-500">&larr; Kembali ke log</a>
    <h1 class="mt-4 text-2xl font-semibold">Catat Interaksi Klien</h1>
    <form method="post" class="mt-6 space-y-4 border border-slate-200 bg-white p-6">
        <?= csrf_field() ?>
        <div>
            <label for="user_id" class="block text-sm font-medium">Klien</label>
            <select id="user_id" name="user_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                <option value="">-- Pilih klien --</option>
                <?php foreach ($clients as $client): ?>
                    <?php
                    $isSelected = old('user_id') !== null
                        ? old('user_id') === (string) $client['id']
                        : (!empty($selectedUserId) && (int) $selectedUserId === (int) $client['id']);
                    ?>
                    <option value="<?= e($client['id']) ?>" <?= $isSelected ? 'selected' : '' ?>><?= e($client['business_name']) ?> - <?= e($client['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="interaction_type" class="block text-sm font-medium">Jenis interaksi</label>
            <select id="interaction_type" name="interaction_type" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                <?php foreach (['follow_up' => 'Follow-up', 'komplain' => 'Komplain', 'penawaran' => 'Penawaran', 'lainnya' => 'Lainnya'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= old('interaction_type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="notes" class="block text-sm font-medium">Catatan</label>
            <textarea id="notes" name="notes" rows="5" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"><?= e(old('notes')) ?></textarea>
        </div>
        <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">Simpan Interaksi</button>
    </form>
</div>
