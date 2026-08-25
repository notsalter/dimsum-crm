<?php

require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

$title    = $title ?? 'Dimsum Jakarta';
$content  = $content ?? '';
$messages = flash_take();

$flashStyles = [
    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'error'   => 'border-rose-200 bg-rose-50 text-rose-800',
    'info'    => 'border-sky-200 bg-sky-50 text-sky-800',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> &middot; Dimsum Jakarta</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">

<?php require __DIR__ . '/../partials/nav.php'; ?>

<main class="mx-auto max-w-6xl px-4 py-8">
    <?php foreach ($messages as $message): ?>
        <div class="mb-4 rounded-md border px-4 py-3 text-sm <?= $flashStyles[$message['type']] ?? $flashStyles['info'] ?>">
            <?= e($message['message']) ?>
        </div>
    <?php endforeach; ?>

    <?php
    // The one place output is not escaped: $content is markup the page composed
    // itself, already escaped field by field. Never assign request data to it.
    echo $content;
    ?>
</main>

</body>
</html>
