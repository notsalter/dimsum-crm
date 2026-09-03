<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Katalog</h1>
        <p class="mt-1 text-sm text-slate-600">Harga belum termasuk biaya kirim.</p>
    </div>
    <a href="/klien/checkout.php" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
        Mulai Pesan BYOB
    </a>
</div>

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <?php if ($products === []): ?>
        <p class="text-slate-500">Katalog belum tersedia.</p>
    <?php endif; ?>

    <?php foreach ($products as $product): ?>
        <div class="flex flex-col justify-between overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <?php if (!empty($product['image'])): ?>
                <div class="h-44 w-full overflow-hidden bg-slate-100">
                    <img src="/assets/img/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"
                         class="h-full w-full object-cover" loading="lazy">
                </div>
            <?php endif; ?>

            <div class="flex flex-1 flex-col justify-between p-5">
                <div>
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 class="font-medium text-slate-900"><?= e($product['name']) ?></h2>
                        <span class="whitespace-nowrap font-semibold text-slate-900"><?= e(rupiah($product['price'])) ?></span>
                    </div>

                    <?php if ($product['description'] !== null && $product['description'] !== ''): ?>
                        <p class="mt-1 text-sm text-slate-600"><?= e($product['description']) ?></p>
                    <?php endif; ?>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    <?= e($product['pcs_per_unit']) ?> pcs per unit
                    <?php if ((int) $product['is_customizable'] === 1): ?>
                        &middot; dapat dirangkai sendiri
                    <?php endif; ?>
                </p>
            </div>
        </div>
    <?php endforeach; ?>
</div>
