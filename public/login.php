<?php

require_once __DIR__ . '/../app/lib/auth.php';
require_once __DIR__ . '/../app/lib/csrf.php';
require_once __DIR__ . '/../app/lib/flash.php';
require_once __DIR__ . '/../app/lib/helpers.php';
require_once __DIR__ . '/../app/lib/validate.php';

if (auth_check()) {
    redirect(auth_is_admin() ? '/admin/' : '/klien/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $identity = post_string('login');
    if ($identity === '') {
        $identity = post_string('email');
    }
    $password = is_string($_POST['password'] ?? '') ? $_POST['password'] : '';

    $user = ($identity === '' || $password === '') ? null : auth_attempt(db(), $identity, $password);

    if ($user === null) {
        $unclaimed = ($identity !== '') ? auth_find_by_identity(db(), $identity) : null;
        if ($unclaimed !== null && str_starts_with($unclaimed['password'], '!UNCLAIMED:')) {
            flash('Akun ini dibuat oleh admin dari pesanan offline dan belum memiliki password. Silakan daftar di formulir Registrasi untuk mengklaim dan mengaktifkan akun Anda.', 'info');
            flash_old(['login' => $identity, 'email' => $unclaimed['email']]);
            redirect('/register.php');
        }

        // One message for an unknown email/phone and for a wrong password alike, so the
        // form cannot be used to find out which accounts exist.
        flash('Email atau password salah.', 'error');
        flash_old(['login' => $identity, 'email' => $identity]);
        redirect('/login.php');
    }

    auth_login($user);
    flash('Selamat datang, ' . $user['name'] . '.');
    redirect($user['role'] === 'admin' ? '/admin/' : '/klien/');
}

$title = 'Masuk';

ob_start();
require __DIR__ . '/../app/views/auth/login.php';
$content = ob_get_clean();

require __DIR__ . '/../app/views/layouts/main.php';
