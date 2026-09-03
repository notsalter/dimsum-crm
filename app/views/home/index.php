<!-- Hero Section -->
<div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-12" style="background-image: url('/assets/img/hero-bg.jpg'); background-size: cover; background-position: center right;">
    <!-- Gentle ambient overlay for maximum readability and natural blending -->
    <div class="absolute inset-0 bg-gradient-to-r from-white via-white/90 to-white/35 pointer-events-none"></div>

    <div class="relative z-10 max-w-2xl">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50/90 px-3 py-1 text-xs font-semibold text-amber-900 shadow-sm">
            Katering Dimsum Halal & Higienis untuk Korporat & Acara Kantor
        </span>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
            Katering Dimsum Premium untuk Acara & Kantor Anda
        </h1>
        <p class="mt-4 text-base leading-relaxed text-slate-700">
            Sajikan hidangan dimsum hangat dan lezat untuk rapat direksi, seminar kantor, gathering perusahaan, atau acara keluarga. Pilih paket praktis siap santap atau racik komposisi sendiri dengan sistem <strong>Build-Your-Own-Box (BYOB)</strong>.
        </p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="<?= e($orderUrl) ?>" class="rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                <?= e($orderLabel) ?>
            </a>
            <?php if (!auth_check()): ?>
                <a href="/register.php" class="rounded-md border border-slate-300 bg-white/90 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-white shadow-sm">
                    Daftar Akun Perusahaan
                </a>
            <?php endif; ?>
            <a href="#paket-katering" class="rounded-md px-4 py-2.5 text-sm font-medium text-slate-700 hover:text-slate-900">
                Lihat Menu & Harga
            </a>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-4 border-t border-slate-200/80 pt-6 text-xs text-slate-700 sm:grid-cols-3">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span class="font-medium">Bahan Segar Setiap Hari</span>
            </div>
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 text-slate-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 17a2 2 0 100 4 2 2 0 000-4zm10 0a2 2 0 100 4 2 2 0 000-4zm-12-8h8l3 4v4h-2m-9 0H4a1 1 0 01-1-1V5a1 1 0 011-1h9v9H6z"/></svg>
                <span class="font-medium">Kurir Toko & GoSend</span>
            </div>
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 text-slate-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span class="font-medium">Faktur & Invoice Resmi</span>
            </div>
        </div>
    </div>
</div>

<!-- Promo Banner (PRD §3.3) -->
<div class="mt-8 rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-teal-50 p-6 shadow-sm">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-block rounded bg-emerald-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white">
                Promo Spesial Katering
            </span>
            <h2 class="mt-2 text-lg font-bold text-slate-900">Gratis Kotak Besar & Bebas Biaya Box (Pesanan ≥ Rp 150.000)</h2>
            <p class="mt-1 text-sm text-slate-600">
                Setiap pemesanan makanan mencapai total minimal Rp 150.000, seluruh biaya packaging otomatis <strong>Rp 0 (gratis)</strong> dan kemasan di-upgrade ke Kotak Besar eksklusif.
            </p>
        </div>
        <a href="<?= e($orderUrl) ?>" class="whitespace-nowrap rounded-md bg-emerald-800 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
            Klaim Promo
        </a>
    </div>
</div>

<!-- Section: Paket Favorit (Fixed Bundles) -->
<div id="paket-katering" class="mt-12">
    <div class="text-center">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Pilihan Paket Katering Favorit</h2>
        <p class="mt-2 text-sm text-slate-600">Solusi praktis dan ekonomis untuk konsumsi rapat hingga perayaan kantor.</p>
    </div>

<?php
$paxImg = !empty($paxProduct['image']) ? '/assets/img/products/' . $paxProduct['image'] : '/assets/img/paket-kotak-pax.jpg';
$gedeImg = !empty($gedeProduct['image']) ? '/assets/img/products/' . $gedeProduct['image'] : '/assets/img/paket-kotak-gede.jpg';
?>

    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        <!-- Kotak Pax -->
        <div class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm hover:border-slate-300">
            <div class="h-52 w-full overflow-hidden bg-slate-100">
                <img src="<?= e($paxImg) ?>" alt="Kotak Pax Isi Lengkap Dimsum Jakarta" class="h-full w-full object-cover transition duration-300 hover:scale-105" loading="lazy">
            </div>
            <div class="flex flex-1 flex-col justify-between p-6">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="rounded bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-800 border border-sky-200">
                            Porsi Satuan / Personal
                        </span>
                        <span class="text-xl font-bold text-slate-900">Rp 22.000</span>
                    </div>
                    <h3 class="mt-4 text-xl font-semibold text-slate-900">Kotak Pax Isi Lengkap</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Paket lengkap isi <strong>5 pcs</strong>: kombinasi 4 dimsum steam gurih + 1 lumpia goreng renyah dalam kemasan kotak higienis.
                    </p>
                    <ul class="mt-4 space-y-2 text-xs text-slate-600">
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>4 Dimsum Steam (Siomay/Hakau/Fenkau/Isitmey)</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>1 Lumpia Goreng Kulit Tahu Crispy</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Saus Sambal & Kemasan Individual</span>
                        </li>
                    </ul>
                </div>
                <div class="mt-6 border-t border-slate-100 pt-4">
                    <a href="<?= e($orderUrl) ?>" class="block w-full rounded-md border border-slate-300 bg-white py-2 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Pesan Kotak Pax
                    </a>
                </div>
            </div>
        </div>

        <!-- Kotak Gede (Platter) -->
        <div class="flex flex-col justify-between overflow-hidden rounded-xl border-2 border-slate-900 bg-white shadow-sm">
            <div class="h-52 w-full overflow-hidden bg-slate-100">
                <img src="<?= e($gedeImg) ?>" alt="Kotak Gede Platter 45 Pcs Dimsum Jakarta" class="h-full w-full object-cover transition duration-300 hover:scale-105" loading="lazy">
            </div>
            <div class="flex flex-1 flex-col justify-between p-6">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="rounded bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900 border border-amber-300">
                            Platter Pesta (10–15 Orang)
                        </span>
                        <span class="text-xl font-bold text-slate-900">Rp 185.000</span>
                    </div>
                    <h3 class="mt-4 text-xl font-semibold text-slate-900">Kotak Gede (Platter 45 Pcs)</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Platter besar isi <strong>45 pcs</strong> lengkap siap santap: 40 dimsum steam hangat + 5 lumpia goreng renyah disajikan dalam nampan kotak eksklusif.
                    </p>
                    <ul class="mt-4 space-y-2 text-xs text-slate-600">
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>40 Dimsum Steam Aneka Varian Favorit</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>5 Lumpia Goreng Spesial</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Termasuk Piring Platter & Saus Melimpah</span>
                        </li>
                    </ul>
                </div>
                <div class="mt-6 border-t border-slate-100 pt-4">
                    <a href="<?= e($orderUrl) ?>" class="block w-full rounded-md bg-slate-900 py-2 text-center text-sm font-semibold text-white hover:bg-slate-800">
                        Pesan Kotak Gede
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section: Konsep BYOB (Build Your Own Box) -->
<div class="mt-12 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="grid lg:grid-cols-12">
        <div class="p-8 lg:col-span-7 flex flex-col justify-between">
            <div>
                <span class="rounded bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                    Fleksibilitas Penuh
                </span>
                <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Sistem Build-Your-Own-Box (BYOB)
                </h2>
                <p class="mt-2 text-sm text-slate-600">
                    Ingin komposisi dimsum tertentu sesuai selera tim kantor Anda? Sistem BYOB kami memungkinkan Anda menentukan jumlah tiap varian secara bebas.
                </p>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-3.5">
                    <div class="text-xs font-semibold text-slate-500">Steam Dimsum</div>
                    <div class="mt-0.5 text-sm font-bold text-slate-900">Rp 4.000 <span class="text-xs font-normal text-slate-500">/ pcs</span></div>
                    <p class="mt-1 text-[11px] text-slate-600">Pilihan: Siomay Ayam Udang, Hakau Udang, Fenkau, dan Isitmey.</p>
                </div>
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-3.5">
                    <div class="text-xs font-semibold text-slate-500">Fried Dimsum</div>
                    <div class="mt-0.5 text-sm font-bold text-slate-900">Rp 5.000 <span class="text-xs font-normal text-slate-500">/ pcs</span></div>
                    <p class="mt-1 text-[11px] text-slate-600">Lumpia goreng kulit tahu renyah dengan isian lezat.</p>
                </div>
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-3.5">
                    <div class="text-xs font-semibold text-slate-500">Aturan Kemasan</div>
                    <div class="mt-0.5 text-sm font-bold text-slate-900">5 pcs / box</div>
                    <p class="mt-1 text-[11px] text-slate-600">Setiap 5 pcs dikemas rapi dalam 1 box kecil (biaya box Rp 1.000).</p>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3.5">
                    <div class="text-xs font-semibold text-emerald-800">Bonus Promo</div>
                    <div class="mt-0.5 text-sm font-bold text-emerald-950">Gratis Box Besar</div>
                    <p class="mt-1 text-[11px] text-emerald-800/80">Order makanan &ge; Rp 150.000 gratis seluruh biaya box!</p>
                </div>
            </div>

            <div class="mt-6">
                <a href="<?= e($orderUrl) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-900 hover:underline">
                    Coba Konfigurator BYOB Langsung
                </a>
            </div>
        </div>

        <div class="relative min-h-[260px] bg-slate-100 lg:col-span-5">
            <img src="/assets/img/byob-banner.jpg" alt="Varian Menu Dimsum BYOB Dimsum Jakarta" class="h-full w-full object-cover" loading="lazy">
        </div>
    </div>
</div>

<!-- Section: Keunggulan Layanan Korporat -->
<div class="mt-12">
    <div class="text-center">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Keunggulan Layanan Dimsum Jakarta</h2>
        <p class="mt-2 text-sm text-slate-600">Dirancang khusus untuk memenuhi standar profesional instansi dan perusahaan.</p>
    </div>

    <div class="mt-6 grid gap-6 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <h3 class="mt-3 font-semibold text-slate-900">Kapasitas Harian Terkontrol</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                Kapasitas produksi harian 300 pcs dipantau ketat secara sistematis. Pesanan Anda dijamin dimasak segar dan tiba tepat waktu.
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h3 class="mt-3 font-semibold text-slate-900">Faktur & Invoice Standar Instansi</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                Setiap pesanan dilengkapi faktur pembelian resmi yang dapat dicetak langsung satu halaman untuk kemudahan verifikasi dan reimbursement.
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
            </div>
            <h3 class="mt-3 font-semibold text-slate-900">Loyalty Tier & Prioritas Layanan</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                Klien korporat setia mendapatkan apresiasi loyalty tier (Gold & Silver) dengan prioritas konfirmasi dan slot pengiriman khusus.
            </p>
        </div>
    </div>
</div>

<!-- Bottom CTA Banner -->
<div class="mt-12 rounded-2xl bg-slate-900 p-8 text-center text-white sm:p-12">
    <h2 class="text-2xl font-bold sm:text-3xl">Siap Menyajikan Dimsum Lezat di Kantor Anda?</h2>
    <p class="mx-auto mt-3 max-w-xl text-sm text-slate-300">
        Buat akun klien sekarang atau masuk untuk mulai menyusun pesanan katering dengan kalkulasi harga transparan.
    </p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <?php if (auth_check()): ?>
            <a href="<?= auth_is_admin() ? '/admin/' : '/klien/checkout.php' ?>" class="rounded-md bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                <?= auth_is_admin() ? 'Buka Dashboard Admin' : 'Mulai Pesan Sekarang' ?>
            </a>
        <?php else: ?>
            <a href="/register.php" class="rounded-md bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                Daftar Akun Klien
            </a>
            <a href="/login.php" class="rounded-md border border-slate-700 bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                Masuk ke Portal
            </a>
        <?php endif; ?>
    </div>
</div>
