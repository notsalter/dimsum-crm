<?php require_once __DIR__ . '/../app/lib/auth.php';

require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/helpers.php';

if (!auth_check()) {
    redirect('/login.php');
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($orderId === false || $orderId === null) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare('SELECT user_id, payment_proof FROM orders WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();
if ($order === false || $order['payment_proof'] === null
    || (!auth_is_admin() && (int) $order['user_id'] !== (int) auth_user()['id'])) {
    http_response_code(404);
    exit;
}

$filename = basename((string) $order['payment_proof']);
$path = __DIR__ . '/../storage/payment_proofs/' . $filename;
if ($filename === '' || !is_file($path)) {
    http_response_code(404);
    exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: inline; filename="' . $filename . '"');
readfile($path);
