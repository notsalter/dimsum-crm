<!-- Hero Section -->
<div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-12">
    <div class="max-w-3xl">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900">
            🥟 Katering Dimsum Halal & Higienis untuk Korporat & Acara Kantor
        </span>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
            Katering Dimsum Premium untuk Acara & Kantor Anda
        </h1>
        <p class="mt-4 text-base leading-relaxed text-slate-600">
            Sajikan hidangan dimsum hangat dan lezat untuk rapat direksi, seminar kantor, gathering perusahaan, atau acara keluarga. Pilih paket praktis siap santap atau racik komposisi sendiri dengan sistem <strong>Build-Your-Own-Box (BYOB)</strong>.
        </p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="<?= e($orderUrl) ?>" class="rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                <?= e($orderLabel) ?> &rarr;
            </a>
            <?php if (!auth_check()): ?>
                <a href="/register.php" class="rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Daftar Akun Perusahaan
                </a>
            <?php endif; ?>
            <a href="#paket-katering" class="rounded-md px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-900">
                Lihat Menu & Harga &darr;
            </a>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-4 border-t border-slate-100 pt-6 text-xs text-slate-600 sm:grid-cols-3">
            <div class="flex items-center gap-2">
                <span class="text-base">✨</span>
                <span>Bahan Segar Setiap Hari</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-base">🚚</span>
                <span>Kurir Toko & GoSend</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-base">🧾</span>
                <span>Faktur & Invoice Resmi</span>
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
            Klaim Promo &rarr;
        </a>
    </div>
</div>

<!-- Section: Paket Favorit (Fixed Bundles) -->
<div id="paket-katering" class="mt-12">
    <div class="text-center">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Pilihan Paket Katering Favorit</h2>
        <p class="mt-2 text-sm text-slate-600">Solusi praktis dan ekonomis untuk konsumsi rapat hingga perayaan kantor.</p>
    </div>

    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        <!-- Kotak Pax -->
        <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-sm hover:border-slate-300">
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
                        <span class="text-emerald-600 font-bold">✓</span> 4 Dimsum Steam (Siomay/Hakau/Fenkau/Isitmey)
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-emerald-600 font-bold">✓</span> 1 Lumpia Goreng Kulit Tahu Crispy
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-emerald-600 font-bold">✓</span> Saus Sambal & Kemasan Individual
                    </li>
                </ul>
            </div>
            <div class="mt-6 border-t border-slate-100 pt-4">
                <a href="<?= e($orderUrl) ?>" class="block w-full rounded-md border border-slate-300 bg-white py-2 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Pesan Kotak Pax &rarr;
                </a>
            </div>
        </div>

        <!-- Kotak Gede (Platter) -->
        <div class="flex flex-col justify-between rounded-xl border-2 border-slate-900 bg-white p-6 shadow-sm">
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
                        <span class="text-emerald-600 font-bold">✓</span> 40 Dimsum Steam Aneka Varian Favorit
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-emerald-600 font-bold">✓</span> 5 Lumpia Goreng Spesial
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-emerald-600 font-bold">✓</span> Termasuk Piring Platter & Saus Melimpah
                    </li>
                </ul>
            </div>
            <div class="mt-6 border-t border-slate-100 pt-4">
                <a href="<?= e($orderUrl) ?>" class="block w-full rounded-md bg-slate-900 py-2 text-center text-sm font-semibold text-white hover:bg-slate-800">
                    Pesan Kotak Gede &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Section: Konsep BYOB (Build Your Own Box) -->
<div class="mt-12 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
    <div class="max-w-2xl">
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

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
            <div class="text-xs font-semibold text-slate-500">Steam Dimsum</div>
            <div class="mt-1 text-base font-bold text-slate-900">Rp 4.000 <span class="text-xs font-normal text-slate-500">/ pcs</span></div>
            <p class="mt-1 text-xs text-slate-600">Pilihan: Siomay Ayam Udang, Hakau Udang, Fenkau, dan Isitmey.</p>
        </div>
        <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
            <div class="text-xs font-semibold text-slate-500">Fried Dimsum</div>
            <div class="mt-1 text-base font-bold text-slate-900">Rp 5.000 <span class="text-xs font-normal text-slate-500">/ pcs</span></div>
            <p class="mt-1 text-xs text-slate-600">Lumpia goreng kulit tahu renyah dengan isian lezat.</p>
        </div>
        <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
            <div class="text-xs font-semibold text-slate-500">Aturan Box</div>
            <div class="mt-1 text-base font-bold text-slate-900">5 pcs / box</div>
            <p class="mt-1 text-xs text-slate-600">Setiap 5 pcs dikemas rapi dalam 1 box kecil (biaya box Rp 1.000).</p>
        </div>
        <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4">
            <div class="text-xs font-semibold text-emerald-800">Bonus Promo</div>
            <div class="mt-1 text-base font-bold text-emerald-950">Gratis Box</div>
            <p class="mt-1 text-xs text-emerald-800/80">Order makanan ≥ Rp 150.000 gratis seluruh biaya box!</p>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <a href="<?= e($orderUrl) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-900 hover:underline">
            Coba Konfigurator BYOB Langsung &rarr;
        </a>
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
            <div class="text-2xl">📊</div>
            <h3 class="mt-3 font-semibold text-slate-900">Kapasitas Harian Terkontrol</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                Kapasitas produksi harian 300 pcs dipantau ketat secara sistematis. Pesanan Anda dijamin dimasak segar dan tiba tepat waktu.
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-2xl">📑</div>
            <h3 class="mt-3 font-semibold text-slate-900">Faktur & Invoice Standar Instansi</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                Setiap pesanan dilengkapi faktur pembelian resmi yang dapat dicetak langsung satu halaman untuk kemudahan verifikasi dan reimbursement.
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-2xl">⭐</div>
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
                <?= auth_is_admin() ? 'Buka Dashboard Admin' : 'Mulai Pesan Sekarang' ?> &rarr;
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
