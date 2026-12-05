<?php
// Spin-to-win wheel settings, shared by api/wheel.php (the public wheel) and admin/wheel.php (the controls).
// Stored in the existing `settings` table: wheel_enabled ("1"/"0") and wheel_segments (JSON, 8 slices).

const VG_WHEEL_SLICES = 8;
// Same odds as the first release: 5% 35, 7% 25, 10% 20, 15% 5, no luck 15 (each shared by its slices).
const VG_WHEEL_DEFAULT_SEGMENTS = [
    ['percent' => 5,  'weight' => 35],
    ['percent' => 0,  'weight' => 15],
    ['percent' => 7,  'weight' => 25],
    ['percent' => 10, 'weight' => 40],
    ['percent' => 5,  'weight' => 35],
    ['percent' => 15, 'weight' => 10],
    ['percent' => 7,  'weight' => 25],
    ['percent' => 0,  'weight' => 15],
];

/** True when $segments is exactly 8 slices, each percent 0-50 and weight 0-1000, with at least one weight above 0. */
function vg_wheel_valid($segments): bool {
    if (!is_array($segments) || count($segments) !== VG_WHEEL_SLICES) return false;
    $sum = 0;
    foreach ($segments as $s) {
        if (!is_array($s) || !isset($s['percent'], $s['weight'])) return false;
        if (!is_int($s['percent']) || $s['percent'] < 0 || $s['percent'] > 50) return false;
        if (!is_int($s['weight']) || $s['weight'] < 0 || $s['weight'] > 1000) return false;
        $sum += $s['weight'];
    }
    return $sum > 0;
}

/** Current wheel config: ['enabled' => bool, 'segments' => [['percent'=>int,'weight'=>int] x 8]]. Falls back to the defaults. */
function vg_wheel_config(PDO $pdo): array {
    $cfg = ['enabled' => true, 'segments' => VG_WHEEL_DEFAULT_SEGMENTS];
    try {
        $rows = $pdo->query("SELECT meta_key, meta_value FROM settings WHERE meta_key IN ('wheel_enabled','wheel_segments')")->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Throwable $e) {
        return $cfg;
    }
    if (isset($rows['wheel_enabled'])) $cfg['enabled'] = $rows['wheel_enabled'] !== '0';
    if (isset($rows['wheel_segments'])) {
        $seg = json_decode((string)$rows['wheel_segments'], true);
        if (vg_wheel_valid($seg)) $cfg['segments'] = array_values($seg);
    }
    return $cfg;
}

function vg_wheel_save(PDO $pdo, bool $enabled, array $segments): void {
    $st = $pdo->prepare('INSERT INTO settings (meta_key, meta_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)');
    $st->execute(['wheel_enabled', $enabled ? '1' : '0']);
    $st->execute(['wheel_segments', json_encode(array_values($segments))]);
}

/** Numbers the owner has barred from the wheel (admin/wheel.php). Created on first use. */
function vg_wheel_blocked_init(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS vg_wheel_blocked (
        phone VARCHAR(16) NOT NULL PRIMARY KEY,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8mb4");
}

function vg_wheel_is_blocked(PDO $pdo, string $phone): bool {
    $s = $pdo->prepare('SELECT 1 FROM vg_wheel_blocked WHERE phone = ?');
    $s->execute([$phone]);
    return (bool)$s->fetchColumn();
}
