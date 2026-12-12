<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

$input = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }
    if (empty($input) && !empty($_POST)) {
        $input = $_POST;
    }
    if ($action === '' && isset($input['action'])) {
        $action = (string) $input['action'];
    }
}

function require_admin_csrf(array $input): void
{
    if (!is_admin_logged_in()) {
        json_response(['ok' => false, 'message' => 'Sesi admin berakhir. Silakan masuk kembali.'], 401);
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? null);
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        json_response(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
    }
}

try {
    switch ($action) {
        case 'public_status': {
            json_response([
                'ok' => true,
                'data' => get_registration_stats($pdo),
            ]);
        }

        case 'register': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }

            $registrationType = ($input['registration_type'] ?? 'utusan_lembaga') === 'pribadi' ? 'pribadi' : 'utusan_lembaga';
            $nama = clean_text($input['nama_lengkap'] ?? '', 150);
            $alamat = clean_text($input['alamat_lengkap'] ?? '', 400);
            $noWaRaw = clean_text($input['no_wa'] ?? '', 30);
            $noWaNorm = normalize_wa($noWaRaw);
            $tempatMengajar = clean_text($input['tempat_mengajar'] ?? '', 180);
            $namaYayasan = clean_text($input['nama_yayasan'] ?? '', 180);
            $kIzinPribadi = !empty($input['konfirmasi_izin_pribadi']) ? 1 : 0;
            $waGroupJoined = !empty($input['wa_group_joined']);

            $kBahasa = !empty($input['konfirmasi_bahasa']) ? 1 : 0;
            $kSelesai = !empty($input['konfirmasi_selesai']) ? 1 : 0;
            $kDisiplin = !empty($input['konfirmasi_disiplin']) ? 1 : 0;

            $errors = [];
            if (mb_strlen($nama, 'UTF-8') < 3) {
                $errors['nama_lengkap'] = 'Nama lengkap wajib diisi minimal 3 karakter.';
            }
            if (mb_strlen($alamat, 'UTF-8') < 8) {
                $errors['alamat_lengkap'] = 'Alamat lengkap wajib diisi dengan jelas.';
            }
            if ($noWaNorm === '' || strlen($noWaNorm) < 9 || strlen($noWaNorm) > 16) {
                $errors['no_wa'] = 'Masukkan nomor WhatsApp aktif yang valid (contoh: 081234567890).';
            }
            if ($tempatMengajar === '') {
                $errors['tempat_mengajar'] = 'Mengajar di Sekolah wajib diisi.';
            }
            if ($namaYayasan === '') {
                $errors['nama_yayasan'] = 'Nama Yayasan wajib diisi.';
            }
            if (trim((string) get_registration_stats($pdo)['wa_group_url']) === '') {
                $errors['wa_group_joined'] = 'Link grup WhatsApp belum diatur oleh panitia. Silakan hubungi panitia.';
            } elseif (!$waGroupJoined) {
                $errors['wa_group_joined'] = 'Anda wajib bergabung ke grup WhatsApp peserta dan mencentang konfirmasi.';
            }
            if ($registrationType === 'pribadi' && !$kIzinPribadi) {
                $errors['konfirmasi_pribadi'] = 'Konfirmasi telah mendapat izin secara pribadi wajib dicentang.';
            }
            if (!$kBahasa || !$kSelesai || !$kDisiplin) {
                $errors['konfirmasi'] = 'Ketiga pernyataan konfirmasi wajib dicentang untuk mendaftar.';
            }

            if (!empty($errors)) {
                json_response([
                    'ok' => false,
                    'message' => 'Mohon lengkapi seluruh kolom yang wajib diisi.',
                    'errors' => $errors,
                ], 422);
            }

            $pdo->exec('BEGIN IMMEDIATE');
            try {
                $stats = get_registration_stats($pdo);
                if (!$stats['is_open']) {
                    $pdo->exec('ROLLBACK');
                    json_response([
                        'ok' => false,
                        'code' => 'CLOSED',
                        'message' => 'Pendaftaran Dauroh saat ini sedang ditutup oleh panitia.',
                        'stats' => $stats,
                    ], 409);
                }

                if ($stats['is_full']) {
                    $pdo->exec('ROLLBACK');
                    json_response([
                        'ok' => false,
                        'code' => 'QUOTA_FULL',
                        'message' => 'Mohon maaf, kuota peserta Dauroh telah terpenuhi.',
                        'stats' => $stats,
                    ], 409);
                }

                $dup = $pdo->prepare('SELECT reg_code, nama_lengkap FROM registrations WHERE no_wa_normalized = :wa LIMIT 1');
                $dup->execute([':wa' => $noWaNorm]);
                $existing = $dup->fetch();
                if ($existing) {
                    $pdo->exec('ROLLBACK');
                    json_response([
                        'ok' => false,
                        'code' => 'DUPLICATE_WA',
                        'message' => 'Nomor WhatsApp ini sudah terdaftar atas nama ' . $existing['nama_lengkap'] . ' (' . $existing['reg_code'] . '). Gunakan menu "Cek Bukti Pendaftaran" untuk membuka ulang QR Code Anda.',
                    ], 409);
                }

                $regCode = generate_reg_code($pdo);
                $now = date('Y-m-d H:i:s');

                $stmt = $pdo->prepare("
                    INSERT INTO registrations (
                        reg_code, nama_lengkap, alamat_lengkap, no_wa, no_wa_normalized,
                        registration_type, tempat_mengajar, nama_pesantren, nama_yayasan,
                        konfirmasi_bahasa, konfirmasi_selesai, konfirmasi_disiplin, konfirmasi_izin_pribadi,
                        checked_in, checked_in_at, created_at
                    ) VALUES (
                        :reg_code, :nama, :alamat, :no_wa, :no_wa_norm,
                        :registration_type, :tempat, :pesantren, :yayasan,
                        1, 1, 1, :konfirmasi_izin_pribadi, 0, NULL, :created_at
                    )
                ");
                $stmt->execute([
                    ':reg_code' => $regCode,
                    ':nama' => $nama,
                    ':alamat' => $alamat,
                    ':no_wa' => $noWaRaw,
                    ':no_wa_norm' => $noWaNorm,
                    ':registration_type' => $registrationType,
                    ':tempat' => $tempatMengajar,
                    ':pesantren' => '',
                    ':yayasan' => $namaYayasan,
                    ':konfirmasi_izin_pribadi' => $kIzinPribadi,
                    ':created_at' => $now,
                ]);

                $id = (int) $pdo->lastInsertId();
                $pdo->exec('COMMIT');

                $record = $pdo->prepare('SELECT * FROM registrations WHERE id = :id');
                $record->execute([':id' => $id]);
                $participant = $record->fetch();

                json_response([
                    'ok' => true,
                    'message' => 'Pendaftaran berhasil disimpan.',
                    'participant' => $participant,
                    'stats' => get_registration_stats($pdo),
                ], 201);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK');
                }
                throw $e;
            }
        }

        case 'lookup': {
            $query = clean_text($_GET['q'] ?? ($input['q'] ?? ''), 100);
            if ($query === '') {
                json_response(['ok' => false, 'message' => 'Masukkan Kode Registrasi atau Nomor WhatsApp Anda.'], 422);
            }

            $upper = strtoupper($query);
            $normWa = normalize_wa($query);

            $stmt = $pdo->prepare('SELECT * FROM registrations WHERE UPPER(reg_code) = :code OR (no_wa_normalized = :wa AND :wa != "") LIMIT 1');
            $stmt->execute([
                ':code' => $upper,
                ':wa' => $normWa,
            ]);
            $participant = $stmt->fetch();

            if (!$participant) {
                json_response(['ok' => false, 'message' => 'Data pendaftaran tidak ditemukan. Periksa kembali Kode Registrasi atau Nomor WhatsApp Anda.'], 404);
            }

            json_response([
                'ok' => true,
                'participant' => $participant,
                'stats' => get_registration_stats($pdo),
            ]);
        }

        case 'scan_unlock': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            $pin = trim((string) ($input['pin'] ?? ''));
            $settings = get_all_settings($pdo);
            $expected = trim((string) ($settings['scan_pin'] ?? '2026'));

            if ($pin !== '' && hash_equals($expected, $pin)) {
                $_SESSION['scan_unlocked'] = true;
                json_response(['ok' => true, 'message' => 'PIN benar. Scanner dibuka.']);
            }
            json_response(['ok' => false, 'message' => 'PIN scanner salah. Silakan coba lagi.'], 401);
        }

        case 'scan_lock': {
            unset($_SESSION['scan_unlocked']);
            json_response(['ok' => true, 'message' => 'Scanner dikunci kembali.']);
        }

        case 'public_checkin': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            if (!is_scan_authorized()) {
                json_response(['ok' => false, 'message' => 'Masukkan PIN scanner terlebih dahulu.'], 401);
            }

            $code = strtoupper(clean_text($input['reg_code'] ?? '', 60));
            if ($code === '') {
                json_response(['ok' => false, 'message' => 'Kode registrasi kosong.'], 422);
            }

            if (str_contains($code, '|')) {
                $parts = explode('|', $code);
                $code = trim((string) end($parts));
            }

            $stmt = $pdo->prepare('SELECT * FROM registrations WHERE UPPER(reg_code) = :code LIMIT 1');
            $stmt->execute([':code' => $code]);
            $participant = $stmt->fetch();

            if (!$participant) {
                json_response(['ok' => false, 'code' => 'NOT_FOUND', 'message' => 'Kode "' . $code . '" tidak terdaftar di sistem.'], 404);
            }

            if ((int) $participant['checked_in'] === 1) {
                json_response([
                    'ok' => true,
                    'status' => 'already_checked_in',
                    'message' => $participant['nama_lengkap'] . ' sudah tercatat hadir pada ' . $participant['checked_in_at'] . '.',
                    'participant' => $participant,
                    'stats' => get_registration_stats($pdo),
                ]);
            }

            $now = date('Y-m-d H:i:s');
            $upd = $pdo->prepare('UPDATE registrations SET checked_in = 1, checked_in_at = :at WHERE id = :id');
            $upd->execute([':at' => $now, ':id' => $participant['id']]);

            $participant['checked_in'] = 1;
            $participant['checked_in_at'] = $now;

            json_response([
                'ok' => true,
                'status' => 'checked_in',
                'message' => 'Registrasi kedatangan berhasil: ' . $participant['nama_lengkap'] . '.',
                'participant' => $participant,
                'stats' => get_registration_stats($pdo),
            ]);
        }

        case 'public_recent_checkins': {
            if (!is_scan_authorized()) {
                json_response(['ok' => false, 'message' => 'Masukkan PIN scanner terlebih dahulu.'], 401);
            }
            $rows = $pdo->query('SELECT reg_code, nama_lengkap, nama_pesantren, nama_yayasan, checked_in_at FROM registrations WHERE checked_in = 1 ORDER BY checked_in_at DESC LIMIT 10')->fetchAll();
            json_response([
                'ok' => true,
                'recent' => $rows,
                'stats' => get_registration_stats($pdo),
            ]);
        }

        case 'admin_login': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }

            $username = clean_text($input['username'] ?? '', 60);
            $password = (string) ($input['password'] ?? '');
            $settings = get_all_settings($pdo);

            if ($username === ($settings['admin_username'] ?? 'admin') && password_verify($password, $settings['admin_password_hash'] ?? '')) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $username;
                $token = get_csrf_token();
                json_response([
                    'ok' => true,
                    'message' => 'Berhasil masuk ke panel panitia.',
                    'csrf_token' => $token,
                ]);
            }

            json_response(['ok' => false, 'message' => 'Username atau kata sandi salah.'], 401);
        }

        case 'admin_logout': {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
            }
            session_destroy();
            json_response(['ok' => true, 'message' => 'Anda telah keluar dari panel panitia.']);
        }

        case 'admin_list': {
            if (!is_admin_logged_in()) {
                json_response(['ok' => false, 'message' => 'Akses ditolak. Silakan masuk terlebih dahulu.'], 401);
            }

            $search = clean_text($_GET['search'] ?? '', 120);
            $status = clean_text($_GET['status'] ?? 'all', 20);

            $sql = 'SELECT * FROM registrations WHERE 1=1';
            $params = [];

            if ($search !== '') {
                $sql .= ' AND (nama_lengkap LIKE :q OR reg_code LIKE :q OR no_wa LIKE :q OR tempat_mengajar LIKE :q OR nama_pesantren LIKE :q OR nama_yayasan LIKE :q OR alamat_lengkap LIKE :q)';
                $params[':q'] = '%' . $search . '%';
            }

            if ($status === 'checked_in') {
                $sql .= ' AND checked_in = 1';
            } elseif ($status === 'pending') {
                $sql .= ' AND checked_in = 0';
            }

            $sql .= ' ORDER BY id DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            json_response([
                'ok' => true,
                'registrations' => $rows,
                'stats' => get_registration_stats($pdo),
            ]);
        }

        case 'admin_update_settings': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            require_admin_csrf($input);

            $quota = isset($input['quota']) ? (int) $input['quota'] : -1;
            if ($quota < 1 || $quota > 100000) {
                json_response(['ok' => false, 'message' => 'Kuota harus berupa angka antara 1 sampai 100.000.'], 422);
            }

            $isOpen = !empty($input['is_open']) ? '1' : '0';
            $adminWa = clean_text($input['admin_wa'] ?? '', 30);
            $adminWa2 = clean_text($input['admin_wa_2'] ?? '', 30);
            $waGroupUrl = clean_text($input['wa_group_url'] ?? '', 250);
            $scanPin = clean_text($input['scan_pin'] ?? '', 20);
            $eventInfo = clean_text($input['event_info'] ?? '', 600);

            if ($scanPin === '' || strlen($scanPin) < 4) {
                json_response(['ok' => false, 'message' => 'PIN Scanner minimal 4 karakter/angka.'], 422);
            }

            set_setting($pdo, 'quota', (string) $quota);
            set_setting($pdo, 'is_open', $isOpen);
            set_setting($pdo, 'admin_wa', $adminWa);
            set_setting($pdo, 'admin_wa_2', $adminWa2);
            set_setting($pdo, 'wa_group_url', $waGroupUrl);
            set_setting($pdo, 'scan_pin', $scanPin);
            set_setting($pdo, 'event_info', $eventInfo);

            json_response([
                'ok' => true,
                'message' => 'Pengaturan kuota dan pendaftaran berhasil disimpan.',
                'stats' => get_registration_stats($pdo),
            ]);
        }

        case 'admin_change_password': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            require_admin_csrf($input);

            $currentPass = (string) ($input['current_password'] ?? '');
            $newUsername = clean_text($input['new_username'] ?? '', 60);
            $newPass = (string) ($input['new_password'] ?? '');

            $settings = get_all_settings($pdo);
            if (!password_verify($currentPass, $settings['admin_password_hash'] ?? '')) {
                json_response(['ok' => false, 'message' => 'Kata sandi saat ini tidak sesuai.'], 422);
            }
            if ($newUsername === '' || strlen($newUsername) < 3) {
                json_response(['ok' => false, 'message' => 'Username minimal 3 karakter.'], 422);
            }
            if ($newPass !== '' && strlen($newPass) < 6) {
                json_response(['ok' => false, 'message' => 'Kata sandi baru minimal 6 karakter.'], 422);
            }

            set_setting($pdo, 'admin_username', $newUsername);
            if ($newPass !== '') {
                set_setting($pdo, 'admin_password_hash', password_hash($newPass, PASSWORD_DEFAULT));
            }
            $_SESSION['admin_username'] = $newUsername;

            json_response([
                'ok' => true,
                'message' => 'Akun admin berhasil diperbarui.',
            ]);
        }

        case 'admin_checkin': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            require_admin_csrf($input);

            $code = strtoupper(clean_text($input['reg_code'] ?? '', 60));
            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $mode = clean_text($input['mode'] ?? 'checkin', 20); // checkin | undo

            if ($code === '' && $id <= 0) {
                json_response(['ok' => false, 'message' => 'Kode registrasi tidak ditemukan.'], 422);
            }

            // Support QR payload formatted like "DAUROH|DRH-8K9M-4P2X" or plain "DRH-8K9M-4P2X"
            if (str_contains($code, '|')) {
                $parts = explode('|', $code);
                $code = trim((string) end($parts));
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM registrations WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => $id]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM registrations WHERE UPPER(reg_code) = :code LIMIT 1');
                $stmt->execute([':code' => $code]);
            }
            $participant = $stmt->fetch();

            if (!$participant) {
                json_response(['ok' => false, 'code' => 'NOT_FOUND', 'message' => 'Kode registrasi "' . $code . '" tidak terdaftar di sistem.'], 404);
            }

            if ($mode === 'undo') {
                $upd = $pdo->prepare('UPDATE registrations SET checked_in = 0, checked_in_at = NULL WHERE id = :id');
                $upd->execute([':id' => $participant['id']]);
                $participant['checked_in'] = 0;
                $participant['checked_in_at'] = null;
                json_response([
                    'ok' => true,
                    'status' => 'undone',
                    'message' => 'Status kehadiran ' . $participant['nama_lengkap'] . ' dikembalikan menjadi belum hadir.',
                    'participant' => $participant,
                    'stats' => get_registration_stats($pdo),
                ]);
            }

            if ((int) $participant['checked_in'] === 1) {
                json_response([
                    'ok' => true,
                    'status' => 'already_checked_in',
                    'message' => $participant['nama_lengkap'] . ' sudah tercatat hadir pada ' . $participant['checked_in_at'] . '.',
                    'participant' => $participant,
                    'stats' => get_registration_stats($pdo),
                ]);
            }

            $now = date('Y-m-d H:i:s');
            $upd = $pdo->prepare('UPDATE registrations SET checked_in = 1, checked_in_at = :at WHERE id = :id');
            $upd->execute([':at' => $now, ':id' => $participant['id']]);

            $participant['checked_in'] = 1;
            $participant['checked_in_at'] = $now;

            json_response([
                'ok' => true,
                'status' => 'checked_in',
                'message' => 'Registrasi kedatangan berhasil: ' . $participant['nama_lengkap'] . '.',
                'participant' => $participant,
                'stats' => get_registration_stats($pdo),
            ]);
        }

        case 'admin_delete': {
            if ($method !== 'POST') {
                json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            require_admin_csrf($input);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            if ($id <= 0) {
                json_response(['ok' => false, 'message' => 'ID pendaftar tidak valid.'], 422);
            }

            $stmt = $pdo->prepare('DELETE FROM registrations WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                json_response(['ok' => false, 'message' => 'Data pendaftar tidak ditemukan.'], 404);
            }

            json_response([
                'ok' => true,
                'message' => 'Data pendaftar berhasil dihapus. Kuota telah diperbarui.',
                'stats' => get_registration_stats($pdo),
            ]);
        }

        default:
            json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
    }
} catch (Throwable $e) {
    json_response([
        'ok' => false,
        'message' => 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.',
    ], 500);
}
