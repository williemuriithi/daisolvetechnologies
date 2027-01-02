<?php
/* Shared by product.php and og-product-image.php: reads one product from Supabase for link previews. */
const DAI_ORIGIN = 'https://www.daisolvetechnologies.co.ke';

function dai_sb_url() { return getenv('DAI_SB_URL') ?: 'https://jqheuhswyjvyvlkpncky.supabase.co'; }
/* the public "anon" key, the same one the website already uses in the browser */
function dai_sb_key() { return 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImpxaGV1aHN3eWp2eXZsa3BuY2t5Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3OTMzNjEzMjMsImV4cCI6MjEwODkzNzMyM30.3dZzaxGfE9QgDBSRnA9_c0yTmDYKf-tqbAccRmpoNGg'; }

function dai_fetch($url, $headers = []) {
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3]);
        $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
        return ($r === false || $code !== 200) ? null : $r;
    }
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['header' => implode("\r\n", $headers), 'timeout' => 8]]));
    return $r === false ? null : $r;
}

/* Returns the product row, or null. Cached for 10 minutes. */
function dai_product($id) {
    if ($id === '' || !preg_match('/^[A-Za-z0-9._+-]{1,120}$/', $id)) return null;
    $cache = sys_get_temp_dir() . '/dai_og_' . md5(dai_sb_url() . '|' . $id) . '.json';
    if (is_file($cache) && time() - filemtime($cache) < 600) {
        $p = json_decode((string) file_get_contents($cache), true);
        if (is_array($p)) return $p;
    }
    $key = dai_sb_key();
    $r = dai_fetch(dai_sb_url() . '/rest/v1/products?select=*&limit=1&id=eq.' . rawurlencode($id), ['apikey: ' . $key, 'Authorization: Bearer ' . $key]);
    $j = $r === null ? null : json_decode($r, true);
    if (empty($j[0])) return null;
    @file_put_contents($cache, json_encode($j[0]), LOCK_EX);
    return $j[0];
}

/* Returns a published blog article, or null. */
function dai_article($id) {
    if ($id === '' || !preg_match('/^[A-Za-z0-9._+-]{1,160}$/', $id)) return null;
    $key = dai_sb_key();
    $r = dai_fetch(dai_sb_url() . '/rest/v1/articles?select=*&limit=1&published=eq.true&id=eq.' . rawurlencode($id), ['apikey: ' . $key, 'Authorization: Bearer ' . $key]);
    $j = $r === null ? null : json_decode($r, true);
    return empty($j[0]) ? null : $j[0];
}

/* The product's main photo: the "img" column, else the first extra photo. '' when it has none. */
function dai_product_photo($p) {
    if (!empty($p['img'])) return (string) $p['img'];
    return !empty($p['details']['images'][0]) ? (string) $p['details']['images'][0] : '';
}
