<?php
$inputClass = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';

// old() wins over the stored row so a rejected edit redisplays what the admin
// typed, not what is still in the database.
$isCustomizable = old('is_customizable', (string) ($product['is_customizable'] ?? '0')) === '1';
?>
<div class="mx-auto max-w-lg">
    <h1 class="text-2xl font-semibold tracking-tight"><?= e($heading) ?></h1>

    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <?= csrf_field() ?>
        <?php if ($product !== null): ?>
            <input type="hidden" name="id" value="<?= e($product['id']) ?>">
        <?php endif; ?>

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama produk</label>
            <input id="name" name="name" type="text" maxlength="150" required
                   value="<?= e(old('name', $product['name'] ?? '')) ?>" class="<?= $inputClass ?>">
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">
                Deskripsi <span class="font-normal text-slate-400">(opsional)</span>
            </label>
            <textarea id="description" name="description" rows="2"
                      class="<?= $inputClass ?>"><?= e(old('description', $product['description'] ?? '')) ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Foto produk</label>
            <?php if (!empty($product['image'])): ?>
                <div class="mt-2 flex items-center gap-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <img src="/assets/img/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"
                         class="h-20 w-20 rounded-md object-cover border border-slate-300">
                    <div class="space-y-1 text-xs">
                        <div class="font-medium text-slate-800"><?= e($product['image']) ?></div>
                        <label class="inline-flex items-center gap-2 text-rose-700 cursor-pointer pt-1">
                            <input type="checkbox" name="delete_image" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>Hapus foto saat ini</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>

            <div class="mt-2">
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-800 hover:file:bg-slate-200 cursor-pointer">
                <p class="mt-1 text-[11px] text-slate-500">Format: JPG, PNG, atau WebP. Maksimal 2 MB. <?= !empty($product['image']) ? 'Pilih file baru untuk mengganti.' : '' ?></p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="price" class="block text-sm font-medium text-slate-700">Harga (IDR)</label>
                <input id="price" name="price" type="number" step="0.01" min="0" required
                       value="<?= e(old('price', $product['price'] ?? '')) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label for="pcs_per_unit" class="block text-sm font-medium text-slate-700">Pcs per unit</label>
                <input id="pcs_per_unit" name="pcs_per_unit" type="number" min="1" step="1" required
                       value="<?= e(old('pcs_per_unit', $product['pcs_per_unit'] ?? '')) ?>" class="<?= $inputClass ?>">
            </div>
        </div>

        <label class="flex items-start gap-3">
            <input name="is_customizable" type="checkbox" value="1" <?= $isCustomizable ? 'checked' : '' ?>
                   class="mt-0.5 rounded border-slate-300">
            <span class="text-sm">
                <span class="font-medium text-slate-700">Komponen BYOB</span>
                <span class="block text-xs text-slate-500">
                    Dijual per pieces dan dapat dirangkai klien sendiri (PRD §3.3).
                </span>
            </span>
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Simpan
            </button>
            <a href="/admin/products/" class="text-sm text-slate-600 underline hover:text-slate-900">Batal</a>
        </div>
    </form>
</div>
