<?php
// watermark.php?img=product.jpg
$imgName = isset($_GET['img']) ? basename($_GET['img']) : '';
$imgPath = __DIR__ . '/assets/images/' . $imgName;
$watermarkPath = __DIR__ . '/assets/images/watermark.png';

if (!file_exists($imgPath) || !file_exists($watermarkPath)) {
    http_response_code(404);
    exit('Image not found.');
}

// Detect image type
$ext = strtolower(pathinfo($imgPath, PATHINFO_EXTENSION));
if ($ext === 'jpg' || $ext === 'jpeg') {
    $image = imagecreatefromjpeg($imgPath);
} elseif ($ext === 'png') {
    $image = imagecreatefrompng($imgPath);
} else {
    http_response_code(415);
    exit('Unsupported image type.');
}

$imgWidth = imagesx($image);
$imgHeight = imagesy($image);

$watermark = imagecreatefrompng($watermarkPath);
$wmWidth = imagesx($watermark);
$wmHeight = imagesy($watermark);

// Scale watermark to 20% of image width
$newWmWidth = (int)($imgWidth * 1);
$newWmHeight = (int)($wmHeight * ($newWmWidth / $wmWidth));
$resizedWm = imagecreatetruecolor($newWmWidth, $newWmHeight);
imagealphablending($resizedWm, false);
imagesavealpha($resizedWm, true);
imagecopyresampled($resizedWm, $watermark, 0, 0, 0, 0, $newWmWidth, $newWmHeight, $wmWidth, $wmHeight);

// Position watermark at bottom right with 10px margin
$destX = $imgWidth - $newWmWidth - 10;
$destY = $imgHeight - $newWmHeight - 10;

imagealphablending($image, true);
imagesavealpha($image, true);
imagecopy($image, $resizedWm, $destX, $destY, 0, 0, $newWmWidth, $newWmHeight);

header('Content-Type: image/jpeg');
imagejpeg($image, null, 90);

imagedestroy($image);
imagedestroy($watermark);
imagedestroy($resizedWm); 