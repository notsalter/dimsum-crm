<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= e($invoice['order']['invoice_number']) ?> - Dimsum Jakarta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 12mm;
            }
            body {
                background: white !important;
                color: #0f172a !important;
                font-size: 11px !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-box {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
                margin: 0 !important;
            }
            .page-avoid-break {
                page-break-inside: avoid;
            }
        }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
    </style>
</head>
<body class="bg-slate-100 py-6 text-slate-800 text-sm">

    <!-- Action Bar for Screen (Hidden on Print) -->
    <div class="no-print mx-auto mb-4 flex max-w-3xl items-center justify-between px-4">
        <button onclick="window.history.back()" class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 shadow-sm">
            &larr; Kembali
        </button>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-md bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 shadow-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Main Invoice Container -->
    <div class="invoice-box mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        
        <!-- Invoice Header -->
        <div class="flex items-start justify-between border-b border-slate-200 pb-5">
            <!-- Brand / Seller -->
            <div class="flex items-start gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-amber-500 text-white font-bold text-xl shadow-sm">
                    <!-- Dimsum Steamer Icon -->
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 13h18v4a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-4z"></path>
                        <path d="M4 13V9a8 8 0 0 1 16 0v4"></path>
                        <path d="M12 3v3"></path>
                        <path d="M8 6h8"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900"><?= e($invoice['seller']['name']) ?></h1>
                    <p class="text-xs text-slate-500 font-medium"><?= e($invoice['seller']['tagline']) ?></p>
                    <p class="mt-1 text-[11px] text-slate-500"><?= e($invoice['seller']['address']) ?></p>
                    <p class="text-[11px] text-slate-500">Telp: <?= e($invoice['seller']['phone']) ?> &middot; <?= e($invoice['seller']['email']) ?></p>
                </div>
            </div>

            <!-- Invoice Details -->
            <div class="text-right">
                <div class="inline-block rounded bg-slate-900 px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">
                    INVOICE
                </div>
                <div class="mt-2 text-base font-bold text-slate-900"><?= e($invoice['order']['invoice_number']) ?></div>
                <div class="text-xs text-slate-500">Tgl Terbit: <?= e($invoice['order']['order_date_formatted']) ?></div>
                
                <!-- Status Badge -->
                <?php
                $statusColors = [
                    'Menunggu Verifikasi' => 'bg-amber-50 text-amber-800 border-amber-300',
                    'Diproses'            => 'bg-sky-50 text-sky-800 border-sky-300',
                    'Selesai'             => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                    'Ditolak'             => 'bg-rose-50 text-rose-800 border-rose-300',
                    'Dibatalkan'          => 'bg-slate-100 text-slate-700 border-slate-300',
                ];
                $color = $statusColors[$invoice['order']['status']] ?? 'bg-slate-100 text-slate-700 border-slate-300';
                ?>
                <div class="mt-2">
                    <span class="inline-block rounded border px-2 py-0.5 text-xs font-semibold <?= $color ?>">
                        Status: <?= e($invoice['order']['status']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Client and Delivery Info (2 Columns) -->
        <div class="mt-5 grid grid-cols-2 gap-6 text-xs">
            <!-- Client Info -->
            <div class="rounded-lg border border-slate-100 bg-slate-50/50 p-3.5">
                <span class="font-semibold uppercase tracking-wider text-slate-400 text-[10px]">DITAGIHKAN KEPADA:</span>
                <div class="mt-1.5 space-y-0.5">
                    <div class="text-sm font-bold text-slate-900"><?= e($invoice['client']['business_name']) ?></div>
                    <div class="font-medium text-slate-700">PIC: <?= e($invoice['client']['client_name']) ?></div>
                    <div class="text-slate-500"><?= e($invoice['client']['client_email']) ?></div>
                    <div class="text-slate-500">Telp: <?= e($invoice['client']['client_phone']) ?></div>
                    <?php if (!empty($invoice['client']['company_address']) && $invoice['client']['company_address'] !== '-'): ?>
                        <div class="mt-1 text-slate-600 border-t border-slate-200/60 pt-1">
                            <?= e($invoice['client']['company_address']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Delivery & Order Info -->
            <div class="rounded-lg border border-slate-100 bg-slate-50/50 p-3.5">
                <span class="font-semibold uppercase tracking-wider text-slate-400 text-[10px]">DETAIL PENGIRIMAN:</span>
                <div class="mt-1.5 space-y-1">
                    <div>
                        <span class="text-slate-500">Tanggal Pengiriman:</span>
                        <div class="font-bold text-slate-900 text-xs"><?= e($invoice['order']['delivery_date_formatted']) ?></div>
                    </div>
                    <div class="flex justify-between border-t border-slate-200/60 pt-1">
                        <span class="text-slate-500">Metode Pengiriman:</span>
                        <span class="font-semibold text-slate-800"><?= e($invoice['order']['delivery_method']) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total Volume:</span>
                        <span class="font-semibold text-slate-800"><?= e($invoice['order']['total_pcs']) ?> pcs</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Itemised Table -->
        <div class="mt-5 overflow-hidden rounded-lg border border-slate-200 page-avoid-break">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600 font-semibold">
                    <tr>
                        <th class="px-3.5 py-2.5 w-10 text-center">No</th>
                        <th class="px-3.5 py-2.5">Deskripsi Produk</th>
                        <th class="px-3.5 py-2.5 text-center w-16">Pcs</th>
                        <th class="px-3.5 py-2.5 text-center w-16">Qty</th>
                        <th class="px-3.5 py-2.5 text-right w-24">Harga</th>
                        <th class="px-3.5 py-2.5 text-right w-28">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php foreach ($invoice['items'] as $item): ?>
                        <tr class="<?= $item['is_promo_box'] ? 'bg-emerald-50/40 text-emerald-900' : '' ?>">
                            <td class="px-3.5 py-2 text-center text-slate-400 font-medium">
                                <?= e($item['number']) ?>
                            </td>
                            <td class="px-3.5 py-2">
                                <div class="font-semibold text-slate-900">
                                    <?= $item['is_promo_box'] ? '<span class="text-[10px] font-bold text-emerald-700 mr-1">[Promo]</span>' : '' ?><?= e($item['product_name']) ?>
                                </div>
                                <?php if ($item['is_promo_box']): ?>
                                    <div class="text-[10px] text-emerald-700 font-medium">Gratis Upgrade Kemasan Promo Box Gede (&ge; Rp 150.000)</div>
                                <?php elseif (!empty($item['product_description'])): ?>
                                    <div class="text-[10px] text-slate-400"><?= e($item['product_description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3.5 py-2 text-center text-slate-600">
                                <?= e($item['total_pcs']) ?>
                            </td>
                            <td class="px-3.5 py-2 text-center font-medium text-slate-900">
                                <?= e($item['quantity']) ?>
                            </td>
                            <td class="px-3.5 py-2 text-right text-slate-600">
                                <?= e(rupiah($item['unit_price'])) ?>
                            </td>
                            <td class="px-3.5 py-2 text-right font-semibold text-slate-900">
                                <?= e(rupiah($item['subtotal'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Financial Summary Breakdown -->
        <div class="mt-4 flex justify-end page-avoid-break">
            <div class="w-72 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal Makanan:</span>
                    <span class="font-medium text-slate-900"><?= e(rupiah($invoice['financials']['items_subtotal'])) ?></span>
                </div>

                <div class="flex justify-between text-slate-600">
                    <span>Biaya Box Kecil:</span>
                    <span class="font-medium text-slate-900"><?= e(rupiah($invoice['financials']['box_fee'])) ?></span>
                </div>

                <?php if ($invoice['financials']['promo_applied']): ?>
                    <div class="flex justify-between text-emerald-700 font-medium">
                        <span>Promo Box Gede:</span>
                        <span>Gratis (Rp 0)</span>
                    </div>
                <?php endif; ?>

                <div class="flex justify-between border-t-2 border-slate-900 pt-2 text-sm font-bold text-slate-900">
                    <span>TOTAL TAGIHAN:</span>
                    <span class="text-base font-extrabold text-slate-900"><?= e(rupiah($invoice['financials']['total_amount'])) ?></span>
                </div>
            </div>
        </div>

        <!-- Payment & Footer Notes -->
        <div class="mt-6 border-t border-slate-200 pt-4 text-xs page-avoid-break">
            <div class="grid grid-cols-2 gap-4">
                <!-- Payment Instructions -->
                <div>
                    <span class="font-bold text-slate-800 uppercase tracking-wider text-[10px]">INSTRUKSI PEMBAYARAN:</span>
                    <div class="mt-1 rounded bg-slate-50 border border-slate-200 p-2.5 text-[11px] space-y-0.5">
                        <div class="font-bold text-slate-900"><?= e($invoice['seller']['bank_name']) ?>: <?= e($invoice['seller']['bank_account']) ?></div>
                        <div class="text-slate-600">Atas Nama: <strong><?= e($invoice['seller']['bank_holder']) ?></strong></div>
                        <div class="text-slate-500 pt-0.5">Harap cantumkan invoice <strong><?= e($invoice['order']['invoice_number']) ?></strong> pada berita transfer.</div>
                    </div>
                </div>

                <!-- Notes / Catatan -->
                <div>
                    <?php if (!empty($invoice['order']['notes'])): ?>
                        <span class="font-bold text-slate-800 uppercase tracking-wider text-[10px]">CATATAN PESANAN:</span>
                        <div class="mt-1 rounded bg-amber-50/60 border border-amber-200 p-2.5 text-[11px] text-amber-900">
                            <?= e($invoice['order']['notes']) ?>
                        </div>
                    <?php else: ?>
                        <span class="font-bold text-slate-800 uppercase tracking-wider text-[10px]">SYARAT & KETENTUAN:</span>
                        <div class="mt-1 text-[11px] text-slate-500 space-y-0.5">
                            <p>&bull; Pesanan diproses setelah pembayaran diverifikasi.</p>
                            <p>&bull; Makanan diproduksi segar sesuai tanggal pengiriman.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-5 text-center text-[10px] text-slate-400 border-t border-slate-100 pt-3">
                Terima kasih atas pesanan Anda kepada <?= e($invoice['seller']['name']) ?> &middot; Dokumen ini adalah bukti penagihan resmi yang sah.
            </div>
        </div>

    </div>

</body>
</html>

