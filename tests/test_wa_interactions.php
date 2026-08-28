<?php

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/helpers.php';
require_once __DIR__ . '/../app/services/interactions.php';

$failures = [];

function check(string $label, bool $passed, string $detail = ''): void
{
    global $failures;
    echo $passed ? 'PASS  ' : 'FAIL  ', $label;
    if ($detail !== '') {
        echo '  [', $detail, ']';
    }
    echo PHP_EOL;
    if (!$passed) {
        $failures[] = $label;
    }
}

echo "-- WhatsApp Integration & Interaction Templates Test --\n\n";

// 1. format_wa_number
echo "-- 1. format_wa_number --\n";
check('standard local 08 mobile number', format_wa_number('081234567890') === '6281234567890', format_wa_number('081234567890'));
check('dashed number 0812-3456-7890', format_wa_number('0812-3456-7890') === '6281234567890', format_wa_number('0812-3456-7890'));
check('spaced number 0812 3456 7890', format_wa_number('0812 3456 7890') === '6281234567890', format_wa_number('0812 3456 7890'));
check('plus international +6281234567890', format_wa_number('+6281234567890') === '6281234567890', format_wa_number('+6281234567890'));
check('already 62 format 6281234567890', format_wa_number('6281234567890') === '6281234567890', format_wa_number('6281234567890'));
check('null input returns null', format_wa_number(null) === null);
check('empty input returns null', format_wa_number('') === null);
check('invalid letters only returns null', format_wa_number('none') === null);

// 2. wa_link
echo "\n-- 2. wa_link --\n";
$linkNoText = wa_link('081234567890');
check('link without text', $linkNoText === 'https://wa.me/6281234567890', $linkNoText);

$linkWithText = wa_link('081234567890', 'Halo apa kabar?');
check('link with raw text url-encoded', $linkWithText === 'https://wa.me/6281234567890?text=Halo%20apa%20kabar%3F', $linkWithText);

$linkNull = wa_link(null);
check('link with null phone returns #', $linkNull === '#', $linkNull);

// 3. wa_templates
echo "\n-- 3. wa_templates --\n";
$templates = wa_templates('Hendra Wijaya', 'PT Bank Megah Tbk');
check('templates has follow_up key', isset($templates['follow_up']));
check('templates has penawaran key', isset($templates['penawaran']));
check('templates has komplain key', isset($templates['komplain']));
check('templates has lainnya key', isset($templates['lainnya']));
check('follow_up contains PIC name', str_contains($templates['follow_up'], 'Hendra Wijaya'));
check('follow_up contains business name', str_contains($templates['follow_up'], 'PT Bank Megah Tbk'));
check('penawaran contains business name', str_contains($templates['penawaran'], 'PT Bank Megah Tbk'));
check('komplain contains business name', str_contains($templates['komplain'], 'PT Bank Megah Tbk'));

$emptyTemplates = wa_templates('', '');
check('templates handles empty names gracefully', str_contains($emptyTemplates['follow_up'], 'Halo Bapak/Ibu'));

// 4. interaction_clients query includes phone
echo "\n-- 4. interaction_clients query includes phone --\n";
$db = db();
$clients = interaction_clients($db);
check('clients list is non-empty', count($clients) > 0);
check('clients row includes phone key', array_key_exists('phone', $clients[0]));

$foundClientWithPhone = false;
foreach ($clients as $c) {
    if (!empty($c['phone'])) {
        $foundClientWithPhone = true;
        break;
    }
}
check('at least one client has phone in demo dataset', $foundClientWithPhone);

// 5. Template URL Generation for Demo Seed Clients
echo "\n-- 5. WhatsApp links for Seed Clients --\n";
foreach ($clients as $c) {
    if (empty($c['phone'])) continue;
    $t = wa_templates($c['name'], $c['business_name']);
    $url = wa_link($c['phone'], $t['follow_up']);
    check("valid WA link generated for {$c['business_name']}", str_starts_with($url, 'https://wa.me/62') && str_contains($url, '?text='));
}

// 6. Live HTTP Views Verification
echo "\n-- 6. Live HTTP Views Verification --\n";
$cookieFile = tempnam(sys_get_temp_dir(), 'test_wa_live_');
$ch = curl_init('http://dimsum-crm.test/login.php');
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$html = curl_exec($ch);
preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);

if (!empty($m[1])) {
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        '_csrf' => $m[1],
        'email' => 'admin@dimsumjakarta.test',
        'password' => 'DimsumAdmin2026'
    ]));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_exec($ch);

    // Dashboard check
    curl_setopt($ch, CURLOPT_POST, false);
    curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/');
    $dash = curl_exec($ch);
    check('dashboard includes wa.me link for at-risk client', str_contains($dash, 'wa.me/6281255556666'));

    // Client 360 check (CV Kreasi Mandiri, id=4)
    curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/clients/detail.php?id=4');
    $c360 = curl_exec($ch);
    check('client 360 includes direct chat WA link', str_contains($c360, 'wa.me/6281255556666'));
    check('client 360 includes editable waMessageText textarea', str_contains($c360, 'id="waMessageText"'));
    check('client 360 includes resetTemplateBtn', str_contains($c360, 'id="resetTemplateBtn"'));
    check('client 360 includes syncWaLink script logic', str_contains($c360, 'syncWaLink') && str_contains($c360, 'waDirectBtn'));

    // Interaction form check
    curl_setopt($ch, CURLOPT_URL, 'http://dimsum-crm.test/admin/interactions/create.php');
    $iform = curl_exec($ch);
    check('interactions form includes waBox and JS logic', str_contains($iform, 'waBox') && str_contains($iform, 'getTemplates'));
    check('interactions form includes editable waMessageText textarea', str_contains($iform, 'id="waMessageText"'));
    check('interactions form includes resetTemplateBtn', str_contains($iform, 'id="resetTemplateBtn"'));
} else {
    check('admin login token extracted', false);
}

@unlink($cookieFile);

echo "\n";
if ($failures !== []) {
    echo count($failures), " FAILED:\n";
    foreach ($failures as $f) {
        echo "  - $f\n";
    }
    exit(1);
}

echo "all whatsapp interaction tests passed\n";
exit(0);
