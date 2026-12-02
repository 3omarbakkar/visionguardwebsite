<?php
/**
 * Vision Guard - 404 handler (ErrorDocument in .htaccess).
 * 1. Serves the clean URLs (/shop, /about, /p/slug, /c/slug, /sitemap.xml ...) itself, so they keep working
 *    even when the host does not apply the RewriteRules in .htaccess. Same routes as .htaccess and dev/router.php.
 * 2. Anything else gets a branded Arabic 404 page with a real 404 status.
 */
$root = __DIR__;
chdir($root);
$reqUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$path = (string)parse_url($reqUri, PHP_URL_PATH);
$qs = (string)parse_url($reqUri, PHP_URL_QUERY);
$self = basename($path) === 'error404.php';   // opened directly

if (!$self) {
    $route = null;
    if (preg_match('#^/(shop|planner|about|faq|contact|cart|account)/$#', $path, $m)) {
        header('Location: /' . $m[1] . ($qs !== '' ? '?' . $qs : ''), true, 301);
        exit;
    }
    if (preg_match('#^/(shop|planner|about|faq|contact|cart|account)$#', $path, $m)) $route = ['index.php', ['page' => $m[1]]];
    elseif (preg_match('#^/p/([A-Za-z0-9-]+)/?$#', $path, $m)) $route = ['product.php', ['s' => $m[1]]];
    elseif (preg_match('#^/c/([a-z0-9-]+)/?$#', $path, $m)) $route = ['category.php', ['c' => $m[1]]];
    elseif ($path === '/sitemap.xml') $route = ['sitemap.php', []];
    if ($route !== null && is_file($root . '/' . $route[0])) {
        $q = [];
        if ($qs !== '') parse_str($qs, $q);
        $_GET = array_merge($q, $route[1]);   // route values win over the query string, as with QSA
        $_SERVER['QUERY_STRING'] = http_build_query($_GET);
        http_response_code(200);
        require $root . '/' . $route[0];
        exit;
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>الصفحة غير موجودة | Vision Guard</title>
<style>
:root{--bg:#f5f8fb;--card:#fff;--text:#0f1b2d;--muted:#5b6b7f;--accent:#0667a5;--line:#e1e8f1}
@media (prefers-color-scheme:dark){:root{--bg:#10151d;--card:#182030;--text:#f1f5f9;--muted:#9fb0c4;--accent:#38bdf8;--line:#2a3547}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px 16px;background:var(--bg);color:var(--text);font-family:system-ui,-apple-system,"Segoe UI",Tahoma,Arial,sans-serif;line-height:1.7}
.box{width:100%;max-width:460px;background:var(--card);border:1px solid var(--line);border-radius:18px;padding:32px 24px;text-align:center}
.code{font-size:64px;font-weight:800;color:var(--accent);line-height:1}
h1{font-size:22px;margin:12px 0 6px}
p{margin:0 0 20px;color:var(--muted)}
.links{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
.links a{padding:10px 18px;border-radius:99px;border:1px solid var(--line);color:var(--text);text-decoration:none;font-weight:600;font-size:14.5px}
.links a.main{background:var(--accent);border-color:var(--accent);color:#fff}
@media (prefers-color-scheme:dark){.links a.main{color:#0b1220}}
</style>
</head>
<body>
<main class="box">
  <div class="code" dir="ltr">404</div>
  <h1>الصفحة غير موجودة</h1>
  <p>الرابط ده مش موجود أو اتنقل. تقدر ترجع للرئيسية أو تتصفح المنتجات.</p>
  <div class="links">
    <a class="main" href="/">الرئيسية</a>
    <a href="/shop">المتجر</a>
    <a href="/planner">مخطط التغطية</a>
    <a href="/contact">تواصل معنا</a>
  </div>
</main>
</body>
</html>
