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

        <!-- WhatsApp Quick Action Box -->
        <div id="waBox" class="hidden rounded-md border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
            <div class="flex items-center justify-between">
                <span class="font-semibold text-emerald-900 flex items-center gap-1.5">
                    <span>📱</span> Hubungi via WhatsApp
                </span>
                <a id="waDirectBtn" href="#" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                   title="Buka WhatsApp dengan pesan template ini">
                    <span>Buka WA</span> &rarr;
                </a>
            </div>
            <div class="mt-2 text-slate-700 bg-white p-2.5 rounded border border-emerald-100 leading-relaxed text-xs" id="waTemplatePreview">
                <!-- Populated by JS -->
            </div>
            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                <span id="waPhoneDisplay">Penerima: <strong class="text-slate-800">-</strong></span>
                <button type="button" id="useTemplateBtn" class="text-emerald-700 font-semibold underline hover:text-emerald-900">
                    Salin Template ke Catatan &darr;
                </button>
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
    const waPreview = document.getElementById('waTemplatePreview');
    const waDirectBtn = document.getElementById('waDirectBtn');
    const waPhoneDisplay = document.getElementById('waPhoneDisplay');
    const useTemplateBtn = document.getElementById('useTemplateBtn');
    const notesArea = document.getElementById('notes');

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

    function updateView() {
        const selectedClientId = clientSelect.value;
        const selectedClient = clients.find(c => String(c.id) === String(selectedClientId));
        
        if (!selectedClient) {
            waBox.classList.add('hidden');
            waNoPhoneNotice.classList.add('hidden');
            return;
        }

        const phoneFormatted = formatPhone(selectedClient.phone);
        if (!phoneFormatted) {
            waBox.classList.add('hidden');
            waNoPhoneNotice.classList.remove('hidden');
            return;
        }

        waNoPhoneNotice.classList.add('hidden');
        waBox.classList.remove('hidden');

        const templates = getTemplates(selectedClient.name, selectedClient.business_name);
        const selectedType = typeSelect ? typeSelect.value : 'follow_up';
        const currentText = templates[selectedType] || templates['follow_up'];

        waPreview.textContent = currentText;
        waPhoneDisplay.innerHTML = 'Penerima: <strong class="text-slate-800">' + (selectedClient.phone || '-') + '</strong>';
        waDirectBtn.href = 'https://wa.me/' + phoneFormatted + '?text=' + encodeURIComponent(currentText);
    }

    if (clientSelect) clientSelect.addEventListener('change', updateView);
    if (typeSelect) typeSelect.addEventListener('change', updateView);

    if (useTemplateBtn && notesArea) {
        useTemplateBtn.addEventListener('click', function () {
            const selectedClientId = clientSelect.value;
            const selectedClient = clients.find(c => String(c.id) === String(selectedClientId));
            if (!selectedClient) return;
            const templates = getTemplates(selectedClient.name, selectedClient.business_name);
            const selectedType = typeSelect ? typeSelect.value : 'follow_up';
            notesArea.value = templates[selectedType] || '';
            notesArea.focus();
        });
    }

    if (waDirectBtn && notesArea) {
        waDirectBtn.addEventListener('click', function () {
            if (notesArea.value.trim() === '') {
                const selectedClientId = clientSelect.value;
                const selectedClient = clients.find(c => String(c.id) === String(selectedClientId));
                if (!selectedClient) return;
                const templates = getTemplates(selectedClient.name, selectedClient.business_name);
                const selectedType = typeSelect ? typeSelect.value : 'follow_up';
                notesArea.value = '[WhatsApp Dikirim]\n' + (templates[selectedType] || '');
            }
        });
    }

    updateView();
});
</script>
