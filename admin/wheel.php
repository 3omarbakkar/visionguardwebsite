<?php
// Spin-to-win results: who spun, what they won, and whether the code was used.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/perms.php'; require_perm('products');

function vgw_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function vgw_wa($phone, $text = '') {
    $p = preg_replace('/\D+/', '', (string)$phone);
    if ($p !== '' && $p[0] === '0') $p = substr($p, 1);
    return 'https://wa.me/20' . $p . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
date_default_timezone_set('Africa/Cairo');

$filter = (string)($_GET['f'] ?? 'all');
if (!in_array($filter, ['all', 'open', 'used', 'none'], true)) $filter = 'all';

$ready = true; $stats = []; $byPrize = []; $rows = [];
try {
    $pdo = db();
    // The table is created by api/wheel.php on the first spin; before that there is simply nothing to show.
    $exists = $pdo->query("SHOW TABLES LIKE 'vg_wheel_spins'")->fetch();
    if (!$exists) {
        $ready = false;
    } else {
        $stats = $pdo->query("SELECT
              COUNT(*) total,
              SUM(DATE(s.created_at) = CURDATE()) today,
              SUM(s.created_at >= NOW() - INTERVAL 7 DAY) week,
              SUM(s.percent > 0) won,
              SUM(s.percent > 0 AND COALESCE(p.used_count,0) > 0) used,
              SUM(s.percent > 0 AND COALESCE(p.used_count,0) = 0 AND s.ends_at >= CURDATE()) open_codes
            FROM vg_wheel_spins s LEFT JOIN vg_promo_codes p ON p.code = s.code")->fetch() ?: [];
        $byPrize = $pdo->query("SELECT percent, COUNT(*) c FROM vg_wheel_spins GROUP BY percent ORDER BY percent DESC")->fetchAll();
        $where = '';
        if ($filter === 'open') $where = 'WHERE s.percent > 0 AND COALESCE(p.used_count,0) = 0 AND s.ends_at >= CURDATE()';
        elseif ($filter === 'used') $where = 'WHERE s.percent > 0 AND COALESCE(p.used_count,0) > 0';
        elseif ($filter === 'none') $where = 'WHERE s.percent = 0';
        $rows = $pdo->query("SELECT s.phone, s.percent, s.code, s.ends_at, s.created_at, COALESCE(p.used_count,0) used
            FROM vg_wheel_spins s LEFT JOIN vg_promo_codes p ON p.code = s.code
            $where ORDER BY s.created_at DESC LIMIT 300")->fetchAll();
    }
} catch (Throwable $e) {
    error_log('Vision Guard admin wheel failed: ' . $e->getMessage());
    $ready = false;
}

$total = (int)($stats['total'] ?? 0);
$won = (int)($stats['won'] ?? 0);
$used = (int)($stats['used'] ?? 0);
$rate = $won > 0 ? round($used * 100 / $won) : 0;
$today = date('Y-m-d');

$page_title = 'عجلة الحظ';
$active = 'wheel';
require __DIR__ . '/includes/layout_top.php';
?>
<style>
.wh-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
.wh-kpi{padding:14px 16px;border:1px solid #e3e9f1;border-radius:14px;background:#fff}
.wh-kpi .lb{font-size:12.5px;color:#64748b}
.wh-kpi .vl{margin-top:6px;font-size:24px;font-weight:700;color:#0f1b2d;font-variant-numeric:tabular-nums}
.wh-kpi .vl small{font-size:12px;font-weight:600;color:#64748b;margin-inline-start:4px}
.wh-kpi .sb{font-size:12px;color:#64748b;margin-top:2px}
.wh-bars{display:flex;flex-direction:column;gap:8px}
.wh-bar{display:grid;grid-template-columns:72px minmax(0,1fr) 42px;align-items:center;gap:10px;font-size:13.5px}
.wh-bar i{display:block;height:10px;border-radius:99px;background:#e8eef6;overflow:hidden}
.wh-bar i b{display:block;height:100%;border-radius:inherit;background:linear-gradient(90deg,#05b3e9,#0667a5)}
.wh-bar span:last-child{text-align:end;font-variant-numeric:tabular-nums;color:#51607a}
.wh-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.wh-tabs a{padding:7px 14px;border-radius:99px;border:1px solid #d9e2ee;background:#fff;color:#0f1b2d;font-weight:700;font-size:13.5px;text-decoration:none}
.wh-tabs a.on{background:#0667a5;border-color:#0667a5;color:#fff}
.wh-st{display:inline-block;padding:3px 10px;border-radius:99px;font-size:12px;font-weight:700;white-space:nowrap}
.wh-st.used{background:#e3f6ea;color:#15803d}.wh-st.open{background:#e6f3fb;color:#0667a5}.wh-st.exp{background:#f1f5f9;color:#64748b}.wh-st.none{background:#f1f5f9;color:#64748b}
.wh-code{font-family:ui-monospace,Consolas,monospace;direction:ltr;letter-spacing:.5px}
.wh-wa{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:99px;background:#25d366;color:#fff !important;font-size:12.5px;font-weight:700;text-decoration:none;white-space:nowrap}
.wh-wa:focus-visible,.wh-tabs a:focus-visible{outline:2px solid #1d4ed8;outline-offset:2px}
.wh-tbl{width:100%;overflow-x:auto}
.wh-tbl td,.wh-tbl th{white-space:nowrap}
/* The admin theme makes th sticky; inside this scrolling wrapper that pins the header over the first row. */
.wh-tbl th{position:static}
@media(max-width:560px){.wh-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.wh-kpi .vl{font-size:20px}}
html[data-theme=dark] .wh-kpi,html[data-theme=dark] .wh-tabs a:not(.on){background:transparent;border-color:rgba(255,255,255,.14);color:inherit}
html[data-theme=dark] .wh-kpi .vl{color:inherit}
</style>

<?php if (!$ready): ?>
<div class="card"><p class="muted">لسه محدش لفّ العجلة. أول ما حد يلفّ من الموقع، النتايج هتظهر هنا.</p></div>
<?php else: ?>

<div class="wh-kpis">
  <div class="wh-kpi"><div class="lb">عدد اللفّات</div><div class="vl"><?= $total ?></div><div class="sb">النهارده <?= (int)($stats['today'] ?? 0) ?> · آخر ٧ أيام <?= (int)($stats['week'] ?? 0) ?></div></div>
  <div class="wh-kpi"><div class="lb">كسبوا كود خصم</div><div class="vl"><?= $won ?></div><div class="sb">من <?= $total ?> لفّة</div></div>
  <div class="wh-kpi"><div class="lb">أكواد اتستخدمت في طلبات</div><div class="vl"><?= $used ?><small><?= $rate ?>%</small></div><div class="sb">من الأكواد اللي اتكسبت</div></div>
  <div class="wh-kpi"><div class="lb">أكواد لسه صالحة ومتستخدمتش</div><div class="vl"><?= (int)($stats['open_codes'] ?? 0) ?></div><div class="sb">فرصة تكلمهم على واتساب</div></div>
</div>

<div class="card">
  <h3 style="margin-top:0">توزيع الجوايز</h3>
  <div class="wh-bars">
  <?php $mx = max(1, max(array_map(function ($r) { return (int)$r['c']; }, $byPrize ?: [['c' => 1]])));
  foreach ($byPrize as $r): $p = (int)$r['percent']; $c = (int)$r['c']; ?>
    <div class="wh-bar"><span><?= $p > 0 ? 'خصم ' . $p . '%' : 'حظ أوفر' ?></span><i><b style="width:<?= round($c * 100 / $mx) ?>%"></b></i><span><?= $c ?></span></div>
  <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="wh-tabs" role="tablist" aria-label="فلترة النتايج">
    <?php foreach (['all' => 'الكل', 'open' => 'كود صالح ومتستخدمش', 'used' => 'اتستخدم', 'none' => 'حظ أوفر'] as $k => $lb): ?>
      <a href="?f=<?= $k ?>" class="<?= $filter === $k ? 'on' : '' ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= vgw_h($lb) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?>
    <p class="muted">مفيش نتايج هنا.</p>
  <?php else: ?>
  <div class="wh-tbl">
  <table>
    <thead><tr><th>التاريخ</th><th>الموبايل</th><th>الجايزة</th><th>الكود</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $p = (int)$r['percent']; $code = (string)($r['code'] ?? ''); $ends = (string)($r['ends_at'] ?? '');
      if ($p <= 0) { $st = ['none', 'حظ أوفر']; }
      elseif ((int)$r['used'] > 0) { $st = ['used', 'اتستخدم ✓']; }
      elseif ($ends !== '' && $ends < $today) { $st = ['exp', 'انتهى']; }
      else { $st = ['open', 'صالح لحد ' . date('d/m', strtotime($ends))]; }
      $msg = $st[0] === 'open'
        ? 'أهلاً! معاك Vision Guard 👋 كسبت خصم ' . $p . '% من عجلة الحظ على موقعنا. كودك: ' . $code . ' وصالح لحد ' . date('d/m', strtotime($ends)) . '. تحب نساعدك تختار النظام المناسب؟'
        : 'أهلاً! معاك Vision Guard 👋 شكراً إنك جرّبت عجلة الحظ على موقعنا. تحب نساعدك تختار نظام المراقبة المناسب؟';
    ?>
      <tr>
        <td><?= vgw_h(date('d/m H:i', strtotime((string)$r['created_at']))) ?></td>
        <td dir="ltr" style="text-align:start"><?= vgw_h($r['phone']) ?></td>
        <td><?= $p > 0 ? 'خصم ' . $p . '%' : '—' ?></td>
        <td class="wh-code"><?= $code !== '' ? vgw_h($code) : '—' ?></td>
        <td><span class="wh-st <?= $st[0] ?>"><?= vgw_h($st[1]) ?></span></td>
        <td><?php if ($st[0] !== 'used'): ?><a class="wh-wa" href="<?= vgw_h(vgw_wa($r['phone'], $msg)) ?>" target="_blank" rel="noopener">واتساب</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if (count($rows) >= 300): ?><p class="muted">بيظهر آخر ٣٠٠ نتيجة بس.</p><?php endif; ?>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
