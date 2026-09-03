<?php

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/lib/db.php';
require_once __DIR__ . '/../app/lib/upload.php';
require_once __DIR__ . '/../app/services/products.php';

function check(string $name, bool $condition, string $detail = ''): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n");
        exit(1);
    }
    echo "PASS: {$name}\n";
}

$db = db();

// Test 1: Upload helper rejection of invalid MIME
$tmpFake = tempnam(sys_get_temp_dir(), 'test_fake');
file_put_contents($tmpFake, 'plain text file not an image');
$rejected = false;
try {
    upload_product_image([
        'error'    => UPLOAD_ERR_OK,
        'tmp_name' => $tmpFake,
        'size'     => filesize($tmpFake),
    ]);
} catch (InvalidArgumentException $e) {
    $rejected = true;
}
@unlink($tmpFake);
check('upload_product_image rejects invalid MIME type', $rejected);

// Test 2: Create a tiny valid 1x1 PNG and test upload_product_image
$png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$tmpPng1 = tempnam(sys_get_temp_dir(), 'test_img1');
file_put_contents($tmpPng1, $png1x1);

// Emulate upload
$targetDir = __DIR__ . '/../public/assets/img/products';
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPng1);
check('test png has image/png MIME', $mime === 'image/png');

$filename1 = bin2hex(random_bytes(16)) . '.png';
copy($tmpPng1, $targetDir . '/' . $filename1);
@unlink($tmpPng1);
check('test image file written to disk', is_file($targetDir . '/' . $filename1));

// Test 3: product_create with image
$productId = product_create($db, [
    'name'            => 'Test Dimsum Image Item',
    'description'     => 'Testing photo upload',
    'price'           => '15000.00',
    'pcs_per_unit'    => 3,
    'is_customizable' => 0,
    'image'           => $filename1,
]);
check('product_create succeeds', $productId > 0);

$found = product_find($db, $productId);
check('product_find returns image column', ($found['image'] ?? null) === $filename1);

// Test 4: product_update with replaced image
$tmpPng2 = tempnam(sys_get_temp_dir(), 'test_img2');
file_put_contents($tmpPng2, $png1x1);
$filename2 = bin2hex(random_bytes(16)) . '.png';
copy($tmpPng2, $targetDir . '/' . $filename2);
@unlink($tmpPng2);

delete_product_image($filename1);
product_update($db, $productId, [
    'name'            => 'Test Dimsum Image Item Updated',
    'description'     => 'Testing photo upload updated',
    'price'           => '16000.00',
    'pcs_per_unit'    => 3,
    'is_customizable' => 0,
    'image'           => $filename2,
]);

check('old image deleted from disk', !is_file($targetDir . '/' . $filename1));
check('new image exists on disk', is_file($targetDir . '/' . $filename2));

$foundUpdated = product_find($db, $productId);
check('product_find returns new image', $foundUpdated['image'] === $filename2);

// Test 5: Delete image from product (set to null)
delete_product_image($filename2);
product_update($db, $productId, [
    'name'            => 'Test Dimsum Image Item Updated',
    'description'     => 'Testing photo upload updated',
    'price'           => '16000.00',
    'pcs_per_unit'    => 3,
    'is_customizable' => 0,
    'image'           => null,
]);

check('image deleted from disk', !is_file($targetDir . '/' . $filename2));
$foundNoImg = product_find($db, $productId);
check('product image is null in DB', $foundNoImg['image'] === null);

// Test 6: product_delete clean up
product_delete($db, $productId);
$foundDeleted = product_find($db, $productId);
check('product_delete removes row', $foundDeleted === null);

echo "All product image CRUD tests passed.\n";
