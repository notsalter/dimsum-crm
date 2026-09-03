<?php

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/auth.php';

function check(string $name, bool $condition, string $detail = ''): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n");
        exit(1);
    }
    echo "PASS: {$name}\n";
}

$db = db();

// Test 1: auth_find_by_identity with exact email
$u1 = auth_find_by_identity($db, 'hendra@bankmegah.test');
check('auth_find_by_identity finds by email', $u1 !== null && $u1['email'] === 'hendra@bankmegah.test');

// Test 2: auth_find_by_identity with exact phone
$u2 = auth_find_by_identity($db, '081211112222');
check('auth_find_by_identity finds by phone', $u2 !== null && $u2['id'] === $u1['id']);

// Test 3: auth_find_by_identity with international +62 prefix
$u3 = auth_find_by_identity($db, '+6281211112222');
check('auth_find_by_identity finds by +62 phone', $u3 !== null && $u3['id'] === $u1['id']);

// Test 4: auth_find_by_identity with formatted dashes phone
$u4 = auth_find_by_identity($db, '0812-1111-2222');
check('auth_find_by_identity finds by formatted phone', $u4 !== null && $u4['id'] === $u1['id']);

// Test 5: auth_attempt with phone and correct password
$u5 = auth_attempt($db, '081211112222', 'password123');
check('auth_attempt succeeds with phone', $u5 !== null && $u5['email'] === 'hendra@bankmegah.test');

// Test 6: auth_attempt with phone and wrong password
$u6 = auth_attempt($db, '081211112222', 'wrongpassword');
check('auth_attempt rejects invalid password with phone', $u6 === null);

// Test 7: auth_attempt with non-existent phone
$u7 = auth_attempt($db, '089999999999', 'password123');
check('auth_attempt rejects unknown phone', $u7 === null);

echo "All dynamic login tests passed.\n";
