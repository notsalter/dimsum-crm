<?php

const PAYMENT_PROOF_MAX_BYTES = 2097152;

function upload_payment_proof(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Bukti pembayaran wajib diunggah.');
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_string($tmpName) || !is_uploaded_file($tmpName)) {
        throw new InvalidArgumentException('Bukti pembayaran tidak valid.');
    }

    $size = filesize($tmpName);
    if ($size === false || $size > PAYMENT_PROOF_MAX_BYTES) {
        throw new InvalidArgumentException('Ukuran bukti pembayaran maksimal 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('Format bukti pembayaran harus JPG, PNG, atau PDF.');
    }

    $directory = __DIR__ . '/../../storage/payment_proofs';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Penyimpanan bukti pembayaran tidak tersedia.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmpName, $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Bukti pembayaran gagal disimpan.');
    }

    return $filename;
}

const PRODUCT_IMAGE_MAX_BYTES = 2097152;

function upload_product_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Foto produk gagal diunggah.');
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_string($tmpName) || !is_uploaded_file($tmpName)) {
        throw new InvalidArgumentException('File foto produk tidak valid.');
    }

    $size = filesize($tmpName);
    if ($size === false || $size > PRODUCT_IMAGE_MAX_BYTES) {
        throw new InvalidArgumentException('Ukuran foto produk maksimal 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('Format foto produk harus JPG, PNG, atau WebP.');
    }

    $directory = __DIR__ . '/../../public/assets/img/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Direktori penyimpanan foto produk tidak tersedia.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmpName, $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Foto produk gagal disimpan.');
    }

    return $filename;
}

function delete_product_image(?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $safe = basename($filename);
    $path = __DIR__ . '/../../public/assets/img/products/' . $safe;
    if (is_file($path)) {
        @unlink($path);
    }
}
