<div class="flex items-center justify-between">
    <h1 class="text-2xl font-semibold tracking-tight">Kelola Produk</h1>
    <a href="/admin/products/create.php"
       class="rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
        Tambah produk
    </a>
</div>

<div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-600">
            <tr>
                <th class="px-4 py-3 font-medium w-16">Foto</th>
                <th class="px-4 py-3 font-medium">Produk</th>
                <th class="px-4 py-3 text-right font-medium">Harga</th>
                <th class="px-4 py-3 text-right font-medium">Pcs / unit</th>
                <th class="px-4 py-3 font-medium">BYOB</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($products === []): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada produk.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($products as $product): ?>
                <tr class="border-b border-slate-100 last:border-0">
                    <td class="px-4 py-3">
                        <?php if (!empty($product['image'])): ?>
                            <img src="/assets/img/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"
                                 class="h-10 w-10 rounded-md object-cover border border-slate-200" loading="lazy">
                        <?php else: ?>
                            <div class="flex h-10 w-10 items-center justify-center rounded-md border border-dashed border-slate-200 bg-slate-50 text-[11px] text-slate-400">
                                -
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-900"><?= e($product['name']) ?></div>
                        <?php if ($product['description'] !== null && $product['description'] !== ''): ?>
                            <div class="text-xs text-slate-500"><?= e($product['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right"><?= e(rupiah($product['price'])) ?></td>
                    <td class="px-4 py-3 text-right"><?= e($product['pcs_per_unit']) ?></td>
                    <td class="px-4 py-3">
                        <?php if ((int) $product['is_customizable'] === 1): ?>
                            <span class="rounded bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700">Ya</span>
                        <?php else: ?>
                            <span class="text-xs text-slate-400">Tidak</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-3">
                            <a href="/admin/products/edit.php?id=<?= e($product['id']) ?>"
                               class="text-slate-600 underline hover:text-slate-900">Ubah</a>
                            <form method="post" action="/admin/products/delete.php"
                                  onsubmit="return confirm('Hapus produk ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                                <button type="submit" class="text-rose-600 underline hover:text-rose-700">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="mt-4 flex items-center justify-between text-sm">
    <span class="text-slate-500">
        Halaman <?= e($pager['page']) ?> dari <?= e($pager['pages']) ?> &middot; <?= e($pager['total']) ?> produk
    </span>

    <?php if ($pager['pages'] > 1): ?>
        <div class="flex gap-2">
            <?php if ($pager['page'] > 1): ?>
                <a href="?page=<?= e($pager['page'] - 1) ?>"
                   class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Sebelumnya</a>
            <?php endif; ?>
            <?php if ($pager['page'] < $pager['pages']): ?>
                <a href="?page=<?= e($pager['page'] + 1) ?>"
                   class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Berikutnya</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
