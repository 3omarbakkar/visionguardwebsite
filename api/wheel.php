<?php
// Spin-to-win wheel. The visitor gives a mobile number, the SERVER picks the prize,
// and a single-use promo code (prefix SPIN) is created in vg_promo_codes.
// One spin per phone number for ever; the same number always gets its first result back.
require_once __DIR__ . '/../admin/includes/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function vg_wheel_out(array $body, int $status = 200): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/_wheel_cfg.php';

/** The answer for someone who already spun: their first result plus whether the code can still be used
 *  ('ok', 'used', 'cancelled', 'expired', or 'none' when the prize had no code). */
function vg_wheel_again(PDO $pdo, array $row): array {
    $state = 'none';
    if ((string)$row['code'] !== '') {
        $state = 'ok';
        $q = $pdo->prepare('SELECT active, used_count FROM vg_promo_codes WHERE code = ?');
        $q->execute([$row['code']]);
        $p = $q->fetch(PDO::FETCH_ASSOC);
        if (!$p || (int)$p['active'] === 0) $state = 'cancelled';
        elseif ((int)$p['used_count'] > 0) $state = 'used';
        elseif ((string)$row['ends_at'] !== '' && (string)$row['ends_at'] < date('Y-m-d')) $state = 'expired';
    }
    return ['ok' => true, 'again' => true, 'segment' => (int)$row['segment'], 'percent' => (int)$row['percent'],
        'code' => $row['code'], 'ends_at' => $row['ends_at'], 'state' => $state];
}
const VG_WHEEL_CODE_DAYS = 7;
const VG_WHEEL_IP_PER_DAY = 3;

// Public wheel settings: is it on, and what is printed on each of the 8 slices (percent only; weights stay private).
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['config'])) {
    try { $cfg = vg_wheel_config(db()); } catch (Throwable $e) { $cfg = ['enabled' => false, 'segments' => VG_WHEEL_DEFAULT_SEGMENTS]; }
    vg_wheel_out(['ok' => true, 'enabled' => $cfg['enabled'], 'percents' => array_map(function ($s) { return $s['percent']; }, $cfg['segments'])]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') vg_wheel_out(['ok' => false, 'error' => 'method_not_allowed'], 405);

// Same-origin only (same rule as api/customer.php).
$host = preg_replace('/:\d+$/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? '')));
$from = (string)($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));
$fromHost = strtolower((string)(parse_url($from, PHP_URL_HOST) ?? ''));
if ($host === '' || $fromHost !== $host) vg_wheel_out(['ok' => false, 'error' => 'bad_origin'], 403);

$data = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($data)) vg_wheel_out(['ok' => false, 'error' => 'bad_json'], 400);
if (!empty($data['website'])) vg_wheel_out(['ok' => false, 'error' => 'bad_phone'], 422); // honeypot

// Normalise an Egyptian mobile number (Arabic digits, +20 / 0020 prefixes).
$phone = strtr((string)($data['phone'] ?? ''), ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
$phone = preg_replace('/\D+/', '', $phone);
if (strpos($phone, '0020') === 0) $phone = substr($phone, 4);
elseif (strpos($phone, '20') === 0 && strlen($phone) === 12) $phone = substr($phone, 2);
if (strlen($phone) === 10 && $phone[0] === '1') $phone = '0' . $phone;
if (!preg_match('/^01[0125][0-9]{8}$/', $phone)) vg_wheel_out(['ok' => false, 'error' => 'bad_phone'], 422);

$ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

try {
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS vg_promo_codes (
        code VARCHAR(32) NOT NULL PRIMARY KEY,
        percent TINYINT UNSIGNED NOT NULL,
        ends_at DATE NULL,
        active TINYINT(1) NOT NULL DEFAULT 1,
        max_uses INT UNSIGNED NULL,
        used_count INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS vg_wheel_spins (
        phone VARCHAR(16) NOT NULL PRIMARY KEY,
        segment TINYINT UNSIGNED NOT NULL,
        percent TINYINT UNSIGNED NOT NULL,
        code VARCHAR(32) NULL,
        ends_at DATE NULL,
        ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_ip_time (ip_hash, created_at)
    ) DEFAULT CHARSET=utf8mb4");

    // Barred by the owner: no spin and no result.
    vg_wheel_blocked_init($pdo);
    if (vg_wheel_is_blocked($pdo, $phone)) vg_wheel_out(['ok' => false, 'error' => 'blocked'], 403);

    // Already spun: return the first result, never a new prize.
    $s = $pdo->prepare('SELECT segment, percent, code, ends_at FROM vg_wheel_spins WHERE phone = ?');
    $s->execute([$phone]);
    if ($row = $s->fetch()) {
        vg_wheel_out(vg_wheel_again($pdo, $row));
    }

    // Limit new spins per network so one person cannot farm codes with made-up numbers.
    $s = $pdo->prepare('SELECT COUNT(*) FROM vg_wheel_spins WHERE ip_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)');
    $s->execute([$ipHash]);
    if ((int)$s->fetchColumn() >= VG_WHEEL_IP_PER_DAY) vg_wheel_out(['ok' => false, 'error' => 'too_many'], 429);

    // Switched off in the admin panel: nobody gets a new spin (people who already spun still see their result above).
    $cfg = vg_wheel_config($pdo);
    if (!$cfg['enabled']) vg_wheel_out(['ok' => false, 'error' => 'closed'], 403);

    // Weighted draw on the server: each of the 8 slices has its own weight.
    $segments = $cfg['segments'];
    $total = 0; foreach ($segments as $s) $total += $s['weight'];
    $roll = random_int(1, $total);
    $segment = count($segments) - 1;
    foreach ($segments as $i => $s) { if (($roll -= $s['weight']) <= 0) { $segment = $i; break; } }
    $percent = (int)$segments[$segment]['percent'];

    $pdo->beginTransaction();
    $code = null; $endsAt = null;
    if ($percent > 0) {
        $endsAt = date('Y-m-d', strtotime('+' . VG_WHEEL_CODE_DAYS . ' days'));
        $ins = $pdo->prepare('INSERT INTO vg_promo_codes (code, percent, ends_at, active, max_uses) VALUES (?, ?, ?, 1, 1)');
        for ($i = 0; $i < 5 && $code === null; $i++) {
            $try = 'SPIN' . strtoupper(substr(str_replace(['0', 'O', '1', 'I'], '', bin2hex(random_bytes(6))), 0, 6));
            if (strlen($try) < 10) continue;
            try { $ins->execute([$try, $percent, $endsAt]); $code = $try; } catch (PDOException $e) { /* duplicate code, retry */ }
        }
        if ($code === null) throw new RuntimeException('could not create a unique code');
    }
    $pdo->prepare('INSERT INTO vg_wheel_spins (phone, segment, percent, code, ends_at, ip_hash) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$phone, $segment, $percent, $code, $endsAt, $ipHash]);
    $pdo->commit();

    vg_wheel_out(['ok' => true, 'again' => false, 'segment' => $segment, 'percent' => $percent, 'code' => $code, 'ends_at' => $endsAt]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    // Two requests for the same phone at once: the loser re-reads the winner's row.
    if ($e->getCode() === '23000' && isset($pdo)) {
        $s = $pdo->prepare('SELECT segment, percent, code, ends_at FROM vg_wheel_spins WHERE phone = ?');
        $s->execute([$phone]);
        if ($row = $s->fetch()) {
            vg_wheel_out(vg_wheel_again($pdo, $row));
        }
    }
    error_log('Vision Guard wheel failed: ' . $e->getMessage());
    vg_wheel_out(['ok' => false, 'error' => 'server'], 500);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Vision Guard wheel failed: ' . $e->getMessage());
    vg_wheel_out(['ok' => false, 'error' => 'server'], 500);
}
