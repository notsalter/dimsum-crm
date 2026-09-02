<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/helpers.php';
?>
<nav class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex min-h-14 max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-2 sm:py-0">
        <a href="/" class="font-semibold tracking-tight text-slate-900">Dimsum Jakarta</a>

        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm sm:gap-x-4">
            <?php if (auth_check()): ?>
                <?php if (auth_is_admin()): ?>
                    <a href="/admin/" class="text-slate-600 hover:text-slate-900">Dashboard</a>
                    <a href="/admin/orders/" class="text-slate-600 hover:text-slate-900">Pesanan</a>
                    <a href="/admin/clients/" class="text-slate-600 hover:text-slate-900">Klien</a>
                <?php else: ?>
                    <a href="/klien/" class="text-slate-600 hover:text-slate-900">Dashboard</a>
                    <a href="/klien/orders/" class="text-slate-600 hover:text-slate-900">Pesanan</a>
                <?php endif; ?>
                <span class="hidden text-slate-300 sm:inline">|</span>
                <span class="text-xs text-slate-500 sm:text-sm"><?= e(auth_user()['name']) ?></span>
                <form method="post" action="/logout.php" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="text-slate-500 underline hover:text-slate-900">Keluar</button>
                </form>
            <?php else: ?>
                <a href="/login.php" class="text-slate-600 hover:text-slate-900">Masuk</a>
                <a href="/register.php" class="rounded-md bg-slate-900 px-3 py-1.5 font-medium text-white hover:bg-slate-800">
                    Daftar
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>
