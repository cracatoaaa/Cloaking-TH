<?php

$TARGET_TH      = 'https://bunny555win.bunny555th3.com/register';  // redirect: TH + mobile + referer FB
$TARGET_DEFAULT = 'https://www.tarad.com/';                    // redirect: selain kriteria
$BOT_TARGET     = 'https://www.tarad.com/';                    // konten untuk bot (FB, Google, dll)

/* ============================================
   HEADER ANTI-CACHE
============================================ */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

/* ============================================
   1. DETEKSI BOT
============================================ */
function is_bot($ua) {
    if ($ua === '') return false;
    $bots = [
        'facebookexternalhit', 'facebot', 'twitterbot', 'linkedinbot',
        'whatsapp', 'telegrambot', 'slackbot', 'discordbot',
        'googlebot', 'bingbot', 'yandexbot', 'duckduckbot',
        'applebot', 'pinterestbot', 'redditbot', 'skypeuripreview',
        'embedly', 'quora link preview', 'outbrain', 'vkshare',
        'w3c_validator', 'baiduspider', 'ia_archiver',
    ];
    $ua_lower = strtolower($ua);
    foreach ($bots as $b) {
        if (strpos($ua_lower, $b) !== false) return true;
    }
    return false;
}

/* ============================================
   2. DETEKSI MOBILE DEVICE (FIXED)
   - iPhone/iPad/iPod: UA resmi iOS mengandung "Mac OS X",
     jadi keyword itu DIHAPUS dari desktop guard.
   - Mobile keyword dicek DULU, desktop guard sebagai verifikasi.
============================================ */
function is_mobile($ua) {
    if ($ua === '') return false;

    $mobile = [
        'iphone', 'ipod', 'ipad',                // iOS (jangan tambah 'mac os x'!)
        'android',                                // Android phone & tablet
        'webos', 'blackberry', 'bb10',
        'opera mini', 'opera mobi', 'opera tablet',
        'iemobile', 'windows phone', 'wpdesktop',
        'mobile', 'fennec', 'uc browser', 'ucweb',
        'samsungbrowser', 'miuibrowser', 'huaweibrowser',
        'nokia', 'sonyericsson', 'symbian',
    ];

    // Desktop guard — 'mac os x' SENGAJA DIHILANGKAN (iPhone UA punya "like Mac OS X")
    $desktop = ['windows nt', 'macintosh', 'x11', 'crkey', 'smart-tv'];

    $ua_lower = strtolower($ua);

    // 1. Cek mobile keyword dulu
    foreach ($mobile as $m) {
        if (strpos($ua_lower, $m) !== false) {

            // 2. Verifikasi: jika BUKAN iOS tapi ada keyword desktop → anggap desktop
            $is_ios = (strpos($ua_lower, 'iphone') !== false
                    || strpos($ua_lower, 'ipod')  !== false
                    || strpos($ua_lower, 'ipad')  !== false);

            if (!$is_ios) {
                foreach ($desktop as $d) {
                    if (strpos($ua_lower, $d) !== false) return false;
                }
            }
            return true;
        }
    }

    // 3. Tidak ada mobile keyword → pastikan ini bukan desktop
    foreach ($desktop as $d) {
        if (strpos($ua_lower, $d) !== false) return false;
    }

    return false;
}

/* ============================================
   3. DETEKSI REFERER FACEBOOK / IN-APP FB
============================================ */
function is_facebook_referer($ref) {
    if ($ref === '' || $ref === null) return false;
    if (stripos($ref, 'facebook.com') !== false) return true;
    if (stripos($ref, 'fb.com')       !== false) return true;
    if (stripos($ref, 'fb.me')        !== false) return true;
    if (stripos($ref, 'fbcdn.net')    !== false) return true;
    if (stripos($ref, 'fb.gg')        !== false) return true;
    return false;
}

/* ============================================
   4. DETEKSI NEGARA (Cloudflare header)
============================================ */
function cf_country() {
    if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
        $cc = strtoupper(trim($_SERVER['HTTP_CF_IPCOUNTRY']));
        if (strlen($cc) === 2 && $cc !== 'XX') {
            return $cc;
        }
    }
    return '';
}

/* ============================================
   5. FETCH KONTEN UNTUK BOT
============================================ */
function fetch_remote($url, $timeout = 10) {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIFS      => 3,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($resp !== false && $code < 400) ? $resp : false;
    }
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => ['timeout' => $timeout, 'user_agent' => 'Mozilla/5.0'],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        return @file_get_contents($url, false, $ctx);
    }
    return false;
}

/* ============================================
   6. DEBUG MODE (TESTING) — HAPUS ATAU KOMENTARI
      SETELAH TESTING SELESAI
      Akses: https://domainkamu.com/?debug=1
============================================ */
if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ref = $_SERVER['HTTP_REFERER']    ?? '';
    $cc  = cf_country();

    echo "<pre>";
    echo "=== DEBUG INFO ===\n\n";
    echo "Negara (CF):      " . ($cc ?: '(kosong)') . "\n";
    echo "Mobile:           " . (is_mobile($ua) ? 'YA' : 'TIDAK') . "\n";
    echo "Bot:              " . (is_bot($ua) ? 'YA' : 'TIDAK') . "\n";
    echo "Referer FB:       " . (is_facebook_referer($ref) ? 'YA' : 'TIDAK') . "\n";
    echo "Referer mentah:   " . ($ref ?: '(kosong)') . "\n\n";
    echo "UA mentah:\n" . ($ua ?: '(kosong)') . "\n\n";

    echo "KEPUTUSAN: ";
    if (is_bot($ua)) {
        echo "Bot → tampilkan konten BOT_TARGET\n";
    } elseif ($cc === 'TH' && is_mobile($ua) && is_facebook_referer($ref)) {
        echo "LOLOS SEMUA KRITERIA → redirect TARGET_TH ($TARGET_TH)\n";
    } else {
        echo "TIDAK LOLOS → redirect TARGET_DEFAULT ($TARGET_DEFAULT)\n";
    }
    echo "</pre>";
    exit;
}

/* ============================================
   EKSEKUSI UTAMA
============================================ */
$ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ref = $_SERVER['HTTP_REFERER']    ?? '';

// 1. Bot (FB crawler, Google, dll) → tampilkan konten $BOT_TARGET
if (is_bot($ua)) {
    $html = fetch_remote($BOT_TARGET);
    if ($html !== false) {
        header('Content-Type: text/html; charset=UTF-8');
        echo $html;
    } else {
        header("Location: $BOT_TARGET", true, 302);
    }
    exit;
}

$cc     = cf_country();
$mobile = is_mobile($ua);
$fb_ref = is_facebook_referer($ref);

// 2. LOLOS SEMUA KRITERIA: TH + Mobile + Referer FB → redirect target
if ($cc === 'TH' && $mobile && $fb_ref) {
    header("Location: $TARGET_TH", true, 302);
    exit;
}

// 3. Semua selain kriteria → redirect default
header("Location: $TARGET_DEFAULT", true, 302);
exit;