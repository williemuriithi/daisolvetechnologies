<?php
/* Serves /shop/<id> (see .htaccess).
   WhatsApp, Facebook, X and Telegram do not run JavaScript, so the preview title, price and photo
   must already be in the HTML. This sends product-default.html with those tags filled in.
   If anything fails, the normal page is sent unchanged. */
require __DIR__ . '/og-lib.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

$html = file_get_contents(__DIR__ . '/product-default.html');
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$id = preg_match('#/shop/([^/]+)/?$#', $path, $m) ? rawurldecode($m[1]) : '';
$p = dai_product($id);
if (!$p) { echo $html; exit; }

$name  = trim((string) $p['name']);
$price = 'KSh ' . number_format((float) $p['price']);
$title = "$name - $price | Daisolve";
$short = trim((string) ($p['details']['shortDesc'] ?? ''));
$desc  = "$price. " . ($short !== '' ? $short : "Buy the $name from Daisolve Technologies, Jamia Shopping Mall, Nairobi.");
if (mb_strlen($desc) > 200) $desc = preg_replace('/\s+\S*$/u', '', mb_substr($desc, 0, 197)) . '...';
$url   = DAI_ORIGIN . '/shop/' . rawurlencode($p['id']);
$photo = dai_product_photo($p);
/* v= changes when the photo changes, so apps fetch the new picture */
$image = $photo !== '' ? DAI_ORIGIN . '/og-product-image.php?id=' . rawurlencode($p['id']) . '&v=' . substr(md5($photo), 0, 8)
                       : DAI_ORIGIN . '/og-image.jpg';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* remove the generic tags, then add the product's own */
$html = preg_replace('#<title>.*?</title>\s*#s', '', $html, 1);
$html = preg_replace('#<meta\s+(?:name|property)="(?:description|og:[^"]*|twitter:[^"]*|product:[^"]*)"[^>]*>\s*#', '', $html);
$html = preg_replace('#<link\s+rel="canonical"[^>]*>\s*#', '', $html);

$tags = '<title>' . e($title) . '</title>' . "\n" .
        '<meta name="description" content="' . e($desc) . '"/>' . "\n" .
        '<link rel="canonical" href="' . e($url) . '"/>' . "\n";
foreach (['og:site_name' => 'Daisolve Technologies', 'og:locale' => 'en_KE', 'og:type' => 'product', 'og:title' => $title,
          'og:description' => $desc, 'og:url' => $url, 'og:image' => $image, 'og:image:alt' => $name,
          'product:price:amount' => (string) (float) $p['price'], 'product:price:currency' => 'KES'] as $k => $v) {
    $tags .= '<meta property="' . $k . '" content="' . e($v) . '"/>' . "\n";
}
foreach (['twitter:card' => 'summary_large_image', 'twitter:title' => $title, 'twitter:description' => $desc, 'twitter:image' => $image] as $k => $v) {
    $tags .= '<meta name="' . $k . '" content="' . e($v) . '"/>' . "\n";
}
/* right after the charset tag, near the top, where preview robots look first */
$html = preg_replace_callback('#<meta charset="utf-8"\s*/?>#i', function ($m) use ($tags) { return $m[0] . "\n" . $tags; }, $html, 1);
echo $html;
