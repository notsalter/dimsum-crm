<?php

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/services/interactions.php';

$db = db();
$failures = [];
$emails = ['interaction-client@test.test', 'interaction-admin@test.test'];

function check_interaction(string $label, bool $passed, string $detail = ''): void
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

function interaction_test_rejects(callable $call): bool
{
    try {
        $call();
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

$cleanupInteractions = $db->prepare(
    'DELETE ci FROM client_interactions ci
     JOIN users u ON u.id = ci.user_id
     JOIN users a ON a.id = ci.admin_id
     WHERE u.email IN (?, ?) OR a.email IN (?, ?)'
);
$cleanupUsers = $db->prepare('DELETE FROM users WHERE email IN (?, ?)');
$cleanupInteractions->execute([$emails[0], $emails[1], $emails[0], $emails[1]]);
$cleanupUsers->execute($emails);

try {
    $insertUser = $db->prepare(
        'INSERT INTO users (name, business_name, email, role, password)
         VALUES (:name, :business_name, :email, :role, :password)'
    );
    $insertUser->execute([
        'name' => 'Interaction Client', 'business_name' => 'PT Interaction',
        'email' => $emails[0], 'role' => 'client', 'password' => password_hash('test', PASSWORD_DEFAULT),
    ]);
    $clientId = (int) $db->lastInsertId();
    $insertUser->execute([
        'name' => 'Interaction Admin', 'business_name' => 'Dimsum Jakarta',
        'email' => $emails[1], 'role' => 'admin', 'password' => password_hash('test', PASSWORD_DEFAULT),
    ]);
    $adminId = (int) $db->lastInsertId();

    check_interaction('type whitelist matches PRD §7.7', INTERACTION_TYPES === ['follow_up', 'komplain', 'penawaran', 'lainnya']);
    check_interaction('unknown type is refused', interaction_test_rejects(static fn () => interaction_create($db, $clientId, $adminId, 'telepon', 'Test')));
    check_interaction('blank notes are refused', interaction_test_rejects(static fn () => interaction_create($db, $clientId, $adminId, 'follow_up', '  ')));
    check_interaction('target must be a client', interaction_test_rejects(static fn () => interaction_create($db, $adminId, $adminId, 'follow_up', 'Test')));
    check_interaction('actor must be an admin', interaction_test_rejects(static fn () => interaction_create($db, $clientId, $clientId, 'follow_up', 'Test')));

    $firstId = interaction_create($db, $clientId, $adminId, 'follow_up', 'Konfirmasi jadwal acara');
    $secondId = interaction_create($db, $clientId, $adminId, 'komplain', 'Kemasan perlu diperkuat');
    $rowStmt = $db->prepare('SELECT user_id, admin_id, interaction_type, notes, interaction_date FROM client_interactions WHERE id = ?');
    $rowStmt->execute([$firstId]);
    $row = $rowStmt->fetch();
    check_interaction('interaction records client and admin ids', (int) $row['user_id'] === $clientId && (int) $row['admin_id'] === $adminId);
    check_interaction('interaction records server timestamp', $row['interaction_date'] !== null && $row['interaction_date'] !== '');
    check_interaction('notes are stored', $row['notes'] === 'Konfirmasi jadwal acara');
    check_interaction('client filter counts both entries', interactions_count($db, ['user_id' => $clientId]) === 2);
    check_interaction('type filter isolates complaint', interactions_count($db, ['user_id' => $clientId, 'interaction_type' => 'komplain']) === 1);

    $page = interactions_page($db, ['user_id' => $clientId], 1, 0);
    check_interaction('pagination respects integer limit', count($page) === 1);
    check_interaction('list joins client and admin names', $page[0]['client_name'] === 'Interaction Client' && $page[0]['admin_name'] === 'Interaction Admin');

    $indexPath = __DIR__ . '/../public/admin/interactions/index.php';
    $createPath = __DIR__ . '/../public/admin/interactions/create.php';
    check_interaction('interaction list has admin guard on line 1', str_contains(trim((string) fgets(fopen($indexPath, 'r'))), 'guard_admin.php'));
    check_interaction('interaction form has admin guard on line 1', str_contains(trim((string) fgets(fopen($createPath, 'r'))), 'guard_admin.php'));
    check_interaction('interaction form verifies CSRF', str_contains(file_get_contents($createPath), 'csrf_verify()'));

    $clientFiles = array_merge(
        glob(__DIR__ . '/../public/klien/**/*.php') ?: [],
        glob(__DIR__ . '/../public/klien/*.php') ?: [],
        glob(__DIR__ . '/../app/views/klien/**/*.php') ?: [],
        glob(__DIR__ . '/../app/views/klien/*.php') ?: []
    );
    $clientExposure = false;
    foreach ($clientFiles as $file) {
        $contents = file_get_contents($file);
        if (str_contains($contents, 'interactions.php') || str_contains($contents, 'client_interactions')) {
            $clientExposure = true;
        }
    }
    check_interaction('no client-facing route or view exposes interactions', !$clientExposure);
} finally {
    $cleanupInteractions->execute([$emails[0], $emails[1], $emails[0], $emails[1]]);
    $cleanupUsers->execute($emails);
}

if ($failures !== []) {
    echo count($failures), ' FAILED', PHP_EOL;
    exit(1);
}

echo 'all interaction log checks passed', PHP_EOL;
