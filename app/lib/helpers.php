<?php

function e(mixed $value): string
{
    // ENT_SUBSTITUTE: without it a single malformed UTF-8 byte makes the whole
    // string return empty, and the field silently vanishes from the page.
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function rupiah(mixed $amount): string
{
    // Cast to float for display only. Money is DECIMAL and arrives from PDO as a
    // string; arithmetic and comparisons must not go through this function.
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function old(string $field, string $default = ''): string
{
    static $input = null;

    if ($input === null) {
        // Lifted out of the session on first read so the values repopulate the
        // form once, rather than reappearing over a later corrected submission.
        $input = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }

    return (string) ($input[$field] ?? $default);
}

function format_wa_number(?string $phone): ?string
{
    if ($phone === null) {
        return null;
    }
    // Clean all non-numeric characters (dashes, spaces, plus signs)
    $cleaned = preg_replace('/\D/', '', $phone);
    if ($cleaned === '') {
        return null;
    }
    // Standardize Indonesian mobile prefix 08 -> 628
    if (str_starts_with($cleaned, '0')) {
        $cleaned = '62' . substr($cleaned, 1);
    } elseif (!str_starts_with($cleaned, '62')) {
        $cleaned = '62' . $cleaned;
    }
    return $cleaned;
}

function wa_link(?string $phone, string $text = ''): string
{
    $num = format_wa_number($phone);
    if ($num === null) {
        return '#';
    }
    $url = 'https://wa.me/' . $num;
    if ($text !== '') {
        $url .= '?text=' . rawurlencode($text);
    }
    return $url;
}

function wa_templates(string $picName, string $businessName): array
{
    $pic = trim($picName);
    $biz = trim($businessName);
    $salutation = $pic !== '' ? "Halo Bapak/Ibu {$pic}" : "Halo Bapak/Ibu";
    $forBiz = $biz !== '' ? " untuk {$biz}" : "";

    return [
        'follow_up' => "{$salutation}, salam dari Dimsum Jakarta. Kami ingin menanyakan kabar dan kebutuhan katering{$forBiz}. Apakah ada rencana meeting atau acara dalam waktu dekat yang bisa kami siapkan?",
        'penawaran' => "{$salutation}, salam dari Dimsum Jakarta. Kami ingin membagikan katalog paket katering terbaru dan promo spesial{$forBiz}. Mohon izin mengirimkan detail paketnya ya Bapak/Ibu.",
        'komplain'  => "{$salutation}, kami dari manajemen Dimsum Jakarta menindaklanjuti masukan/keluhan Bapak/Ibu terkait pesanan katering{$forBiz}. Kami memohon maaf atas ketidaknyamanan yang terjadi dan ingin memastikan solusi terbaik untuk Bapak/Ibu.",
        'lainnya'   => "{$salutation}, kami dari tim Dimsum Jakarta ingin berkoordinasi terkait layanan katering{$forBiz}.",
    ];
}
