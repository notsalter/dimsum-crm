<?php
$inputClass = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
?>
<div class="mx-auto max-w-lg">
    <h1 class="text-2xl font-semibold tracking-tight">Daftar akun perusahaan</h1>
    <p class="mt-2 text-sm text-slate-600">
        Akun langsung aktif dan dapat memesan. Verifikasi dilakukan saat pembayaran.
    </p>

    <form method="post" action="/register.php" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <?= csrf_field() ?>

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama PIC</label>
            <input id="name" name="name" type="text" maxlength="100" required
                   value="<?= e(old('name')) ?>" class="<?= $inputClass ?>">
        </div>

        <div>
            <label for="business_name" class="block text-sm font-medium text-slate-700">Nama perusahaan</label>
            <input id="business_name" name="business_name" type="text" maxlength="150" required
                   value="<?= e(old('business_name')) ?>" class="<?= $inputClass ?>">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" maxlength="255" required
                   value="<?= e(old('email')) ?>" class="<?= $inputClass ?>">
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700">
                Telepon <span class="font-normal text-slate-400">(opsional)</span>
            </label>
            <input id="phone" name="phone" type="text" maxlength="30"
                   value="<?= e(old('phone')) ?>" class="<?= $inputClass ?>">
        </div>

        <div>
            <label for="company_address" class="block text-sm font-medium text-slate-700">
                Alamat perusahaan <span class="font-normal text-slate-400">(opsional)</span>
            </label>
            <textarea id="company_address" name="company_address" rows="3"
                      class="<?= $inputClass ?>"><?= e(old('company_address')) ?></textarea>
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required minlength="8" class="<?= $inputClass ?>">
            <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter.</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="<?= $inputClass ?>">
        </div>

        <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Daftar
        </button>
    </form>

    <p class="mt-4 text-sm text-slate-600">
        Sudah punya akun? <a href="/login.php" class="font-medium text-slate-900 underline">Masuk</a>
    </p>
</div>
