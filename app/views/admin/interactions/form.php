<div class="mx-auto max-w-xl">
    <a href="/admin/interactions/" class="text-sm text-slate-500">&larr; Kembali ke log</a>
    <h1 class="mt-4 text-2xl font-semibold">Catat Interaksi Klien</h1>
    <form method="post" class="mt-6 space-y-4 border border-slate-200 bg-white p-6 rounded-lg shadow-sm">
        <?= csrf_field() ?>
        <div>
            <label for="user_id" class="block text-sm font-medium text-slate-900">Klien</label>
            <select id="user_id" name="user_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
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
            <label for="interaction_type" class="block text-sm font-medium text-slate-900">Jenis interaksi</label>
            <select id="interaction_type" name="interaction_type" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                <?php foreach (['follow_up' => 'Follow-up', 'komplain' => 'Komplain', 'penawaran' => 'Penawaran', 'lainnya' => 'Lainnya'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= old('interaction_type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- WhatsApp Quick Action Box with Editable Textarea -->
        <div id="waBox" class="hidden rounded-md border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
            <div class="flex items-center justify-between">
                <label for="waMessageText" class="font-semibold text-emerald-900 flex items-center gap-1.5 cursor-pointer">
                    <svg class="h-4 w-4 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Pesan WhatsApp (Dapat Diedit)</span>
                </label>
                <a id="waDirectBtn" href="#" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                   title="Buka WhatsApp dengan pesan di bawah ini">
                    <span>Buka WA</span>
                </a>
            </div>

            <textarea id="waMessageText" rows="3"
                      class="mt-2 w-full rounded border border-emerald-300 bg-white p-2.5 text-xs text-slate-800 focus:border-emerald-500 focus:outline-none leading-relaxed"
                      placeholder="Ketik atau sesuaikan pesan WhatsApp di sini..."></textarea>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <span id="waPhoneDisplay">Penerima: <strong class="text-slate-800">-</strong></span>
                <div class="flex items-center gap-2">
                    <button type="button" id="resetTemplateBtn" class="text-slate-500 underline hover:text-slate-700" title="Kembalikan pesan ke template bawaan">
                        Reset Template
                    </button>
                    <span class="text-slate-300">|</span>
                    <button type="button" id="useTemplateBtn" class="text-emerald-700 font-semibold underline hover:text-emerald-900">
                        Salin ke Catatan &darr;
                    </button>
                </div>
            </div>
        </div>

        <div id="waNoPhoneNotice" class="hidden rounded-md border border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-500">
            ℹ️ Klien yang dipilih belum memiliki nomor telepon/WhatsApp.
        </div>

        <div>
            <label for="notes" class="block text-sm font-medium text-slate-900">Catatan</label>
            <textarea id="notes" name="notes" rows="5" required placeholder="Hasil komunikasi, keluhan, atau respons penawaran..." class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"><?= e(old('notes')) ?></textarea>
        </div>
        <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Simpan Interaksi</button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const clients = <?= json_encode($clients, JSON_UNESCAPED_UNICODE) ?>;
    const clientSelect = document.getElementById('user_id');
    const typeSelect = document.getElementById('interaction_type');
    const waBox = document.getElementById('waBox');
    const waNoPhoneNotice = document.getElementById('waNoPhoneNotice');
    const waMessageText = document.getElementById('waMessageText');
    const waDirectBtn = document.getElementById('waDirectBtn');
    const waPhoneDisplay = document.getElementById('waPhoneDisplay');
    const resetTemplateBtn = document.getElementById('resetTemplateBtn');
    const useTemplateBtn = document.getElementById('useTemplateBtn');
    const notesArea = document.getElementById('notes');

    let currentFormattedPhone = null;

    function formatPhone(phone) {
        if (!phone) return null;
        let cleaned = phone.replace(/\D/g, '');
        if (!cleaned) return null;
        if (cleaned.startsWith('0')) {
            cleaned = '62' + cleaned.substring(1);
        } else if (!cleaned.startsWith('62')) {
            cleaned = '62' + cleaned;
        }
        return cleaned;
    }

    function getTemplates(picName, businessName) {
        const pic = (picName || '').trim();
        const biz = (businessName || '').trim();
        const salutation = pic !== '' ? ('Halo Bapak/Ibu ' + pic) : 'Halo Bapak/Ibu';
        const forBiz = biz !== '' ? (' untuk ' + biz) : '';

        return {
            'follow_up': salutation + ', salam dari Dimsum Jakarta. Kami ingin menanyakan kabar dan kebutuhan katering' + forBiz + '. Apakah ada rencana meeting atau acara dalam waktu dekat yang bisa kami siapkan?',
            'penawaran': salutation + ', salam dari Dimsum Jakarta. Kami ingin membagikan katalog paket katering terbaru dan promo spesial' + forBiz + '. Mohon izin mengirimkan detail paketnya ya Bapak/Ibu.',
            'komplain':  salutation + ', kami dari manajemen Dimsum Jakarta menindaklanjuti masukan/keluhan Bapak/Ibu terkait pesanan katering' + forBiz + '. Kami memohon maaf atas ketidaknyamanan yang terjadi dan ingin memastikan solusi terbaik untuk Bapak/Ibu.',
            'lainnya':   salutation + ', kami dari tim Dimsum Jakarta ingin berkoordinasi terkait layanan katering' + forBiz + '.'
        };
    }

    function syncWaLink() {
        if (!waDirectBtn) return;
        const currentText = waMessageText ? waMessageText.value : '';
        if (currentFormattedPhone) {
            waDirectBtn.href = 'https://wa.me/' + currentFormattedPhone + '?text=' + encodeURIComponent(currentText);
            waDirectBtn.classList.remove('opacity-50', 'pointer-events-none');
        } else {
            waDirectBtn.href = '#';
            waDirectBtn.classList.add('opacity-50', 'pointer-events-none');
        }
    }

    function applyTemplate() {
        const selectedClientId = clientSelect.value;
        const selectedClient = clients.find(c => String(c.id) === String(selectedClientId));
        if (!selectedClient) return;

        const templates = getTemplates(selectedClient.name, selectedClient.business_name);
        const selectedType = typeSelect ? typeSelect.value : 'follow_up';
        const currentText = templates[selectedType] || templates['follow_up'];

        if (waMessageText) {
            waMessageText.value = currentText;
        }
        syncWaLink();
    }

    function updateClientView() {
        const selectedClientId = clientSelect.value;
        const selectedClient = clients.find(c => String(c.id) === String(selectedClientId));
        
        if (!selectedClient) {
            currentFormattedPhone = null;
            waBox.classList.add('hidden');
            waNoPhoneNotice.classList.add('hidden');
            return;
        }

        currentFormattedPhone = formatPhone(selectedClient.phone);
        if (!currentFormattedPhone) {
            waBox.classList.add('hidden');
            waNoPhoneNotice.classList.remove('hidden');
            return;
        }

        waNoPhoneNotice.classList.add('hidden');
        waBox.classList.remove('hidden');

        waPhoneDisplay.innerHTML = 'Penerima: <strong class="text-slate-800">' + (selectedClient.phone || '-') + '</strong>';
        applyTemplate();
    }

    if (clientSelect) clientSelect.addEventListener('change', updateClientView);
    if (typeSelect) typeSelect.addEventListener('change', applyTemplate);

    // Real-time link update when user edits the text
    if (waMessageText) {
        waMessageText.addEventListener('input', syncWaLink);
    }

    if (resetTemplateBtn) {
        resetTemplateBtn.addEventListener('click', applyTemplate);
    }

    if (useTemplateBtn && notesArea) {
        useTemplateBtn.addEventListener('click', function () {
            notesArea.value = waMessageText ? waMessageText.value : '';
            notesArea.focus();
        });
    }

    if (waDirectBtn && notesArea) {
        waDirectBtn.addEventListener('click', function () {
            if (notesArea.value.trim() === '') {
                const textToCopy = waMessageText ? waMessageText.value : '';
                notesArea.value = '[WhatsApp Dikirim]\n' + textToCopy;
            }
        });
    }

    updateClientView();
});
</script>
