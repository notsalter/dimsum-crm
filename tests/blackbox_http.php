<?php

// Executes the HTTP rows of docs/BLACKBOX_TESTS.md against a running server, as a
// browser would: real requests, real cookies, real CSRF tokens, real multipart
// uploads. BBX_BASE must point at a document root of public/, which is what every
// absolute path in the application assumes.

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/rfm.php';

define('BBX_BASE', getenv('BBX_BASE') ?: 'http://dimsum-crm.test');

$db = db();
$failures = [];

function row(string $id, bool $passed, string $actual): void
{
    global $failures;

    echo $id, "\t", $passed ? 'PASS' : 'FAIL', "\t", $actual, PHP_EOL;

    if (!$passed) {
        $failures[] = $id;
    }
}

function jar(string $who): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bbx_' . $who . '.cookie';
}

function req(string $who, string $method, string $path, array $fields = [], array $files = []): array
{
    $ch = curl_init(BBX_BASE . $path);

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => jar($who),
        CURLOPT_COOKIEFILE     => jar($who),
        CURLOPT_TIMEOUT        => 20,
    ];

    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;

        if ($files === []) {
            $options[CURLOPT_POSTFIELDS] = http_build_query($fields);
        } else {
            // A multipart body is required for the upload rows; http_build_query
            // would flatten CURLFile into a filename string.
            $body = [];
            foreach ($fields as $key => $value) {
                $body[$key] = $value;
            }
            foreach ($files as $key => [$file, $mime, $name]) {
                $body[$key] = new CURLFile($file, $mime, $name);
            }
            $options[CURLOPT_POSTFIELDS] = $body;
        }
    }

    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $code     = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerLen = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('cURL gagal untuk ' . $path . ': ' . $error);
    }

    $headers = substr($response, 0, $headerLen);
    $body    = substr($response, $headerLen);

    $location = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m) === 1) {
        $location = trim($m[1]);
    }

    $contentType = '';
    if (preg_match('/^Content-Type:\s*(.+)$/mi', $headers, $m) === 1) {
        $contentType = trim($m[1]);
    }

    return [
        'code'         => $code,
        'location'     => $location,
        'body'         => $body,
        'headers'      => $headers,
        'content_type' => $contentType,
    ];
}

function csrf(string $who, string $path): string
{
    $page = req($who, 'GET', $path);

    if (preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $page['body'], $m) !== 1) {
        throw new RuntimeException('Token CSRF tidak ditemukan pada ' . $path . ' (HTTP ' . $page['code'] . ').');
    }

    return $m[1];
}

// Flash messages are consumed by the next rendered page, so a POST row is read by
// following its redirect once and searching the resulting HTML.
function follow(string $who, array $response): array
{
    $target = $response['location'] === '' ? '/' : $response['location'];

    return req($who, 'GET', $target);
}

function has_text(array $response, string $needle): bool
{
    return str_contains($response['body'], $needle);
}

function found_text(array $response, array $needles): string
{
    $seen = [];
    foreach ($needles as $needle) {
        if (str_contains($response['body'], $needle)) {
            $seen[] = '"' . $needle . '"';
        }
    }

    return $seen === [] ? 'tidak ada pesan yang cocok' : implode(' + ', $seen);
}

function tmpfile_bytes(string $name, string $bytes): string
{
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $name;
    file_put_contents($path, $bytes);

    return $path;
}

function bbx_cleanup(PDO $db): void
{
    // The proofs uploaded by the checkout rows are named at random, so they are
    // collected from the rows about to be deleted rather than by filename pattern.
    $stmt = $db->query(
        "SELECT payment_proof FROM orders
         WHERE payment_proof IS NOT NULL
           AND (invoice_number LIKE 'BBX/%'
                OR user_id IN (SELECT id FROM users WHERE email LIKE '%@bbx.test'))"
    );

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $proof) {
        $path = __DIR__ . '/../storage/payment_proofs/' . basename((string) $proof);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    $db->exec("DELETE FROM orders WHERE invoice_number LIKE 'BBX/%'");
    $db->exec("DELETE FROM client_interactions WHERE notes LIKE 'BBX %'");
    $db->exec("DELETE FROM users WHERE email LIKE '%@bbx.test'");
    $db->exec("DELETE FROM production_capacities WHERE capacity_date LIKE '2099-%'");

    foreach (glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bbx_*.cookie') ?: [] as $cookie) {
        @unlink($cookie);
    }
}

bbx_cleanup($db);

// A one-pixel PNG and a minimal PDF, so the MIME sniff in app/lib/upload.php sees
// real file signatures rather than a renamed text file.
$pngBytes = base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='
);
$pngFile = tmpfile_bytes('bbx_proof.png', $pngBytes);
$pdfFile = tmpfile_bytes('bbx_proof.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");
$phpFile = tmpfile_bytes('bbx_exploit.php', "<?php echo 'pwned'; ?>\n");
$bigFile = tmpfile_bytes('bbx_big.png', $pngBytes . str_repeat('A', 2 * 1024 * 1024));

$siomayId = (int) $db->query("SELECT id FROM products WHERE name = 'Siomay' LIMIT 1")->fetchColumn();
$lumpiaId = (int) $db->query("SELECT id FROM products WHERE name = 'Lumpia' LIMIT 1")->fetchColumn();

$stmt = $db->prepare('SELECT id FROM products WHERE name = ? LIMIT 1');
$stmt->execute([LARGE_BOX_PRODUCT_NAME]);
$boxId = (int) $stmt->fetchColumn();

$deliveryDate = date('Y-m-d', strtotime('+21 days'));

try {
    // ---------- A. Registrasi akun klien (PRD §8.1) ----------

    $token = csrf('newclient', '/register.php');
    $valid = [
        '_csrf'                 => $token,
        'name'                  => 'Budi Utomo',
        'business_name'         => 'PT Sinar Abadi',
        'email'                 => 'budi@bbx.test',
        'phone'                 => '081234567890',
        'company_address'       => 'Jl. Melati No. 12, Jakarta Selatan',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = req('newclient', 'POST', '/register.php', $valid);
    $stmt = $db->prepare('SELECT id, role, phone, company_address FROM users WHERE email = ?');
    $stmt->execute(['budi@bbx.test']);
    $created = $stmt->fetch();
    $dashboard = follow('newclient', $response);
    row('A1', $response['code'] === 302 && $response['location'] === '/klien/'
        && $created !== false && $created['role'] === 'client'
        && $dashboard['code'] === 200 && has_text($dashboard, 'Pendaftaran berhasil'),
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', users.role = '
        . ($created['role'] ?? 'TIDAK ADA') . ', dashboard HTTP ' . $dashboard['code']
        . ', flash ' . found_text($dashboard, ['Pendaftaran berhasil. Selamat datang, Budi Utomo.']));

    $response = req('dup', 'POST', '/register.php', array_merge($valid, ['_csrf' => csrf('dup', '/register.php')]));
    $page = follow('dup', $response);
    $countStmt = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
    $countStmt->execute(['budi@bbx.test']);
    row('A2', $response['location'] === '/register.php'
        && has_text($page, 'Email tersebut sudah terdaftar.') && (int) $countStmt->fetchColumn() === 1,
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', flash '
        . found_text($page, ['Email tersebut sudah terdaftar.']) . ', baris users untuk email itu = 1');

    $response = req('short', 'POST', '/register.php', array_merge($valid, [
        '_csrf'                 => csrf('short', '/register.php'),
        'email'                 => 'pendek@bbx.test',
        'password'              => 'pass1',
        'password_confirmation' => 'pass1',
    ]));
    $page = follow('short', $response);
    $countStmt->execute(['pendek@bbx.test']);
    row('A3', has_text($page, 'Password minimal 8 karakter.') && (int) $countStmt->fetchColumn() === 0,
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', flash '
        . found_text($page, ['Password minimal 8 karakter.']) . ', akun tidak dibuat');

    $response = req('empty', 'POST', '/register.php', [
        '_csrf'                 => csrf('empty', '/register.php'),
        'name'                  => '',
        'business_name'         => '   ',
        'email'                 => '',
        'phone'                 => '',
        'company_address'       => '',
        'password'              => '',
        'password_confirmation' => '',
    ]);
    $page = follow('empty', $response);
    row('A4', has_text($page, 'Nama PIC wajib diisi.') && has_text($page, 'Nama perusahaan wajib diisi.')
        && has_text($page, 'Email wajib diisi.') && has_text($page, 'Password minimal 8 karakter.'),
        'flash ' . found_text($page, ['Nama PIC wajib diisi.', 'Nama perusahaan wajib diisi.', 'Email wajib diisi.', 'Password minimal 8 karakter.']));

    $response = req('bademail', 'POST', '/register.php', array_merge($valid, [
        '_csrf' => csrf('bademail', '/register.php'),
        'email' => 'budi.sinarabadi',
    ]));
    $page = follow('bademail', $response);
    row('A5', has_text($page, 'Format email tidak valid.') && has_text($page, 'value="budi.sinarabadi"'),
        'flash ' . found_text($page, ['Format email tidak valid.'])
        . ', nilai email dipertahankan di form: ' . (has_text($page, 'value="budi.sinarabadi"') ? 'ya' : 'tidak'));

    $response = req('mismatch', 'POST', '/register.php', array_merge($valid, [
        '_csrf'                 => csrf('mismatch', '/register.php'),
        'email'                 => 'beda@bbx.test',
        'password_confirmation' => 'password999',
    ]));
    $page = follow('mismatch', $response);
    $countStmt->execute(['beda@bbx.test']);
    row('A6', has_text($page, 'Konfirmasi password tidak sama.') && (int) $countStmt->fetchColumn() === 0,
        'flash ' . found_text($page, ['Konfirmasi password tidak sama.']) . ', akun tidak dibuat');

    $response = req('nocsrf', 'POST', '/register.php', array_merge($valid, [
        '_csrf' => 'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff',
        'email' => 'nocsrf@bbx.test',
    ]));
    $countStmt->execute(['nocsrf@bbx.test']);
    row('A7', $response['code'] === 403 && (int) $countStmt->fetchColumn() === 0,
        'HTTP ' . $response['code'] . ': ' . trim($response['body']) . ' | akun tidak dibuat');

    // ---------- B. Login & kontrol akses (PRD §2.1, §6) ----------

    $response = req('client', 'POST', '/login.php', [
        '_csrf'    => csrf('client', '/login.php'),
        'email'    => 'anton@berkahjaya.test',
        'password' => 'password123',
    ]);
    $page = follow('client', $response);
    row('B1', $response['code'] === 302 && $response['location'] === '/klien/' && $page['code'] === 200,
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', dashboard klien HTTP ' . $page['code']
        . ', flash ' . found_text($page, ['Selamat datang, Anton Wijaya.']));

    $response = req('admin', 'POST', '/login.php', [
        '_csrf'    => csrf('admin', '/login.php'),
        'email'    => 'admin@dimsumjakarta.test',
        'password' => 'DimsumAdmin2026',
    ]);
    $page = follow('admin', $response);
    row('B2', $response['code'] === 302 && $response['location'] === '/admin/' && $page['code'] === 200,
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', dashboard admin HTTP ' . $page['code']
        . ', flash ' . found_text($page, ['Selamat datang, Administrator.']));

    $response = req('wrongpw', 'POST', '/login.php', [
        '_csrf'    => csrf('wrongpw', '/login.php'),
        'email'    => 'anton@berkahjaya.test',
        'password' => 'passwordsalah',
    ]);
    $page = follow('wrongpw', $response);
    $guarded = req('wrongpw', 'GET', '/klien/');
    row('B3', $response['location'] === '/login.php' && has_text($page, 'Email atau password salah.')
        && $guarded['code'] === 302 && $guarded['location'] === '/login.php',
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', flash '
        . found_text($page, ['Email atau password salah.'])
        . ', /klien/ setelah itu HTTP ' . $guarded['code'] . ' -> ' . $guarded['location']);

    $response = req('unknown', 'POST', '/login.php', [
        '_csrf'    => csrf('unknown', '/login.php'),
        'email'    => 'tidakada@bbx.test',
        'password' => 'password123',
    ]);
    $page = follow('unknown', $response);
    row('B4', has_text($page, 'Email atau password salah.'),
        'flash ' . found_text($page, ['Email atau password salah.'])
        . ' — identik dengan B3, sehingga form tidak membocorkan akun mana yang ada');

    $guest = req('guest', 'GET', '/klien/checkout.php');
    $guestAdmin = req('guest', 'GET', '/admin/orders/');
    $guestProof = req('guest', 'GET', '/proof.php?order_id=1');
    $guestInvoice = req('guest', 'GET', '/invoice.php?id=1');
    row('B5', $guest['code'] === 302 && $guest['location'] === '/login.php'
        && $guestAdmin['code'] === 302 && $guestAdmin['location'] === '/login.php'
        && $guestProof['location'] === '/login.php' && $guestInvoice['location'] === '/login.php',
        '/klien/checkout.php ' . $guest['code'] . '->' . $guest['location']
        . ', /admin/orders/ ' . $guestAdmin['code'] . '->' . $guestAdmin['location']
        . ', /proof.php ' . $guestProof['code'] . '->' . $guestProof['location']
        . ', /invoice.php ' . $guestInvoice['code'] . '->' . $guestInvoice['location']);

    $forbidden = [];
    foreach (['/admin/', '/admin/orders/', '/admin/capacity/', '/admin/products/', '/admin/interactions/', '/admin/clients/detail.php?id=1'] as $adminPath) {
        $probe = req('client', 'GET', $adminPath);
        $forbidden[] = $adminPath . ' ' . $probe['code'];
    }
    row('B6', !in_array(false, array_map(static fn ($entry) => str_ends_with($entry, ' 403'), $forbidden), true),
        'klien login mengakses area admin: ' . implode(', ', $forbidden));

    $probe = req('admin', 'GET', '/klien/checkout.php');
    row('B7', $probe['code'] === 403,
        'admin mengakses /klien/checkout.php: HTTP ' . $probe['code'] . ' — ' . trim(strip_tags($probe['body'])));

    $probe = req('client', 'GET', '/login.php');
    row('B8', $probe['code'] === 302 && $probe['location'] === '/klien/',
        'klien yang sudah login membuka /login.php: HTTP ' . $probe['code'] . ' -> ' . $probe['location']);

    $response = req('wrongpw', 'POST', '/logout.php', ['_csrf' => csrf('wrongpw', '/login.php')]);
    $logoutClient = req('client', 'POST', '/logout.php', ['_csrf' => csrf('client', '/klien/')]);
    $afterLogout = req('client', 'GET', '/klien/orders/');
    row('B9', $logoutClient['code'] === 302 && $afterLogout['code'] === 302 && $afterLogout['location'] === '/login.php',
        'logout HTTP ' . $logoutClient['code'] . ' -> ' . $logoutClient['location']
        . ', /klien/orders/ setelah logout HTTP ' . $afterLogout['code'] . ' -> ' . $afterLogout['location']);

    // Log the client back in for the checkout rows below.
    req('client', 'POST', '/login.php', [
        '_csrf'    => csrf('client', '/login.php'),
        'email'    => 'anton@berkahjaya.test',
        'password' => 'password123',
    ]);
    $clientId = (int) $db->query("SELECT id FROM users WHERE email = 'anton@berkahjaya.test'")->fetchColumn();

    // ---------- D. Checkout, promo & rekomputasi server (PRD §2.2, §3.3, §8.2) ----------

    $ordersBefore = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                          => csrf('client', '/klien/checkout.php'),
        'quantities[' . $siomayId . ']'  => '4',
        'quantities[' . $lumpiaId . ']'  => '1',
        'delivery_date'                  => $deliveryDate,
        'delivery_method'                => 'Pickup',
        'notes'                          => 'BBX pesanan uji non-promo',
        'total_amount'                   => '1',
        'total_pcs'                      => '1',
        'status'                         => 'Selesai',
    ], ['payment_proof' => [$pngFile, 'image/png', 'struk-transfer.png']]);
    $page = follow('client', $response);

    $stmt = $db->prepare(
        "SELECT id, invoice_number, total_amount, total_pcs, status, promo_applied, payment_proof
         FROM orders WHERE notes = 'BBX pesanan uji non-promo' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute();
    $plainOrder = $stmt->fetch();
    row('D1', $plainOrder !== false && $plainOrder['total_amount'] === '22000.00'
        && (int) $plainOrder['total_pcs'] === 5 && $plainOrder['status'] === 'Menunggu Verifikasi'
        && (int) $plainOrder['promo_applied'] === 0 && $response['location'] === '/klien/',
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', ' . $plainOrder['invoice_number']
        . ' total_amount = ' . $plainOrder['total_amount'] . ', total_pcs = ' . $plainOrder['total_pcs']
        . ', status = ' . $plainOrder['status'] . ', promo_applied = ' . $plainOrder['promo_applied']
        . ' (total_amount=1, total_pcs=1, status=Selesai yang dikirim klien diabaikan)');

    row('D2', has_text($page, $plainOrder['invoice_number']) && has_text($page, 'Rp 22.000'),
        'flash: ' . (preg_match('/Pesanan (INV[^ ]+) diterima sebesar (Rp [\d.]+)\. Menunggu verifikasi pembayaran\./', strip_tags($page['body']), $m) === 1
            ? $m[0] : 'pola flash tidak ditemukan'));

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                         => csrf('client', '/klien/checkout.php'),
        'quantities[' . $lumpiaId . ']' => '30',
        'delivery_date'                 => $deliveryDate,
        'delivery_method'               => 'GoSend',
        'notes'                         => 'BBX pesanan uji promo',
    ], ['payment_proof' => [$pdfFile, 'application/pdf', 'struk-transfer.pdf']]);
    $stmt = $db->prepare(
        "SELECT id, invoice_number, total_amount, total_pcs, promo_applied, payment_proof
         FROM orders WHERE notes = 'BBX pesanan uji promo' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute();
    $promoOrder = $stmt->fetch();
    $itemStmt = $db->prepare(
        'SELECT p.name, oi.quantity, oi.subtotal FROM order_items oi
         JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.id'
    );
    $itemStmt->execute([$promoOrder['id']]);
    $promoLines = $itemStmt->fetchAll();
    row('D3', $promoOrder['total_amount'] === '150000.00' && (int) $promoOrder['promo_applied'] === 1
        && count($promoLines) === 2 && $promoLines[1]['name'] === LARGE_BOX_PRODUCT_NAME
        && $promoLines[1]['subtotal'] === '0.00' && (int) $promoOrder['total_pcs'] === 30,
        $promoOrder['invoice_number'] . ' total_amount = ' . $promoOrder['total_amount']
        . ', promo_applied = ' . $promoOrder['promo_applied'] . ', total_pcs = ' . $promoOrder['total_pcs']
        . ', baris: ' . implode(' | ', array_map(
            static fn ($line) => $line['name'] . ' x' . $line['quantity'] . ' = ' . $line['subtotal'],
            $promoLines
        )));

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                         => csrf('client', '/klien/checkout.php'),
        'quantities[' . $siomayId . ']' => '36',
        'quantities[' . $lumpiaId . ']' => '1',
        'delivery_date'                 => $deliveryDate,
        'delivery_method'               => 'Kurir Toko',
        'notes'                         => 'BBX pesanan uji ambang bawah',
    ], ['payment_proof' => [$pngFile, 'image/png', 'struk.png']]);
    $stmt = $db->prepare(
        "SELECT invoice_number, total_amount, total_pcs, promo_applied FROM orders
         WHERE notes = 'BBX pesanan uji ambang bawah' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute();
    $edgeOrder = $stmt->fetch();
    row('D4', $edgeOrder['total_amount'] === '157000.00' && (int) $edgeOrder['promo_applied'] === 0
        && (int) $edgeOrder['total_pcs'] === 37,
        $edgeOrder['invoice_number'] . ' total_amount = ' . $edgeOrder['total_amount']
        . ' (food 149.000 + box 8.000), promo_applied = ' . $edgeOrder['promo_applied']
        . ', total_pcs = ' . $edgeOrder['total_pcs']);

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                      => csrf('client', '/klien/checkout.php'),
        'quantities[' . $boxId . ']' => '1',
        'delivery_date'              => $deliveryDate,
        'delivery_method'            => 'Pickup',
        'notes'                      => 'BBX kemasan promo sebagai item',
    ], ['payment_proof' => [$pngFile, 'image/png', 'struk.png']]);
    $page = follow('client', $response);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE notes = 'BBX kemasan promo sebagai item'");
    $countStmt->execute();
    row('D5', $response['location'] === '/klien/checkout.php'
        && has_text($page, 'Kemasan promo tidak dapat dipesan sebagai item.') && (int) $countStmt->fetchColumn() === 0,
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', flash '
        . found_text($page, ['Kemasan promo tidak dapat dipesan sebagai item.']) . ', pesanan tidak dibuat');

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'           => csrf('client', '/klien/checkout.php'),
        'delivery_date'   => $deliveryDate,
        'delivery_method' => 'Pickup',
        'notes'           => 'BBX keranjang kosong',
    ], ['payment_proof' => [$pngFile, 'image/png', 'struk.png']]);
    $page = follow('client', $response);
    row('D6', has_text($page, 'Keranjang kosong.'), 'flash ' . found_text($page, ['Keranjang kosong.']));

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                         => csrf('client', '/klien/checkout.php'),
        'quantities[' . $siomayId . ']' => '5',
        'delivery_date'                 => $deliveryDate,
        'delivery_method'               => 'Pickup',
        'notes'                         => 'BBX tanpa bukti bayar',
    ]);
    $page = follow('client', $response);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE notes = 'BBX tanpa bukti bayar'");
    $countStmt->execute();
    row('D7', has_text($page, 'Bukti pembayaran wajib diunggah.') && (int) $countStmt->fetchColumn() === 0,
        'flash ' . found_text($page, ['Bukti pembayaran wajib diunggah.']) . ', pesanan tidak dibuat');

    $capacityApi = req('client', 'GET', '/klien/api/capacity.php');
    $capacityJson = json_decode($capacityApi['body'], true);
    $fullDates = array_values(array_filter($capacityJson['dates'] ?? [], static fn ($d) => $d['is_full']));
    row('D8', $capacityApi['code'] === 200 && ($capacityJson['success'] ?? false) === true
        && count($capacityJson['dates'] ?? []) === 60,
        'HTTP ' . $capacityApi['code'] . ' ' . $capacityApi['content_type'] . ', ' . count($capacityJson['dates'] ?? [])
        . ' tanggal dikembalikan, tanggal penuh (is_full): '
        . ($fullDates === [] ? 'tidak ada' : implode(', ', array_map(
            static fn ($d) => $d['date'] . ' (' . $d['booked_pcs'] . '/' . $d['max_pcs'] . ')',
            $fullDates
        ))));

    // ---------- F. Unggah bukti bayar & akses berkas (PRD §2.1) ----------

    $proofName = (string) $plainOrder['payment_proof'];
    $proofPath = __DIR__ . '/../storage/payment_proofs/' . $proofName;
    row('F1', preg_match('/^[a-f0-9]{32}\.png$/', $proofName) === 1 && is_file($proofPath)
        && $proofName !== 'struk-transfer.png',
        'orders.payment_proof = ' . $proofName . ' (nama asli "struk-transfer.png" tidak dipakai), berkas ada di storage/payment_proofs/, di luar document root public/');

    $webProbe = req('guest', 'GET', '/storage/payment_proofs/' . $proofName);
    $webProbe2 = req('guest', 'GET', '/../storage/payment_proofs/' . $proofName);
    row('F2', $webProbe['code'] === 404,
        'akses langsung /storage/payment_proofs/' . substr($proofName, 0, 8) . '... : HTTP '
        . $webProbe['code'] . '; lintas direktori: HTTP ' . $webProbe2['code']);

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                         => csrf('client', '/klien/checkout.php'),
        'quantities[' . $siomayId . ']' => '5',
        'delivery_date'                 => $deliveryDate,
        'delivery_method'               => 'Pickup',
        'notes'                         => 'BBX mime salah',
    ], ['payment_proof' => [$phpFile, 'image/png', 'exploit.php']]);
    $page = follow('client', $response);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE notes = 'BBX mime salah'");
    $countStmt->execute();
    row('F3', has_text($page, 'Format bukti pembayaran harus JPG, PNG, atau PDF.') && (int) $countStmt->fetchColumn() === 0,
        'unggah exploit.php dengan Content-Type image/png yang dipalsukan: flash '
        . found_text($page, ['Format bukti pembayaran harus JPG, PNG, atau PDF.'])
        . ', pesanan tidak dibuat (MIME dibaca dari isi berkas, bukan dari nama atau header)');

    $response = req('client', 'POST', '/klien/checkout.php', [
        '_csrf'                         => csrf('client', '/klien/checkout.php'),
        'quantities[' . $siomayId . ']' => '5',
        'delivery_date'                 => $deliveryDate,
        'delivery_method'               => 'Pickup',
        'notes'                         => 'BBX ukuran berlebih',
    ], ['payment_proof' => [$bigFile, 'image/png', 'besar.png']]);
    $page = follow('client', $response);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE notes = 'BBX ukuran berlebih'");
    $countStmt->execute();
    row('F4', has_text($page, 'Ukuran bukti pembayaran maksimal 2 MB.') && (int) $countStmt->fetchColumn() === 0,
        'unggah berkas ' . round(filesize($bigFile) / 1048576, 2) . ' MB: flash '
        . found_text($page, ['Ukuran bukti pembayaran maksimal 2 MB.']) . ', pesanan tidak dibuat');

    $orderId = (int) $plainOrder['id'];

    $own = req('client', 'GET', '/proof.php?order_id=' . $orderId);
    row('F5', $own['code'] === 200 && $own['content_type'] === 'image/png'
        && str_contains($own['headers'], 'Content-Disposition: inline'),
        'pemilik: HTTP ' . $own['code'] . ', Content-Type: ' . $own['content_type']
        . ', ' . strlen($own['body']) . ' byte disajikan');

    $other = req('newclient', 'GET', '/proof.php?order_id=' . $orderId);
    row('F6', $other['code'] === 404 && $other['body'] === '',
        'klien lain: HTTP ' . $other['code'] . ', body kosong (404 dipakai, bukan 403, agar keberadaan pesanan tidak terkonfirmasi)');

    $byAdmin = req('admin', 'GET', '/proof.php?order_id=' . $orderId);
    row('F7', $byAdmin['code'] === 200 && $byAdmin['content_type'] === 'image/png',
        'admin: HTTP ' . $byAdmin['code'] . ', Content-Type: ' . $byAdmin['content_type']);

    $bogus = req('client', 'GET', '/proof.php?order_id=abc');
    $missing = req('client', 'GET', '/proof.php?order_id=99999999');
    row('F8', $bogus['code'] === 404 && $missing['code'] === 404,
        'order_id=abc: HTTP ' . $bogus['code'] . ', order_id=99999999: HTTP ' . $missing['code']);

    // ---------- G. Alur penolakan & unggah ulang lewat HTTP (PRD §8.4) ----------

    require_once __DIR__ . '/../app/services/orders.php';
    reject_order($db, $orderId, 'Nominal transfer tidak sesuai dengan tagihan');

    $detail = req('client', 'GET', '/klien/orders/detail.php?id=' . $orderId);
    row('G1', $detail['code'] === 200 && has_text($detail, 'Nominal transfer tidak sesuai dengan tagihan')
        && has_text($detail, 'name="payment_proof"'),
        'HTTP ' . $detail['code'] . ', alasan penolakan tampil di halaman klien: '
        . (has_text($detail, 'Nominal transfer tidak sesuai dengan tagihan') ? 'ya' : 'tidak')
        . ', form unggah ulang tersedia: ' . (has_text($detail, 'name="payment_proof"') ? 'ya' : 'tidak'));

    $response = req('client', 'POST', '/klien/reupload.php', [
        '_csrf'    => csrf('client', '/klien/orders/detail.php?id=' . $orderId),
        'order_id' => (string) $orderId,
    ], ['payment_proof' => [$pdfFile, 'application/pdf', 'struk-baru.pdf']]);
    $page = follow('client', $response);
    $stmt = $db->prepare('SELECT status, payment_proof, rejection_reason FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $reup = $stmt->fetch();
    row('G2', $reup['status'] === 'Menunggu Verifikasi' && $reup['rejection_reason'] === null
        && $reup['payment_proof'] !== $proofName
        && has_text($page, 'Bukti pembayaran berhasil diunggah ulang'),
        'status = ' . $reup['status'] . ', rejection_reason = ' . var_export($reup['rejection_reason'], true)
        . ', payment_proof baru = ' . $reup['payment_proof'] . ', flash '
        . found_text($page, ['Bukti pembayaran berhasil diunggah ulang dan menunggu verifikasi.']));

    $response = req('newclient', 'POST', '/klien/reupload.php', [
        '_csrf'    => csrf('newclient', '/klien/'),
        'order_id' => (string) $orderId,
    ], ['payment_proof' => [$pngFile, 'image/png', 'curi.png']]);
    $page = follow('newclient', $response);
    row('G3', has_text($page, 'Pesanan tidak ditemukan.'),
        'klien lain mencoba unggah ulang pesanan bukan miliknya: flash '
        . found_text($page, ['Pesanan tidak ditemukan.']));

    $getReupload = req('client', 'GET', '/klien/reupload.php');
    row('G4', $getReupload['code'] === 405, '/klien/reupload.php lewat GET: HTTP ' . $getReupload['code']);

    // The whole point of this row: PRD §8.4 gives Admin verify and reject, and
    // §5.3 gives Admin every status change. Nothing under public/ posts to them.
    $adminDetail = req('admin', 'GET', '/admin/orders/detail.php?id=' . $orderId);
    $hasVerifyForm = preg_match('/<form[^>]*>/i', $adminDetail['body']) === 1;
    $publicCalls = [];
    $publicDir = realpath(__DIR__ . '/../public');
    foreach (['verify_order', 'reject_order', 'cancel_order', 'complete_order', 'transition_order'] as $fn) {
        $found = false;
        $rdi = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($publicDir));
        foreach ($rdi as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                if (str_contains(file_get_contents($file->getPathname()), $fn . '(')) {
                    $found = true;
                    break;
                }
            }
        }
        if ($found) {
            $publicCalls[] = $fn;
        }
    }
    row('G5', $hasVerifyForm && $publicCalls !== [],
        'HTTP ' . $adminDetail['code'] . ' pada /admin/orders/detail.php; <form> pada halaman: '
        . ($hasVerifyForm ? 'ada' : 'TIDAK ADA')
        . '; fungsi transisi yang dipanggil dari public/: '
        . ($publicCalls === [] ? 'TIDAK ADA (verify_order, reject_order, cancel_order, complete_order, transition_order tidak terjangkau lewat HTTP)' : implode(', ', $publicCalls)));

    // ---------- I. Invoice (PRD §8.5) ----------

    $promoOrderId = (int) $promoOrder['id'];

    $inv = req('client', 'GET', '/invoice.php?id=' . $promoOrderId);
    row('I1', $inv['code'] === 200 && has_text($inv, $promoOrder['invoice_number'])
        && has_text($inv, 'Bank BCA') && has_text($inv, '1234567890')
        && has_text($inv, LARGE_BOX_PRODUCT_NAME),
        'HTTP ' . $inv['code'] . ', ' . strlen($inv['body']) . ' byte; memuat '
        . $promoOrder['invoice_number'] . ', rekening Bank BCA 1234567890, baris "'
        . LARGE_BOX_PRODUCT_NAME . '"');

    row('I2', has_text($inv, '@media print') && has_text($inv, 'no-print'),
        'CSS @media print ada: ' . (has_text($inv, '@media print') ? 'ya' : 'tidak')
        . ', kelas .no-print pada elemen navigasi/tombol: ' . (has_text($inv, 'no-print') ? 'ya' : 'tidak'));

    $invOther = req('newclient', 'GET', '/invoice.php?id=' . $promoOrderId);
    row('I3', $invOther['code'] === 404 && !has_text($invOther, $promoOrder['invoice_number']),
        'klien lain: HTTP ' . $invOther['code'] . ', nomor invoice tidak muncul di body: '
        . (has_text($invOther, $promoOrder['invoice_number']) ? 'MUNCUL' : 'tidak'));

    $invAdmin = req('admin', 'GET', '/invoice.php?id=' . $promoOrderId);
    row('I4', $invAdmin['code'] === 200 && has_text($invAdmin, $promoOrder['invoice_number']),
        'admin: HTTP ' . $invAdmin['code'] . ', memuat ' . $promoOrder['invoice_number']);

    $invPlain = req('client', 'GET', '/invoice.php?id=' . $orderId);
    row('I5', $invPlain['code'] === 200 && has_text($invPlain, 'Rp 1.000'),
        'pesanan non-promo: HTTP ' . $invPlain['code'] . ', biaya kemasan turunan Rp 1.000 tampil: '
        . (has_text($invPlain, 'Rp 1.000') ? 'ya' : 'tidak'));

    $invBogus = req('client', 'GET', '/invoice.php?id=abc');
    row('I6', $invBogus['code'] === 404, '/invoice.php?id=abc: HTTP ' . $invBogus['code']);

    // ---------- J. Log interaksi lewat HTTP (PRD §8.6) ----------

    $response = req('admin', 'POST', '/admin/interactions/create.php', [
        '_csrf'            => csrf('admin', '/admin/interactions/create.php'),
        'user_id'          => (string) $clientId,
        'interaction_type' => 'follow_up',
        'notes'            => 'BBX follow-up penawaran katering rapat direksi',
    ]);
    $page = follow('admin', $response);
    $stmt = $db->prepare(
        "SELECT user_id, admin_id, interaction_type FROM client_interactions
         WHERE notes = 'BBX follow-up penawaran katering rapat direksi' LIMIT 1"
    );
    $stmt->execute();
    $logged = $stmt->fetch();
    $adminId = (int) $db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    row('J1', $response['location'] === '/admin/interactions/' && $logged !== false
        && (int) $logged['admin_id'] === $adminId && (int) $logged['user_id'] === $clientId
        && has_text($page, 'BBX follow-up penawaran katering rapat direksi'),
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', tersimpan dengan admin_id = '
        . $logged['admin_id'] . ', user_id = ' . $logged['user_id']
        . ', muncul di daftar /admin/interactions/: ' . (has_text($page, 'BBX follow-up') ? 'ya' : 'tidak'));

    $response = req('admin', 'POST', '/admin/interactions/create.php', [
        '_csrf'            => csrf('admin', '/admin/interactions/create.php'),
        'user_id'          => (string) $clientId,
        'interaction_type' => 'promo_pribadi',
        'notes'            => 'BBX jenis di luar whitelist',
    ]);
    $page = follow('admin', $response);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM client_interactions WHERE notes = 'BBX jenis di luar whitelist'");
    $countStmt->execute();
    row('J2', has_text($page, 'Jenis interaksi tidak valid.') && (int) $countStmt->fetchColumn() === 0,
        'flash ' . found_text($page, ['Jenis interaksi tidak valid.']) . ', tidak tersimpan');

    $response = req('admin', 'POST', '/admin/interactions/create.php', [
        '_csrf'            => csrf('admin', '/admin/interactions/create.php'),
        'user_id'          => (string) $clientId,
        'interaction_type' => 'komplain',
        'notes'            => '   ',
    ]);
    $page = follow('admin', $response);
    row('J3', has_text($page, 'Catatan interaksi wajib diisi.'),
        'flash ' . found_text($page, ['Catatan interaksi wajib diisi.']));

    $response = req('admin', 'POST', '/admin/clients/detail.php?id=' . $clientId, [
        '_csrf'            => csrf('admin', '/admin/clients/detail.php?id=' . $clientId),
        'interaction_type' => 'komplain',
        'notes'            => 'BBX komplain dicatat dari Profil 360',
    ]);
    $page = follow('admin', $response);
    row('J4', $response['location'] === '/admin/clients/detail.php?id=' . $clientId
        && has_text($page, 'BBX komplain dicatat dari Profil 360')
        && has_text($page, 'BBX follow-up penawaran katering rapat direksi'),
        'HTTP ' . $response['code'] . ' -> ' . $response['location']
        . '; Profil 360 menampilkan interaksi baru dan riwayat sebelumnya pada satu halaman: '
        . (has_text($page, 'BBX komplain dicatat dari Profil 360') && has_text($page, 'BBX follow-up') ? 'ya' : 'tidak'));

    $clientProbe = req('client', 'GET', '/klien/orders/');
    row('J5', $clientProbe['code'] === 200 && !has_text($clientProbe, 'BBX komplain dicatat dari Profil 360'),
        'halaman klien HTTP ' . $clientProbe['code'] . ', memuat catatan interaksi admin: '
        . (has_text($clientProbe, 'BBX komplain') ? 'YA — bocor' : 'tidak'));

    // ---------- E. Override kapasitas lewat HTTP (PRD §4) ----------

    $overrideDate = date('Y-m-d', strtotime('+45 days'));

    $response = req('admin', 'POST', '/admin/capacity/override.php', [
        '_csrf'    => csrf('admin', '/admin/capacity/override.php?date=' . $overrideDate),
        'date'     => $overrideDate,
        'max_pcs'  => '450',
        'reason'   => 'BBX tambahan shift malam untuk acara korporat',
    ]);
    $page = follow('admin', $response);
    $stmt = $db->prepare('SELECT max_pcs, override_reason FROM production_capacities WHERE capacity_date = ?');
    $stmt->execute([$overrideDate]);
    $cap = $stmt->fetch();
    row('E1', $response['location'] === '/admin/capacity/' && (int) $cap['max_pcs'] === 450
        && $cap['override_reason'] === 'BBX tambahan shift malam untuk acara korporat',
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', max_pcs = ' . $cap['max_pcs']
        . ', override_reason tersimpan: "' . $cap['override_reason'] . '"');

    $response = req('admin', 'POST', '/admin/capacity/override.php', [
        '_csrf'   => csrf('admin', '/admin/capacity/override.php?date=' . $overrideDate),
        'date'    => $overrideDate,
        'max_pcs' => '600',
        'reason'  => '   ',
    ]);
    $page = follow('admin', $response);
    $stmt->execute([$overrideDate]);
    row('E2', has_text($page, 'Alasan override wajib diisi.') && (int) $stmt->fetch()['max_pcs'] === 450,
        'flash ' . found_text($page, ['Alasan override wajib diisi.']) . ', max_pcs tetap 450');

    $response = req('admin', 'POST', '/admin/capacity/override.php', [
        '_csrf'   => csrf('admin', '/admin/capacity/override.php?date=' . $overrideDate),
        'date'    => $overrideDate,
        'max_pcs' => '-50',
        'reason'  => 'BBX plafon negatif',
    ]);
    $page = follow('admin', $response);
    $stmt->execute([$overrideDate]);
    row('E3', has_text($page, 'Plafon baru harus berupa bilangan bulat non-negatif.') && (int) $stmt->fetch()['max_pcs'] === 450,
        'flash ' . found_text($page, ['Plafon baru harus berupa bilangan bulat non-negatif.']) . ', max_pcs tetap 450');

    $capacityList = req('admin', 'GET', '/admin/capacity/');
    row('E4', $capacityList['code'] === 200 && has_text($capacityList, '450'),
        'HTTP ' . $capacityList['code'] . ', daftar kapasitas 60 hari menampilkan plafon 450 hasil override: '
        . (has_text($capacityList, '450') ? 'ya' : 'tidak'));

    // ---------- K. Dashboard analitik & rekalkulasi RFM lewat HTTP (PRD §9) ----------

    $before = (string) $db->query('SELECT MAX(calculated_at) FROM crm_rfm_metrics')->fetchColumn();
    sleep(1);
    $response = req('admin', 'POST', '/admin/index.php', ['_csrf' => csrf('admin', '/admin/')]);
    $page = follow('admin', $response);
    $after = (string) $db->query('SELECT MAX(calculated_at) FROM crm_rfm_metrics')->fetchColumn();
    row('K1', $response['location'] === '/admin/' && $after !== $before
        && preg_match('/Segmentasi RFM berhasil dihitung ulang \((\d+) klien diproses\)/', strip_tags($page['body']), $m) === 1,
        'HTTP ' . $response['code'] . ' -> ' . $response['location'] . ', flash: "'
        . ($m[0] ?? 'pola tidak ditemukan') . '", calculated_at ' . $before . ' -> ' . $after);

    $dashboard = req('admin', 'GET', '/admin/');
    $tierCounts = [];
    foreach (['Gold', 'Silver', 'Bronze'] as $tier) {
        $tierCounts[] = $tier . (has_text($dashboard, $tier) ? ' tampil' : ' TIDAK TAMPIL');
    }
    row('K2', $dashboard['code'] === 200 && has_text($dashboard, 'Gold') && has_text($dashboard, 'Silver')
        && has_text($dashboard, 'Bronze') && has_text($dashboard, 'At-Risk'),
        'HTTP ' . $dashboard['code'] . ', ' . implode(', ', $tierCounts)
        . ', daftar At-Risk: ' . (has_text($dashboard, 'At-Risk') ? 'tampil' : 'TIDAK TAMPIL'));

    $queue = req('admin', 'GET', '/admin/orders/');
    row('K3', $queue['code'] === 200 && (has_text($queue, 'Gold') || has_text($queue, 'Silver') || has_text($queue, 'Bronze')),
        'HTTP ' . $queue['code'] . ', badge tier pada baris antrean: '
        . implode('/', array_filter(['Gold', 'Silver', 'Bronze'], static fn ($t) => has_text($queue, $t))));

    $filtered = req('admin', 'GET', '/admin/orders/?status=' . rawurlencode('Menunggu Verifikasi'));
    $badStatus = req('admin', 'GET', '/admin/orders/?status=' . rawurlencode("' OR 1=1 -- "));
    row('K4', $filtered['code'] === 200 && $badStatus['code'] === 200
        && !has_text($badStatus, 'SQLSTATE') && !has_text($badStatus, 'You have an error'),
        'filter status sah: HTTP ' . $filtered['code'] . '; filter berisi payload SQL injection: HTTP '
        . $badStatus['code'] . ', tidak ada galat SQL yang muncul di body');

    $client360 = req('admin', 'GET', '/admin/clients/detail.php?id=' . $clientId);
    row('K5', $client360['code'] === 200 && has_text($client360, 'RFM')
        && has_text($client360, 'BBX follow-up penawaran katering rapat direksi'),
        'HTTP ' . $client360['code'] . ', satu halaman memuat skor RFM, riwayat pesanan, riwayat interaksi dan form interaksi: '
        . (has_text($client360, 'RFM') && has_text($client360, 'BBX follow-up') && has_text($client360, 'name="notes"') ? 'ya' : 'sebagian'));

    // ---------- L. Escaping keluaran (PRD §2.1) ----------

    $token = csrf('xss', '/register.php');
    req('xss', 'POST', '/register.php', [
        '_csrf'                 => $token,
        'name'                  => '<script>alert(1)</script>',
        'business_name'         => 'PT "Tanda Kutip" & Co',
        'email'                 => 'xss@bbx.test',
        'phone'                 => '081200000001',
        'company_address'       => 'Jl. <b>Tebal</b> No. 9',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ]);
    $xssClientId = (int) $db->query("SELECT id FROM users WHERE email = 'xss@bbx.test'")->fetchColumn();
    $page = req('admin', 'GET', '/admin/clients/detail.php?id=' . $xssClientId);
    row('L1', $page['code'] === 200 && !has_text($page, '<script>alert(1)</script>')
        && has_text($page, '&lt;script&gt;alert(1)&lt;/script&gt;'),
        'nama PIC "<script>alert(1)</script>" dirender sebagai '
        . (has_text($page, '&lt;script&gt;alert(1)&lt;/script&gt;') ? '&lt;script&gt;… (ter-escape)' : 'TIDAK TER-ESCAPE')
        . ', tag mentah muncul di HTML: ' . (has_text($page, '<script>alert(1)</script>') ? 'YA' : 'tidak'));
} finally {
    bbx_cleanup($db);
    rfm_recalculate($db);

    foreach ([$pngFile, $pdfFile, $phpFile, $bigFile] as $tmp) {
        @unlink($tmp);
    }
}

echo PHP_EOL;

if ($failures !== []) {
    echo count($failures), ' FAILED: ', implode(', ', $failures), PHP_EOL;
    exit(1);
}

echo 'all HTTP black box rows passed', PHP_EOL;
exit(0);
