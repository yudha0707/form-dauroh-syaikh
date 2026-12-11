<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const DB_FILE = __DIR__ . '/data.sqlite';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
    ]);

    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    init_schema($pdo);
    return $pdo;
}

function init_schema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS registrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reg_code TEXT NOT NULL UNIQUE,
            nama_lengkap TEXT NOT NULL,
            alamat_lengkap TEXT NOT NULL,
            no_wa TEXT NOT NULL,
            no_wa_normalized TEXT NOT NULL,
            registration_type TEXT NOT NULL DEFAULT 'utusan_lembaga',
            tempat_mengajar TEXT NOT NULL,
            nama_pesantren TEXT NOT NULL,
            nama_yayasan TEXT NOT NULL,
            konfirmasi_bahasa INTEGER NOT NULL DEFAULT 1,
            konfirmasi_selesai INTEGER NOT NULL DEFAULT 1,
            konfirmasi_disiplin INTEGER NOT NULL DEFAULT 1,
            konfirmasi_izin_pribadi INTEGER NOT NULL DEFAULT 0,
            checked_in INTEGER NOT NULL DEFAULT 0,
            checked_in_at TEXT DEFAULT NULL,
            created_at TEXT NOT NULL
        );

        CREATE INDEX IF NOT EXISTS idx_registrations_wa ON registrations(no_wa_normalized);
        CREATE INDEX IF NOT EXISTS idx_registrations_code ON registrations(reg_code);
        CREATE INDEX IF NOT EXISTS idx_registrations_checkin ON registrations(checked_in);
    ");

    // Migrasi aman untuk database yang sudah memiliki tabel registrations.
    $columns = $pdo->query('PRAGMA table_info(registrations)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('registration_type', $columns, true)) {
        $pdo->exec("ALTER TABLE registrations ADD COLUMN registration_type TEXT NOT NULL DEFAULT 'utusan_lembaga'");
    }
    if (!in_array('konfirmasi_izin_pribadi', $columns, true)) {
        $pdo->exec('ALTER TABLE registrations ADD COLUMN konfirmasi_izin_pribadi INTEGER NOT NULL DEFAULT 0');
    }

    $defaults = [
        'quota' => '100',
        'is_open' => '1',
        'event_title' => 'Dauroh Kitab Bersama Syaikh Dr. Amin Al Anshori',
        'event_aka' => '',
        'event_subtitle' => 'Khusus Asatidzah Mampu Berbahasa Arab Aktif dan Pasif',
        'event_info' => '',
        'admin_wa' => '',
        'admin_wa_2' => '',
        'wa_group_url' => 'https://chat.whatsapp.com/EeMRsKnmCmbIfxhtWkUaeB',
        'scan_pin' => '2026',
        'admin_username' => 'admin',
        'admin_password_hash' => password_hash('dauroh2026', PASSWORD_DEFAULT),
    ];

    $stmt = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (:key, :value)');
    foreach ($defaults as $k => $v) {
        $stmt->execute([':key' => $k, ':value' => $v]);
    }

    // Pastikan nama Syaikh di database lama ikut diperbarui
    $pdo->exec("UPDATE settings SET value = 'Dauroh Kitab Bersama Syaikh Dr. Amin Al Anshori' WHERE key = 'event_title' AND value LIKE '%Amin Muhammad Amin%'");
    $pdo->exec("UPDATE settings SET value = '' WHERE key = 'event_aka' AND value = 'Syaikh Dr. Amin Al Anshori'");
}

function get_all_settings(PDO $pdo): array
{
    $rows = $pdo->query('SELECT key, value FROM settings')->fetchAll();
    $map = [];
    foreach ($rows as $row) {
        $map[$row['key']] = $row['value'];
    }
    return $map;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO settings (key, value) VALUES (:k, :v) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([':k' => $key, ':v' => $value]);
}

function normalize_wa(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8')) {
        return '62' . $digits;
    }
    return $digits;
}

function generate_reg_code(PDO $pdo): string
{
    // Karakter acak tanpa angka dan huruf yang membingungkan (tanpa 0, O, 1, I)
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $charsLen = strlen($chars);

    for ($attempt = 0; $attempt < 30; $attempt++) {
        $part1 = '';
        $part2 = '';
        for ($i = 0; $i < 4; $i++) {
            $part1 .= $chars[random_int(0, $charsLen - 1)];
            $part2 .= $chars[random_int(0, $charsLen - 1)];
        }
        $code = 'DRH-' . $part1 . '-' . $part2;
        $check = $pdo->prepare('SELECT 1 FROM registrations WHERE reg_code = :code');
        $check->execute([':code' => $code]);
        if (!$check->fetchColumn()) {
            return $code;
        }
    }

    return 'DRH-' . strtoupper(bin2hex(random_bytes(4)));
}

function get_registration_stats(PDO $pdo): array
{
    $settings = get_all_settings($pdo);
    $quota = max(0, (int) ($settings['quota'] ?? 100));
    $isOpenFlag = ($settings['is_open'] ?? '1') === '1';

    $total = (int) $pdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();
    $checkedIn = (int) $pdo->query('SELECT COUNT(*) FROM registrations WHERE checked_in = 1')->fetchColumn();
    $remaining = max(0, $quota - $total);
    $isFull = $quota > 0 && $total >= $quota;
    $canRegister = $isOpenFlag && !$isFull;

    return [
        'total' => $total,
        'checked_in' => $checkedIn,
        'quota' => $quota,
        'remaining' => $remaining,
        'is_open' => $isOpenFlag,
        'is_full' => $isFull,
        'can_register' => $canRegister,
        'event_title' => $settings['event_title'] ?? 'Dauroh Kitab Bersama Syaikh Dr. Amin Al Anshori',
        'event_aka' => $settings['event_aka'] ?? '',
        'event_subtitle' => $settings['event_subtitle'] ?? 'Khusus Asatidzah Mampu Berbahasa Arab Aktif dan Pasif',
        'event_info' => $settings['event_info'] ?? '',
        'admin_wa' => $settings['admin_wa'] ?? '',
        'admin_wa_2' => $settings['admin_wa_2'] ?? '',
        'wa_group_url' => $settings['wa_group_url'] ?? 'https://chat.whatsapp.com/EeMRsKnmCmbIfxhtWkUaeB',
        'scan_pin' => $settings['scan_pin'] ?? '2026',
    ];
}

function get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function is_scan_authorized(): bool
{
    return is_admin_logged_in() || (!empty($_SESSION['scan_unlocked']) && $_SESSION['scan_unlocked'] === true);
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function clean_text(mixed $value, int $maxLen = 300): string
{
    $text = trim((string) ($value ?? ''));
    $text = preg_replace('/[\r\n]+/', "\n", $text) ?? $text;
    if (mb_strlen($text, 'UTF-8') > $maxLen) {
        $text = mb_substr($text, 0, $maxLen, 'UTF-8');
    }
    return $text;
}
