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
$pageTitle = "$name Price in Kenya | Daisolve";   /* what Google shows; matches seo.js */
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

$tags = '<title>' . e($pageTitle) . '</title>' . "\n" .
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

/* ---- For Google: the product's text is in the page itself. site.js replaces this block once it runs. ---- */
$d     = is_array($p['details'] ?? null) ? $p['details'] : [];
$brand = trim((string) ($p['brand'] ?? ''));
$photoUrl = $photo === '' ? '' : (preg_match('#^https?://#i', $photo) ? $photo : DAI_ORIGIN . '/' . ltrim($photo, '/'));
$stock = isset($p['stock']) && (int) $p['stock'] <= 0 ? 'OutOfStock' : 'InStock';

$product = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $name, 'sku' => (string) $p['id'],
    'description' => $short !== '' ? $short : $desc,
    'offers' => ['@type' => 'Offer', 'url' => $url, 'priceCurrency' => 'KES', 'price' => (string) (float) $p['price'],
        'availability' => "https://schema.org/$stock", 'seller' => ['@type' => 'Organization', 'name' => 'Daisolve Technologies']]];
if ($photoUrl !== '') $product['image'] = [$photoUrl];
if ($brand !== '') $product['brand'] = ['@type' => 'Brand', 'name' => $brand];
$ld = '<script type="application/ld+json">' . json_encode($product, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>';
$html = preg_replace_callback('#</head>#i', function () use ($ld) { return $ld . "\n</head>"; }, $html, 1);

$body = '<article class="max-w-3xl mx-auto px-margin md:px-margin-desktop py-8">'
      . '<h1 class="text-headline-md font-headline-md text-price-primary">' . e("$name Price in Kenya") . '</h1>'
      . '<p class="mt-2 font-bold text-price-primary">' . e($price) . '</p>';
if ($photoUrl !== '') $body .= '<img class="mt-4 max-h-96 mx-auto" src="' . e($photoUrl) . '" alt="' . e($name) . '"/>';
if ($short !== '') $body .= '<p class="mt-4">' . e($short) . '</p>';
foreach (preg_split('/\n\s*\n/', (string) ($d['longDesc'] ?? '')) as $para) {
    if (trim($para) !== '') $body .= '<p class="mt-3 text-secondary">' . e(trim($para)) . '</p>';
}
foreach ((array) ($d['specs'] ?? []) as $g) {
    if (empty($g['items'])) continue;
    $body .= '<h2 class="mt-6 font-bold text-price-primary">' . e($g['title'] ?? '') . '</h2><ul class="mt-1">';
    foreach ($g['items'] as $it) if (isset($it[0], $it[1])) $body .= '<li>' . e($it[0]) . ': ' . e($it[1]) . '</li>';
    $body .= '</ul>';
}
$body .= '<p class="mt-6">Buy from Daisolve Technologies, Jamia Shopping Mall, Nairobi CBD. <a class="text-primary underline" href="/shop">See all phones</a></p></article>';
$html = preg_replace_callback('#(<main[^>]*id="productPage"[^>]*>).*?(</main>)#s', function ($m) use ($body) { return $m[1] . $body . $m[2]; }, $html, 1);
echo $html;
