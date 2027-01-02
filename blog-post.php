<?php
/* Serves /blog/<id> (see .htaccess).
   Puts the article's own title, description, canonical, picture and text into the HTML before any
   JavaScript runs, for search engines and WhatsApp/Facebook previews.
   If anything fails, the normal blog page is sent unchanged. */
require __DIR__ . '/og-lib.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

$html = file_get_contents(__DIR__ . '/blog.html');
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$id = preg_match('#/blog/([^/]+)/?$#', $path, $m) ? rawurldecode($m[1]) : '';
$a = dai_article($id);
if (!$a) { echo $html; exit; }

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
/* same rules as render() in supabase-articles.js */
function inline_links($s) {
    return preg_replace('#\[([^\]]+)\]\(((?:/(?!/)|https://)[^\s)]*)\)#', '<a class="text-primary underline" href="$2">$1</a>', e($s));
}
function render_body($text) {
    $out = '';
    foreach (preg_split('/\n\s*\n/', str_replace("\r", '', (string) $text)) as $b) {
        $b = trim($b);
        if ($b === '') continue;
        if (strpos($b, '## ') === 0) { $out .= '<h2>' . e(substr($b, 3)) . '</h2>'; continue; }
        if (strpos($b, '### ') === 0) { $out .= '<h3>' . e(substr($b, 4)) . '</h3>'; continue; }
        $lines = explode("\n", $b);
        if (count(preg_grep('/^\s*- /', $lines)) === count($lines)) {
            $out .= '<ul>';
            foreach ($lines as $l) $out .= '<li>' . inline_links(preg_replace('/^\s*- /', '', $l)) . '</li>';
            $out .= '</ul>';
        } else $out .= '<p>' . implode('<br>', array_map('inline_links', $lines)) . '</p>';
    }
    return $out;
}

$title = trim((string) $a['title']);
$pageTitle = "$title | Daisolve";
$desc = trim((string) ($a['excerpt'] ?? ''));
$url = DAI_ORIGIN . '/blog/' . rawurlencode($a['id']);
$photo = (string) ($a['img'] ?? '');
$image = $photo !== '' ? DAI_ORIGIN . '/og-product-image.php?blog=' . rawurlencode($a['id']) . '&v=' . substr(md5($photo), 0, 8)
                       : DAI_ORIGIN . '/og-image.jpg';

$html = preg_replace('#<title>.*?</title>\s*#s', '', $html, 1);
$html = preg_replace('#<meta\s+(?:name|property)="(?:description|og:[^"]*|twitter:[^"]*)"[^>]*>\s*#', '', $html);
$html = preg_replace('#<link\s+rel="canonical"[^>]*>\s*#', '', $html);
$html = preg_replace('#<script type="application/ld\+json">.*?</script>\s*#s', '', $html);

$tags = '<title>' . e($pageTitle) . "</title>\n" .
        '<meta name="description" content="' . e($desc) . "\"/>\n" .
        '<link rel="canonical" href="' . e($url) . "\"/>\n";
foreach (['og:site_name' => 'Daisolve Technologies', 'og:locale' => 'en_KE', 'og:type' => 'article', 'og:title' => $title,
          'og:description' => $desc, 'og:url' => $url, 'og:image' => $image, 'og:image:alt' => $title] as $k => $v) {
    $tags .= '<meta property="' . $k . '" content="' . e($v) . "\"/>\n";
}
foreach (['twitter:card' => 'summary_large_image', 'twitter:title' => $title, 'twitter:description' => $desc, 'twitter:image' => $image] as $k => $v) {
    $tags .= '<meta name="' . $k . '" content="' . e($v) . "\"/>\n";
}
$ld = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $title, 'description' => $desc,
    'image' => [$photo !== '' ? $photo : $image], 'datePublished' => $a['created_at'] ?? null, 'inLanguage' => 'en-KE',
    'author' => ['@type' => 'Organization', 'name' => 'Daisolve Technologies'], 'mainEntityOfPage' => $url];
$tags .= '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . "</script>\n" .
         "<style>#top>:not(#detail){display:none}</style>\n";
$html = preg_replace_callback('#<meta charset="utf-8"\s*/?>#i', function ($m) use ($tags) { return $m[0] . "\n" . $tags; }, $html, 1);

/* the page script redraws this block once it runs */
$article = '<div id="detail"><article class="max-w-3xl mx-auto"><h1 class="text-3xl font-extrabold">' . e($title) . '</h1>' .
    ($photo !== '' ? '<img class="w-full rounded-xl my-4" src="' . e($photo) . '" alt="' . e($title) . '"/>' : '') .
    '<p>' . e($desc) . '</p>' . render_body($a['body'] ?? '') . '</article></div>';
$html = preg_replace_callback('#<div id="detail" class="hidden"></div>#', function () use ($article) { return $article; }, $html, 1);
echo $html;
