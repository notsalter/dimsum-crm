<?php
$checkoutAction = $checkoutAction ?? '/klien/checkout.php';
$capacityUrl = $capacityUrl ?? '/klien/api/capacity.php';
$checkoutActor = $checkoutActor ?? (auth_user()['name'] . ' (' . auth_user()['business_name'] . ')');
$checkoutHeading = $checkoutHeading ?? 'Pemesanan & BYOB Configurator';
$checkoutBackUrl = $checkoutBackUrl ?? '/klien/catalog.php';
$checkoutBackLabel = $checkoutBackLabel ?? 'Lihat Katalog Lengkap';
$isAdminEntry = $isAdminEntry ?? false;
?>
<div class="mx-auto max-w-5xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight"><?= e($checkoutHeading) ?></h1>
            <p class="mt-1 text-sm text-slate-600">
                Pilih menu katering kustom (BYOB) atau platter, tentukan tanggal pengiriman, dan tinjau total tagihan.
            </p>
        </div>
        <a href="<?= e($checkoutBackUrl) ?>" class="text-sm text-slate-500 hover:text-slate-900">
            &larr; <?= e($checkoutBackLabel) ?>
        </a>
    </div>

    <!-- S9 wires the review screen to POST here. The form wraps the review modal as
         well as the configurator, so the confirm button inside the modal submits the
         same fields. enctype is multipart for the payment proof input, which S10
         starts reading. -->
    <form id="order-form" method="post" action="<?= e($checkoutAction) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?php if ($isAdminEntry): ?>
            <div class="mb-6 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <span class="text-sm font-semibold text-slate-900">Informasi Pemesan / Klien</span>
                    <div class="flex items-center gap-4 text-xs">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-slate-700">
                            <input type="radio" name="client_mode" value="existing" checked id="mode_existing" class="text-slate-900 focus:ring-slate-900">
                            <span>Klien Terdaftar</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-slate-700">
                            <input type="radio" name="client_mode" value="new" id="mode_new" class="text-slate-900 focus:ring-slate-900">
                            <span>+ Pelanggan Baru (Auto-Register)</span>
                        </label>
                    </div>
                </div>

                <!-- Mode 1: Existing Client Selector -->
                <div id="section_existing_client" class="mt-4">
                    <label for="client_id" class="block text-xs font-medium text-slate-600">Pilih Klien Terdaftar</label>
                    <select id="client_id" name="client_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                        <option value="">-- Pilih Klien --</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= e($client['id']) ?>" <?= old('client_id') === (string) $client['id'] ? 'selected' : '' ?>>
                                <?= e($client['business_name']) ?> - <?= e($client['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Mode 2: New Client Registration -->
                <div id="section_new_client" class="mt-4 hidden space-y-3">
                    <div class="rounded-md border border-amber-200 bg-amber-50/70 p-2.5 text-xs text-amber-800">
                        Akun klien baru akan otomatis dibuatkan. Pelanggan nantinya dapat mengklaim & mengaktifkan akun mereka di halaman pendaftaran web menggunakan email yang dicantumkan.
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new_client_business" class="block text-xs font-medium text-slate-700">Nama Perusahaan / Bisnis <span class="text-rose-500">*</span></label>
                            <input type="text" id="new_client_business" name="new_client_business" value="<?= e(old('new_client_business')) ?>"
                                   placeholder="Contoh: PT Sumber Rezeki / Cafe Kenangan"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="new_client_name" class="block text-xs font-medium text-slate-700">Nama PIC (Kontak Pemesan) <span class="text-rose-500">*</span></label>
                            <input type="text" id="new_client_name" name="new_client_name" value="<?= e(old('new_client_name')) ?>"
                                   placeholder="Contoh: Budi Santoso"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="new_client_email" class="block text-xs font-medium text-slate-700">Email <span class="text-rose-500">*</span></label>
                            <input type="email" id="new_client_email" name="new_client_email" value="<?= e(old('new_client_email')) ?>"
                                   placeholder="budi@sumberrezeki.test"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="new_client_phone" class="block text-xs font-medium text-slate-700">Nomor WhatsApp / HP</label>
                            <input type="text" id="new_client_phone" name="new_client_phone" value="<?= e(old('new_client_phone')) ?>"
                                   placeholder="081234567890"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label for="new_client_address" class="block text-xs font-medium text-slate-700">Alamat Perusahaan / Pengiriman</label>
                        <textarea id="new_client_address" name="new_client_address" rows="2"
                                  placeholder="Alamat kantor atau lokasi acara pengiriman..."
                                  class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm focus:border-slate-500 focus:outline-none"><?= e(old('new_client_address')) ?></textarea>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <!-- Review Screen Modal / Overlay -->
    <div id="review-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-2xl rounded-xl bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900">Tinjau Pesanan (Final Quote)</h2>
                    <p class="text-xs text-slate-500">Ringkasan pesanan sebelum diteruskan ke dapur.</p>
                </div>
                <button type="button" id="btn-close-review" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="mt-4 max-h-[65vh] space-y-4 overflow-y-auto pr-1 text-sm">
                <!-- Delivery & Client Info -->
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-slate-400">Pemesan:</span>
                            <div class="font-medium text-slate-900" id="review-actor-display"><?= e($checkoutActor) ?></div>
                        </div>
                        <div>
                            <span class="text-slate-400">Metode Pengiriman:</span>
                            <div id="review-delivery-method" class="font-medium text-slate-900">-</div>
                        </div>
                        <div>
                            <span class="text-slate-400">Tanggal Pengiriman:</span>
                            <div id="review-delivery-date" class="font-medium text-slate-900">-</div>
                        </div>
                        <div>
                            <span class="text-slate-400">Pembayaran:</span>
                            <div class="font-medium text-slate-900">Bank BCA 1234567890 a.n Dimsum Jakarta</div>
                        </div>
                    </div>
                </div>

                <!-- Itemised List -->
                <div>
                    <h3 class="font-semibold text-slate-800">Rincian Item</h3>
                    <div class="mt-2 overflow-hidden rounded-lg border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-600">
                                <tr>
                                    <th class="px-3 py-2">Item</th>
                                    <th class="px-3 py-2 text-center">Jumlah</th>
                                    <th class="px-3 py-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="review-items-table" class="divide-y divide-slate-100 bg-white">
                                <!-- Populated dynamically by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Final Calculations -->
                <div class="space-y-1.5 rounded-lg border border-slate-200 bg-slate-50 p-4 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Makanan:</span>
                        <span id="review-food-subtotal" class="font-medium text-slate-900">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Biaya Box Kecil:</span>
                        <span id="review-box-fee" class="font-medium text-slate-900">Rp 0</span>
                    </div>
                    <div id="review-promo-banner" class="hidden rounded bg-emerald-100 p-2 text-emerald-800">
                        <strong class="font-semibold">Promo Aktif:</strong> Upgrade gratis 1 Box Gede (Rp 0) & Bebas biaya box kecil.
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-sm font-bold text-slate-900">
                        <span>Total Tagihan (Total Pcs: <span id="review-total-pcs">0</span> pcs):</span>
                        <span id="review-total-amount" class="text-base text-slate-900">Rp 0</span>
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                    Total di atas dihitung ulang di server saat Anda mengirim pesanan, dan nilai server
                    yang disimpan (PRD §2.2). Pesanan masuk dengan status
                    <strong>Menunggu Verifikasi</strong>.
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4">
                <button type="button" id="btn-back-to-edit" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Ubah Pesanan
                </button>
                <button type="submit" id="btn-submit-order"
                        class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Kirim Pesanan
                </button>
            </div>
        </div>
    </div>

    <!-- Main Checkout Grid -->
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <!-- Left 7 cols: Configuration Form -->
        <div class="space-y-6 lg:col-span-7">
            <!-- 1. BYOB Configurator -->
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">1. Build Your Own Bundle (BYOB)</h2>
                        <p class="text-xs text-slate-500">Rangkai komposisi dimsum kukus dan goreng sesuai kebutuhan acara Anda.</p>
                    </div>
                    <span class="rounded bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700">Kustom</span>
                </div>

                <!-- Promo Alert / Tracker -->
                <div id="promo-tracker" class="mt-4 rounded-lg border border-indigo-100 bg-indigo-50/50 p-3 text-xs">
                    <div class="flex items-center justify-between font-medium text-indigo-900">
                        <span>Promo Spesial Box Gede</span>
                        <span id="promo-badge" class="rounded bg-indigo-200/70 px-1.5 py-0.5 text-[10px] text-indigo-800">Target Rp 150.000</span>
                    </div>
                    <p id="promo-text" class="mt-1 text-indigo-700">
                        Pesan minimal Rp 150.000 menu BYOB untuk mendapatkan <strong>Gratis Upgrade Box Gede & Bebas Biaya Box Kecil</strong>!
                    </p>
                </div>

                <!-- BYOB Items List -->
                <div class="mt-4 divide-y divide-slate-100">
                    <?php foreach ($customizableProducts as $product): ?>
                        <div class="flex items-center justify-between py-3.5" data-product-id="<?= e($product['id']) ?>">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="/assets/img/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"
                                         class="h-12 w-12 shrink-0 rounded-lg object-cover border border-slate-200" loading="lazy">
                                <?php else: ?>
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">
                                        -
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="font-medium text-slate-900"><?= e($product['name']) ?></div>
                                    <div class="text-xs text-slate-500"><?= e($product['description'] ?? 'Pcs per unit: 1') ?></div>
                                    <div class="mt-0.5 text-xs font-semibold text-slate-700"><?= e(rupiah($product['price'])) ?> / pc</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="btn-qty-minus h-8 w-8 rounded-md border border-slate-300 bg-slate-50 text-slate-600 hover:bg-slate-100 focus:outline-none" data-target="qty-<?= e($product['id']) ?>">-</button>
                                <input type="number" id="qty-<?= e($product['id']) ?>" name="quantities[<?= e($product['id']) ?>]" value="0" min="0" step="1"
                                       class="qty-input h-8 w-16 rounded-md border border-slate-300 text-center text-sm font-medium focus:border-slate-500 focus:outline-none"
                                       data-product-id="<?= e($product['id']) ?>">
                                <button type="button" class="btn-qty-plus h-8 w-8 rounded-md border border-slate-300 bg-slate-50 text-slate-600 hover:bg-slate-100 focus:outline-none" data-target="qty-<?= e($product['id']) ?>">+</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Box Packaging Indicator -->
                <div class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                    <div class="flex justify-between">
                        <span>Total Items BYOB:</span>
                        <span id="byob-pcs-count" class="font-semibold text-slate-900">0 pcs</span>
                    </div>
                    <div class="mt-1 flex justify-between">
                        <span>Kebutuhan Kemasan:</span>
                        <span id="byob-box-count" class="font-medium text-slate-700">0 box kecil (kapasitas 5 pcs/box)</span>
                    </div>
                </div>
            </div>

            <!-- 2. Fixed Catalog Platter Items -->
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">2. Menu Platter & Paket</h2>
                        <p class="text-xs text-slate-500">Pilihan paket siap saji untuk konsumsi porsi besar / katering.</p>
                    </div>
                    <span class="rounded bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">Fixed Pack</span>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    <?php foreach ($fixedProducts as $product): ?>
                        <div class="flex items-center justify-between py-3.5" data-product-id="<?= e($product['id']) ?>">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="/assets/img/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"
                                         class="h-12 w-12 shrink-0 rounded-lg object-cover border border-slate-200" loading="lazy">
                                <?php else: ?>
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">
                                        -
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="font-medium text-slate-900"><?= e($product['name']) ?></div>
                                    <div class="text-xs text-slate-500"><?= e($product['description'] ?? '') ?> (<?= e($product['pcs_per_unit']) ?> pcs)</div>
                                    <div class="mt-0.5 text-xs font-semibold text-slate-700"><?= e(rupiah($product['price'])) ?></div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="btn-qty-minus h-8 w-8 rounded-md border border-slate-300 bg-slate-50 text-slate-600 hover:bg-slate-100 focus:outline-none" data-target="qty-<?= e($product['id']) ?>">-</button>
                                <input type="number" id="qty-<?= e($product['id']) ?>" name="quantities[<?= e($product['id']) ?>]" value="0" min="0" step="1"
                                       class="qty-input h-8 w-16 rounded-md border border-slate-300 text-center text-sm font-medium focus:border-slate-500 focus:outline-none"
                                       data-product-id="<?= e($product['id']) ?>">
                                <button type="button" class="btn-qty-plus h-8 w-8 rounded-md border border-slate-300 bg-slate-50 text-slate-600 hover:bg-slate-100 focus:outline-none" data-target="qty-<?= e($product['id']) ?>">+</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 3. Capacity-Aware Date Picker -->
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">3. Jadwal Pengiriman</h2>
                <p class="text-xs text-slate-500">Pilih tanggal pengiriman pesanan Anda (ketersediaan kuota dapur otomatis dipantau).</p>

                <div class="mt-4 space-y-3">
                    <div>
                        <label for="delivery_date" class="block text-xs font-medium text-slate-700">Tanggal Pengiriman</label>
                        <select id="delivery_date" name="delivery_date" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                            <option value="">-- Pilih Tanggal Pengiriman --</option>
                            <!-- Populated dynamically with capacity remaining -->
                        </select>
                    </div>

                    <!-- Date Capacity Status Badge / Notice -->
                    <div id="date-status-box" class="hidden rounded-lg p-3 text-xs">
                        <div id="date-status-text" class="font-medium"></div>
                        <div id="date-alternative-suggestion" class="mt-1 text-[11px] font-normal"></div>
                    </div>
                </div>
            </div>

            <!-- 4. Delivery Method & Payment Details -->
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">4. Metode Pengiriman & Pembayaran</h2>
                
                <!-- Delivery Method Selector -->
                <div class="mt-4">
                    <label class="block text-xs font-medium text-slate-700">Metode Pengiriman</label>
                    <div class="mt-2 grid grid-cols-3 gap-3">
                        <label class="delivery-card flex cursor-pointer flex-col items-center justify-between rounded-lg border border-slate-200 p-3 text-center hover:border-slate-400">
                            <input type="radio" name="delivery_method" value="GoSend" checked class="sr-only">
                            <span class="text-sm font-semibold text-slate-800">GoSend</span>
                            <span class="mt-1 text-[11px] text-slate-500">Tarif manual / kurir instan</span>
                        </label>
                        <label class="delivery-card flex cursor-pointer flex-col items-center justify-between rounded-lg border border-slate-200 p-3 text-center hover:border-slate-400">
                            <input type="radio" name="delivery_method" value="Kurir Toko" class="sr-only">
                            <span class="text-sm font-semibold text-slate-800">Kurir Toko</span>
                            <span class="mt-1 text-[11px] text-slate-500">Armada internal catering</span>
                        </label>
                        <label class="delivery-card flex cursor-pointer flex-col items-center justify-between rounded-lg border border-slate-200 p-3 text-center hover:border-slate-400">
                            <input type="radio" name="delivery_method" value="Pickup" class="sr-only">
                            <span class="text-sm font-semibold text-slate-800">Pickup</span>
                            <span class="mt-1 text-[11px] text-emerald-600 font-medium">Ambil Sendiri (Rp 0)</span>
                        </label>
                    </div>
                </div>

                <!-- Bank Details Panel -->
                <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 text-xs text-emerald-950">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-emerald-700 font-semibold">Tujuan Pembayaran Transfer (BCA)</span>
                            <div class="mt-1 text-sm font-bold text-slate-900">Bank BCA 1234567890</div>
                            <div class="text-slate-600">a.n <strong>Dimsum Jakarta</strong></div>
                        </div>
                        <button type="button" onclick="navigator.clipboard.writeText('1234567890'); alert('Nomor rekening BCA berhasil disalin!');"
                                class="rounded border border-emerald-300 bg-white px-2.5 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100">
                            Salin Rekening
                        </button>
                    </div>
                </div>

                <?php if (!$isAdminEntry): ?>
                <!-- Payment Proof Upload -->
                <div class="mt-5">
                    <label for="payment_proof" class="block text-xs font-medium text-slate-700">Unggah Bukti Transfer Pembayaran</label>
                    <input type="file" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                    <p class="mt-1 text-[11px] text-slate-400">Format yang diterima: JPG, PNG, PDF (maksimal 2MB).</p>
                </div>
                <?php else: ?>
                <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                    Pesanan admin dicatat tanpa bukti transfer. Verifikasi pembayaran tetap dilakukan melalui antrean pesanan.
                </div>
                <label class="mt-4 flex items-start gap-3 rounded-lg border border-slate-200 p-4">
                    <input type="checkbox" name="capacity_override" value="1" class="mt-0.5 rounded border-slate-300">
                    <span class="text-xs text-slate-600">
                        <span class="block font-medium text-slate-800">Override kapasitas tanggal ini</span>
                        <span class="block">Gunakan hanya bila produksi menyetujui kapasitas tambahan.</span>
                    </span>
                </label>
                <div class="mt-3">
                    <label for="override_reason" class="block text-xs font-medium text-slate-700">Alasan override</label>
                    <textarea id="override_reason" name="override_reason" rows="2"
                              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>
                <?php endif; ?>

                <!-- Notes -->
                <div class="mt-4">
                    <label for="notes" class="block text-xs font-medium text-slate-700">Catatan Khusus (Opsional)</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Catatan alamat spesifik, petunjuk jam pengantaran, dll."
                              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs focus:border-slate-500 focus:outline-none"></textarea>
                </div>
            </div>
        </div>

        <!-- Right 5 cols: Sticky Live Price Summary -->
        <div class="lg:col-span-5">
            <div class="sticky top-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Ringkasan Biaya</h2>
                <p class="text-xs text-slate-500">Live preview perhitungan otomatis.</p>

                <!-- Live Summary Items List -->
                <div id="summary-items" class="mt-4 divide-y divide-slate-100 text-xs">
                    <p class="py-4 text-center text-slate-400">Belum ada item yang dipilih.</p>
                </div>

                <!-- Totals Breakdown -->
                <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Total Pieces:</span>
                        <span id="summary-total-pcs" class="font-medium text-slate-900">0 pcs</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Makanan:</span>
                        <span id="summary-food-subtotal" class="font-medium text-slate-900">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Biaya Box Kecil:</span>
                        <span id="summary-box-fee" class="font-medium text-slate-900">Rp 0</span>
                    </div>

                    <div id="summary-promo-tag" class="hidden rounded bg-emerald-50 p-2 text-emerald-800">
                        <strong class="font-semibold">Promo Aktif:</strong> Gratis upgrade 1 Box Gede (Rp 0) & Biaya box kecil bebas.
                    </div>

                    <div class="flex items-baseline justify-between border-t border-slate-200 pt-3 text-base font-bold text-slate-900">
                        <span>Total Tagihan:</span>
                        <span id="summary-total-amount" class="text-lg text-slate-900">Rp 0</span>
                    </div>
                </div>

                <!-- Review Button -->
                <button type="button" id="btn-open-review" disabled
                        class="mt-6 w-full rounded-md bg-slate-900 py-3 text-sm font-semibold text-white shadow hover:bg-slate-800 disabled:cursor-not-allowed disabled:bg-slate-300">
                    Tinjau Pesanan
                </button>
            </div>
        </div>
    </div>
    </form>
</div>

<script src="/assets/js/byob.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const catalog = <?= $catalogJson ?>;
    const isAdminEntry = <?= $isAdminEntry ? 'true' : 'false' ?>;
    const qtyInputs = document.querySelectorAll('.qty-input');
    const deliverySelect = document.getElementById('delivery_date');
    const dateStatusBox = document.getElementById('date-status-box');
    const dateStatusText = document.getElementById('date-status-text');
    const dateAltSuggestion = document.getElementById('date-alternative-suggestion');
    const btnOpenReview = document.getElementById('btn-open-review');
    const reviewModal = document.getElementById('review-modal');
    const btnCloseReview = document.getElementById('btn-close-review');
    const btnBackToEdit = document.getElementById('btn-back-to-edit');

    let capacityData = [];
    let capacityByDate = {};

    // 1. Fetch Capacity Data from Endpoint
    fetch(<?= json_encode($capacityUrl) ?>)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                capacityData = res.dates;
                capacityByDate = res.by_date;
                renderDateOptions();
            }
        })
        .catch(err => console.error('Gagal memuat kapasitas:', err));

    function renderDateOptions() {
        const currentSelected = deliverySelect.value;
        deliverySelect.innerHTML = '<option value="">-- Pilih Tanggal Pengiriman --</option>';

        capacityData.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.date;
            if (item.is_full) {
                opt.disabled = !isAdminEntry;
                opt.textContent = `${item.formatted_date}: Penuh (0 pcs)`;
            } else {
                opt.textContent = `${item.formatted_date}: Tersisa ${item.remaining} pcs`;
            }
            if (item.date === currentSelected && (!item.is_full || isAdminEntry)) {
                opt.selected = true;
            }
            deliverySelect.appendChild(opt);
        });

        checkDateCapacity();
    }

    // 2. Quantity Controls (+ / -)
    document.querySelectorAll('.btn-qty-plus').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target);
            target.value = parseInt(target.value || 0, 10) + 1;
            updateQuote();
        });
    });

    document.querySelectorAll('.btn-qty-minus').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target);
            const val = parseInt(target.value || 0, 10);
            if (val > 0) {
                target.value = val - 1;
                updateQuote();
            }
        });
    });

    qtyInputs.forEach(input => {
        input.addEventListener('input', () => {
            if (input.value < 0 || input.value === '') {
                input.value = 0;
            }
            updateQuote();
        });
    });

    // 3. Live Price Calculation
    let currentQuote = null;

    function getSelectedLines() {
        const lines = [];
        qtyInputs.forEach(input => {
            const pid = parseInt(input.dataset.productId, 10);
            const qty = parseInt(input.value || 0, 10);
            if (qty > 0) {
                lines.push({ product_id: pid, quantity: qty });
            }
        });
        return lines;
    }

    function updateQuote() {
        const lines = getSelectedLines();

        if (lines.length === 0) {
            currentQuote = null;
            document.getElementById('summary-items').innerHTML = '<p class="py-4 text-center text-slate-400">Belum ada item yang dipilih.</p>';
            document.getElementById('summary-total-pcs').textContent = '0 pcs';
            document.getElementById('summary-food-subtotal').textContent = formatRupiah(0);
            document.getElementById('summary-box-fee').textContent = formatRupiah(0);
            document.getElementById('summary-total-amount').textContent = formatRupiah(0);
            document.getElementById('summary-promo-tag').classList.add('hidden');
            document.getElementById('byob-pcs-count').textContent = '0 pcs';
            document.getElementById('byob-box-count').textContent = '0 box kecil (kapasitas 5 pcs/box)';
            document.getElementById('promo-tracker').className = 'mt-4 rounded-lg border border-indigo-100 bg-indigo-50/50 p-3 text-xs';
            document.getElementById('promo-text').innerHTML = 'Pesan minimal Rp 150.000 menu BYOB untuk mendapatkan <strong>Gratis Upgrade Box Gede & Bebas Biaya Box Kecil</strong>!';
            btnOpenReview.disabled = true;
            checkDateCapacity();
            return;
        }

        try {
            currentQuote = byobQuote(lines, catalog);

            // Calculate BYOB specific pcs and subtotal for helper widgets
            let byobPcs = 0;
            let byobSubtotal = 0;
            lines.forEach(l => {
                const prod = catalog[l.product_id];
                if (prod && prod.is_customizable) {
                    byobPcs += l.quantity * prod.pcs_per_unit;
                    byobSubtotal += l.quantity * prod.price;
                }
            });

            document.getElementById('byob-pcs-count').textContent = `${byobPcs} pcs`;
            const boxCount = Math.ceil(byobPcs / ITEMS_PER_BOX);
            document.getElementById('byob-box-count').textContent = `${boxCount} box kecil (${boxCount * 5} kapasitas pcs)`;

            // Update Promo Tracker
            if (currentQuote.promo_applied) {
                document.getElementById('promo-tracker').className = 'mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900';
                document.getElementById('promo-text').innerHTML = '<strong class="font-semibold">Promo Aktif:</strong> Subtotal BYOB mencapai ' + formatRupiah(byobSubtotal) + '. Biaya box kecil bebas dan Anda mendapatkan 1 Box Gede Gratis (Rp 0,00)!';
                document.getElementById('summary-promo-tag').classList.remove('hidden');
            } else {
                document.getElementById('promo-tracker').className = 'mt-4 rounded-lg border border-indigo-100 bg-indigo-50/50 p-3 text-xs';
                const remainingToPromo = PROMO_THRESHOLD - byobSubtotal;
                if (byobSubtotal > 0) {
                    document.getElementById('promo-text').innerHTML = `Subtotal BYOB: <strong>${formatRupiah(byobSubtotal)}</strong>. Tambah <strong>${formatRupiah(remainingToPromo)}</strong> lagi untuk mendapatkan <strong>Gratis Upgrade Box Gede</strong>!`;
                } else {
                    document.getElementById('promo-text').innerHTML = 'Pesan minimal Rp 150.000 menu BYOB untuk mendapatkan <strong>Gratis Upgrade Box Gede & Bebas Biaya Box Kecil</strong>!';
                }
                document.getElementById('summary-promo-tag').classList.add('hidden');
            }

            // Render Summary Items List
            let itemsHtml = '';
            currentQuote.items.forEach(item => {
                if (item.product_id === null) {
                    // Promo Free Box line item (PRD §3.3)
                    itemsHtml += `
                        <div class="flex items-center justify-between py-2 text-emerald-700 font-medium">
                            <span>[Promo] Upgrade Box Gede (x1)</span>
                            <span>Rp 0</span>
                        </div>`;
                } else {
                    const prod = catalog[item.product_id];
                    const imgTag = prod && prod.image
                        ? `<img src="/assets/img/products/${prod.image}" alt="${prod.name}" class="h-7 w-7 shrink-0 rounded object-cover border border-slate-200">`
                        : '';
                    itemsHtml += `
                        <div class="flex items-center justify-between py-2 text-slate-700 gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                ${imgTag}
                                <div class="truncate">
                                    <span class="font-medium text-slate-900">${prod.name}</span>
                                    <span class="text-slate-400"> &times; ${item.quantity}</span>
                                </div>
                            </div>
                            <span class="font-medium text-slate-900 shrink-0">${formatRupiah(item.subtotal)}</span>
                        </div>`;
                }
            });

            document.getElementById('summary-items').innerHTML = itemsHtml;
            document.getElementById('summary-total-pcs').textContent = `${currentQuote.total_pcs} pcs`;
            document.getElementById('summary-food-subtotal').textContent = formatRupiah(currentQuote.food_subtotal);
            document.getElementById('summary-box-fee').textContent = formatRupiah(currentQuote.box_fee);
            document.getElementById('summary-total-amount').textContent = formatRupiah(currentQuote.total_amount);

            btnOpenReview.disabled = false;
            checkDateCapacity();
        } catch (err) {
            console.error(err);
        }
    }

    // 4. Capacity Checks on Date Selection
    deliverySelect.addEventListener('change', checkDateCapacity);

    function checkDateCapacity() {
        const selectedDate = deliverySelect.value;
        if (!selectedDate || !capacityByDate[selectedDate]) {
            dateStatusBox.className = 'hidden';
            return;
        }

        const dateInfo = capacityByDate[selectedDate];
        const reqPcs = currentQuote ? currentQuote.total_pcs : 0;

        if (dateInfo.is_full || dateInfo.remaining <= 0) {
            dateStatusBox.className = 'rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800';
            dateStatusText.textContent = `Tanggal ${dateInfo.formatted_date} telah PENUH (0 pcs tersisa).`;
            suggestAlternative(reqPcs, selectedDate);
        } else if (reqPcs > dateInfo.remaining) {
            dateStatusBox.className = 'rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800';
            dateStatusText.textContent = `Kapasitas tidak mencukupi: Pesanan Anda ${reqPcs} pcs, tersisa ${dateInfo.remaining} pcs pada tanggal ini.`;
            suggestAlternative(reqPcs, selectedDate);
        } else {
            dateStatusBox.className = 'rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800';
            dateStatusText.textContent = `Kuota tersedia: ${dateInfo.remaining} pcs tersisa untuk tanggal ${dateInfo.formatted_date}.`;
            dateAltSuggestion.textContent = '';
        }
    }

    function suggestAlternative(requiredPcs, currentDate) {
        // Find nearest available date that has enough capacity (PRD §8.2)
        const alt = capacityData.find(d => d.date > currentDate && !d.is_full && (requiredPcs === 0 || d.remaining >= requiredPcs));
        if (alt) {
            dateAltSuggestion.innerHTML = `<em>Saran tanggal terdekat yang tersedia:</em> <strong>${alt.formatted_date}</strong> (tersisa ${alt.remaining} pcs).`;
        } else {
            dateAltSuggestion.textContent = '';
        }
    }

    // 5. Delivery Card Active States
    document.querySelectorAll('.delivery-card input').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.delivery-card').forEach(c => {
                c.classList.remove('border-slate-900', 'bg-slate-50', 'ring-2', 'ring-slate-900');
            });
            if (radio.checked) {
                radio.closest('.delivery-card').classList.add('border-slate-900', 'bg-slate-50', 'ring-2', 'ring-slate-900');
            }
        });
    });
    // Set initial active style on GoSend
    const checkedDelivery = document.querySelector('.delivery-card input:checked');
    if (checkedDelivery) {
        checkedDelivery.closest('.delivery-card').classList.add('border-slate-900', 'bg-slate-50', 'ring-2', 'ring-slate-900');
    }

    // Client Mode Switcher for Admin Walk-in entry
    const modeExisting = document.getElementById('mode_existing');
    const modeNew = document.getElementById('mode_new');
    const secExisting = document.getElementById('section_existing_client');
    const secNew = document.getElementById('section_new_client');
    const selectClient = document.getElementById('client_id');

    if (modeExisting && modeNew && secExisting && secNew) {
        function updateClientMode() {
            if (modeNew.checked) {
                secExisting.classList.add('hidden');
                secNew.classList.remove('hidden');
                if (selectClient) selectClient.removeAttribute('required');
            } else {
                secExisting.classList.remove('hidden');
                secNew.classList.add('hidden');
                if (selectClient) selectClient.setAttribute('required', 'required');
            }
        }

        modeExisting.addEventListener('change', updateClientMode);
        modeNew.addEventListener('change', updateClientMode);
        updateClientMode();
    }

    // 6. Review Screen Trigger & Stop (NO ORDER SUBMISSION)
    btnOpenReview.addEventListener('click', () => {
        if (!currentQuote) return;

        const selDate = deliverySelect.value;
        const selectedDeliveryRadio = document.querySelector('input[name="delivery_method"]:checked');
        const deliveryMethod = selectedDeliveryRadio ? selectedDeliveryRadio.value : 'GoSend';

        // Update Actor Display in Review Modal
        const actorDisplay = document.getElementById('review-actor-display');
        if (actorDisplay) {
            if (modeNew && modeNew.checked) {
                const biz = document.getElementById('new_client_business')?.value || 'Klien Baru';
                const pic = document.getElementById('new_client_name')?.value || '';
                actorDisplay.textContent = pic ? (biz + ' (' + pic + ')') : biz;
            } else if (selectClient) {
                const selText = selectClient.options[selectClient.selectedIndex]?.text || '-';
                actorDisplay.textContent = selText !== '-- Pilih Klien --' ? selText : 'Belum dipilih';
            }
        }

        document.getElementById('review-delivery-method').textContent = deliveryMethod;
        document.getElementById('review-delivery-date').textContent = selDate ? (capacityByDate[selDate]?.formatted_date || selDate) : 'Belum dipilih';

        let tableRows = '';
        currentQuote.items.forEach(item => {
            if (item.product_id === null) {
                tableRows += `
                    <tr class="bg-emerald-50/50 font-medium text-emerald-800">
                        <td class="px-3 py-2">[Promo] Upgrade Box Gede</td>
                        <td class="px-3 py-2 text-center">1 unit</td>
                        <td class="px-3 py-2 text-right">Rp 0</td>
                    </tr>`;
            } else {
                const prod = catalog[item.product_id];
                const imgTag = prod && prod.image
                    ? `<img src="/assets/img/products/${prod.image}" alt="${prod.name}" class="h-6 w-6 shrink-0 rounded object-cover border border-slate-200">`
                    : '';
                tableRows += `
                    <tr>
                        <td class="px-3 py-2 font-medium text-slate-900">
                            <div class="flex items-center gap-2">
                                ${imgTag}
                                <span>${prod.name}</span>
                            </div>
                        </td>
                        <td class="px-3 py-2 text-center text-slate-600">${item.quantity} unit</td>
                        <td class="px-3 py-2 text-right font-medium text-slate-900">${formatRupiah(item.subtotal)}</td>
                    </tr>`;
            }
        });

        document.getElementById('review-items-table').innerHTML = tableRows;
        document.getElementById('review-food-subtotal').textContent = formatRupiah(currentQuote.food_subtotal);
        document.getElementById('review-box-fee').textContent = formatRupiah(currentQuote.box_fee);
        document.getElementById('review-total-pcs').textContent = currentQuote.total_pcs;
        document.getElementById('review-total-amount').textContent = formatRupiah(currentQuote.total_amount);

        if (currentQuote.promo_applied) {
            document.getElementById('review-promo-banner').classList.remove('hidden');
        } else {
            document.getElementById('review-promo-banner').classList.add('hidden');
        }

        reviewModal.classList.remove('hidden');
        reviewModal.classList.add('flex');
    });

    btnCloseReview.addEventListener('click', () => {
        reviewModal.classList.add('hidden');
        reviewModal.classList.remove('flex');
    });

    btnBackToEdit.addEventListener('click', () => {
        reviewModal.classList.add('hidden');
        reviewModal.classList.remove('flex');
    });
});
</script>
