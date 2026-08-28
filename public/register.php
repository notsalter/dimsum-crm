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

    $input = [
        'name'            => post_string('name'),
        'business_name'   => post_string('business_name'),
        'email'           => post_string('email'),
        'phone'           => post_string('phone'),
        'company_address' => post_string('company_address'),
    ];

    $password = is_string($_POST['password'] ?? '') ? $_POST['password'] : '';
    $confirm  = is_string($_POST['password_confirmation'] ?? '') ? $_POST['password_confirmation'] : '';

    $errors = [];

    if (!v_required($input['name'])) {
        $errors[] = 'Nama PIC wajib diisi.';
    } elseif (!v_max($input['name'], 100)) {
        $errors[] = 'Nama PIC maksimal 100 karakter.';
    }

    if (!v_required($input['business_name'])) {
        $errors[] = 'Nama perusahaan wajib diisi.';
    } elseif (!v_max($input['business_name'], 150)) {
        $errors[] = 'Nama perusahaan maksimal 150 karakter.';
    }

    if (!v_required($input['email'])) {
        $errors[] = 'Email wajib diisi.';
    } elseif (!v_email($input['email'])) {
        $errors[] = 'Format email tidak valid.';
    } elseif (!v_max($input['email'], 255)) {
        $errors[] = 'Email maksimal 255 karakter.';
    }

    if ($input['phone'] !== '' && !v_phone($input['phone'])) {
        $errors[] = 'Nomor telepon tidak valid.';
    }

    if (!v_min($password, 8)) {
        $errors[] = 'Password minimal 8 karakter.';
    } elseif ($password !== $confirm) {
        // PRD has no password reset, so a mistyped password would lock the
        // account out permanently.
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    $db = db();

    // The UNIQUE index on users.email is what actually guarantees this.
    // If the account was pre-registered by admin for an offline order, allow the client to claim it.
    $existing = auth_find_by_email($db, $input['email']);
    $isClaiming = false;

    if ($existing !== null) {
        if (str_starts_with($existing['password'], '!UNCLAIMED:')) {
            $isClaiming = true;
        } else {
            $errors[] = 'Email tersebut sudah terdaftar.';
        }
    }

    if ($errors === []) {
        if ($isClaiming) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('
                UPDATE users
                SET name = :name,
                    business_name = :business_name,
                    phone = COALESCE(NULLIF(:phone, ""), phone),
                    company_address = COALESCE(NULLIF(:company_address, ""), company_address),
                    password = :password
                WHERE id = :id
            ');
            $stmt->execute([
                'name'            => $input['name'],
                'business_name'   => $input['business_name'],
                'phone'           => $input['phone'],
                'company_address' => $input['company_address'],
                'password'        => $hashed,
                'id'              => $existing['id'],
            ]);

            auth_login(auth_find_by_email($db, $input['email']));
            flash('Akun berhasil diklaim dan diaktifkan! Riwayat pesanan offline Anda telah tersedia di dashboard.');
            redirect('/klien/');
        } else {
            try {
                auth_register_client($db, $input, $password);
            } catch (PDOException $ex) {
                // 23000 is an integrity constraint violation: another registration
                // claimed this email between the lookup above and the insert.
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }

                $errors[] = 'Email tersebut sudah terdaftar.';
            }

            if ($errors === []) {
                auth_login(auth_find_by_email($db, $input['email']));
                flash('Pendaftaran berhasil. Selamat datang, ' . $input['name'] . '.');
                redirect('/klien/');
            }
        }
    }

    // $input carries no password field, so nothing secret is stashed.
    flash_old($input);

    foreach ($errors as $error) {
        flash($error, 'error');
    }

    redirect('/register.php');
}

$title = 'Daftar';

ob_start();
require __DIR__ . '/../app/views/auth/register.php';
$content = ob_get_clean();

require __DIR__ . '/../app/views/layouts/main.php';
