<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Katalog</h1>
        <p class="mt-1 text-sm text-slate-600">Harga belum termasuk biaya kirim.</p>
    </div>
    <a href="/klien/checkout.php" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
        Mulai Pesan BYOB &rarr;
    </a>
</div>

<div class="mt-6 grid gap-4 sm:grid-cols-2">
    <?php if ($products === []): ?>
        <p class="text-slate-500">Katalog belum tersedia.</p>
    <?php endif; ?>

    <?php foreach ($products as $product): ?>
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="font-medium text-slate-900"><?= e($product['name']) ?></h2>
                <span class="whitespace-nowrap font-semibold text-slate-900"><?= e(rupiah($product['price'])) ?></span>
            </div>

            <?php if ($product['description'] !== null && $product['description'] !== ''): ?>
                <p class="mt-1 text-sm text-slate-600"><?= e($product['description']) ?></p>
            <?php endif; ?>

            <p class="mt-3 text-xs text-slate-500">
                <?= e($product['pcs_per_unit']) ?> pcs per unit
                <?php if ((int) $product['is_customizable'] === 1): ?>
                    &middot; dapat dirangkai sendiri
                <?php endif; ?>
            </p>
        </div>
    <?php endforeach; ?>
</div>
