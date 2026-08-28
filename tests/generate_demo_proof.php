<?php

$dir = __DIR__ . '/../storage/payment_proofs';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$target = $dir . '/demo_payment_proof.png';

// Create a simple valid 400x200 PNG image
$im = imagecreatetruecolor(400, 200);
$bg = imagecolorallocate($im, 240, 248, 255);
imagefilledrectangle($im, 0, 0, 400, 200, $bg);
$textColor = imagecolorallocate($im, 30, 41, 59);
$greenColor = imagecolorallocate($im, 22, 101, 52);

imagestring($im, 5, 40, 30, 'BUKTI TRANSFER BANK BCA', $textColor);
imagestring($im, 4, 40, 70, 'Pengirim : PT Berkah Jaya Abadi', $textColor);
imagestring($im, 4, 40, 95, 'Penerima : Dimsum Jakarta (1234567890)', $textColor);
imagestring($im, 4, 40, 120, 'Nominal  : Rp 185.000,00', $textColor);
imagestring($im, 4, 40, 150, 'STATUS   : BERHASIL / SUKSES', $greenColor);

imagepng($im, $target);
imagedestroy($im);

echo "Demo payment proof created at $target\n";

