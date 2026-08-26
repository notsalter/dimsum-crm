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
