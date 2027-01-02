<?php
/* The preview picture for a product: its photo, centred on a white 1200x630 JPEG.
   Photos uploaded in admin are WebP (often with a see-through background), which some apps
   do not preview well. Only takes a product id, never an image address. */
require __DIR__ . '/og-lib.php';

function dai_fallback($to) { header('Location: ' . $to, true, 302); exit; }

$p = isset($_GET['blog']) ? dai_article((string) $_GET['blog']) : dai_product((string) ($_GET['id'] ?? ''));
$photo = $p ? dai_product_photo($p) : '';
if ($photo === '') dai_fallback(DAI_ORIGIN . '/og-image.jpg');

$remote = (bool) preg_match('#^https?://#i', $photo);
$original = $remote ? $photo : DAI_ORIGIN . '/' . ltrim($photo, '/');
$cache = sys_get_temp_dir() . '/dai_ogimg_' . md5($photo) . '.jpg';

if (!is_file($cache)) {
    if (!function_exists('imagecreatefromstring')) dai_fallback($original);
    if ($remote) {
        $data = dai_fetch($photo);
    } else {
        $file = realpath(__DIR__ . '/' . ltrim((string) parse_url($photo, PHP_URL_PATH), '/'));
        $ok = $file && strpos($file, __DIR__ . DIRECTORY_SEPARATOR) === 0 && preg_match('/\.(jpe?g|png|webp|gif)$/i', $file);
        $data = $ok ? file_get_contents($file) : null;
    }
    $size = ($data && strlen($data) < 8 * 1024 * 1024) ? @getimagesizefromstring($data) : false;
    $src = ($size && $size[0] * $size[1] <= 25000000) ? @imagecreatefromstring($data) : false;
    if (!$src) dai_fallback($original);

    $w = imagesx($src); $h = imagesy($src);
    $k = min(1160 / $w, 590 / $h);
    $nw = max(1, (int) round($w * $k)); $nh = max(1, (int) round($h * $k));
    $out = imagecreatetruecolor(1200, 630);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $src, (int) ((1200 - $nw) / 2), (int) ((630 - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
    ob_start(); imagejpeg($out, null, 85); $jpg = ob_get_clean();
    @file_put_contents($cache, $jpg, LOCK_EX);
} else {
    $jpg = file_get_contents($cache);
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . strlen($jpg));
header('Cache-Control: public, max-age=86400');
echo $jpg;
