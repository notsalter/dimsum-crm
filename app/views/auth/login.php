<?php
$inputClass = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
?>
<div class="mx-auto max-w-sm">
    <h1 class="text-2xl font-semibold tracking-tight">Masuk</h1>

    <form method="post" action="/login.php" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <?= csrf_field() ?>

        <div>
            <label for="login" class="block text-sm font-medium text-slate-700">Email atau Nomor Telepon / WhatsApp</label>
            <input id="login" name="login" type="text" maxlength="255" required autofocus
                   placeholder="nama@perusahaan.com atau 081234567890"
                   autocomplete="username"
                   value="<?= e(old('login', old('email'))) ?>" class="<?= $inputClass ?>">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required class="<?= $inputClass ?>">
        </div>

        <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Masuk
        </button>
    </form>

    <p class="mt-4 text-sm text-slate-600">
        Belum punya akun? <a href="/register.php" class="font-medium text-slate-900 underline">Daftar</a>
    </p>
</div>
