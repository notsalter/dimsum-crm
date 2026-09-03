<?php

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function auth_hash(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function auth_check(): bool
{
    return isset($_SESSION['user']['id']);
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function auth_is_admin(): bool
{
    return auth_role() === 'admin';
}

function auth_find_by_email(PDO $db, string $email): ?array
{
    $stmt = $db->prepare(
        'SELECT id, name, business_name, email, phone, role, password
         FROM users
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    return $user === false ? null : $user;
}

function auth_find_by_phone(PDO $db, string $phone): ?array
{
    $raw = trim($phone);
    if ($raw === '') {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $raw);
    $variants = array_unique(array_filter([
        $raw,
        $digits,
        str_starts_with($digits, '62') ? '0' . substr($digits, 2) : '',
        str_starts_with($digits, '0') ? '62' . substr($digits, 1) : '',
        str_starts_with($digits, '0') ? '+62' . substr($digits, 1) : '',
    ]));

    if ($variants === []) {
        return null;
    }

    $in = implode(',', array_fill(0, count($variants), '?'));
    $stmt = $db->prepare(
        "SELECT id, name, business_name, email, phone, role, password
         FROM users
         WHERE phone IN ($in)
         ORDER BY id ASC
         LIMIT 1"
    );
    $stmt->execute(array_values($variants));
    $user = $stmt->fetch();

    return $user === false ? null : $user;
}

function auth_find_by_identity(PDO $db, string $identity): ?array
{
    $trimmed = trim($identity);
    if ($trimmed === '') {
        return null;
    }

    if (str_contains($trimmed, '@')) {
        return auth_find_by_email($db, $trimmed);
    }

    $user = auth_find_by_phone($db, $trimmed);
    if ($user !== null) {
        return $user;
    }

    return auth_find_by_email($db, $trimmed);
}

function auth_attempt(PDO $db, string $identity, string $password): ?array
{
    $user = auth_find_by_identity($db, $identity);

    if ($user === null || !password_verify($password, $user['password'])) {
        return null;
    }

    // Nothing downstream needs the hash, and the caller puts this array in the
    // session.
    unset($user['password']);

    return $user;
}

// Registration can only ever produce a client. Admin accounts are seeded, since
// PRD §6 gives no route by which one is created through the interface.
function auth_register_client(PDO $db, array $data, string $password): int
{
    $stmt = $db->prepare(
        "INSERT INTO users (name, business_name, email, phone, company_address, role, password)
         VALUES (:name, :business_name, :email, :phone, :company_address, 'client', :password)"
    );

    $stmt->execute([
        'name'            => $data['name'],
        'business_name'   => $data['business_name'],
        // PRD §7.1 has both nullable, so a blank field is stored as NULL rather
        // than as an empty string.
        'phone'           => $data['phone'] === '' ? null : $data['phone'],
        'company_address' => $data['company_address'] === '' ? null : $data['company_address'],
        'email'           => $data['email'],
        'password'        => auth_hash($password),
    ]);

    return (int) $db->lastInsertId();
}

function auth_login(array $user): void
{
    // Session fixation: the id the visitor arrived with must not survive the
    // privilege change (PRD §2.1).
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'            => (int) $user['id'],
        'name'          => $user['name'],
        'business_name' => $user['business_name'],
        'email'         => $user['email'],
        'role'          => $user['role'],
    ];
}

function auth_logout(): void
{
    $_SESSION = [];

    // Regenerate rather than destroy: the old session id stops being usable, and
    // the caller still has somewhere to flash the goodbye message before the
    // redirect.
    session_regenerate_id(true);
}
