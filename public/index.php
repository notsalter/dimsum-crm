<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/helpers.php';
require_once __DIR__ . '/../app/lib/flash.php';

// There is nothing to query yet. The connection is opened anyway so a broken
// config fails here and visibly, rather than at the first real query in S2.
$serverVersion = db()->getAttribute(PDO::ATTR_SERVER_VERSION);

$title = 'Beranda';

ob_start();
?>
<h1 class="text-2xl font-semibold tracking-tight">Dimsum Jakarta CRM</h1>
<p class="mt-2 text-slate-600">Foundation slice. No features are wired up yet.</p>

<dl class="mt-6 grid max-w-md grid-cols-2 gap-y-2 rounded-lg border border-slate-200 bg-white p-5 text-sm">
    <dt class="text-slate-500">PHP</dt>
    <dd class="text-right font-medium"><?= e(PHP_VERSION) ?></dd>

    <dt class="text-slate-500">MySQL</dt>
    <dd class="text-right font-medium"><?= e($serverVersion) ?></dd>

    <dt class="text-slate-500">Biaya box</dt>
    <dd class="text-right font-medium"><?= e(rupiah(BOX_FEE)) ?></dd>

    <dt class="text-slate-500">Ambang promo</dt>
    <dd class="text-right font-medium"><?= e(rupiah(PROMO_THRESHOLD)) ?></dd>

    <dt class="text-slate-500">Kapasitas harian</dt>
    <dd class="text-right font-medium"><?= e(DEFAULT_CAPACITY) ?> pcs</dd>
</dl>
<?php
$content = ob_get_clean();

require __DIR__ . '/../app/views/layouts/main.php';
