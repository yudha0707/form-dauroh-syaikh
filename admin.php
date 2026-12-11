<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = get_db();
$loggedIn = is_admin_logged_in();
$csrfToken = get_csrf_token();
$stats = get_registration_stats($pdo);
$settings = get_all_settings($pdo);
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Panitia Dauroh Syaikh Dr. Amin Al Anshori</title>
  <link rel="icon" type="image/png" href="LOGO%20PUTRA.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Plus Jakarta Sans', 'system-ui', '-apple-system', 'sans-serif'],
            mono: ['IBM Plex Mono', 'ui-monospace', 'monospace'],
          },
        },
      },
    };
  </script>
  <style>
    :focus-visible { outline: 2px solid #065f46; outline-offset: 2px; }
  </style>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="assets/notify.js"></script>
</head>
<body class="bg-[#FAF9F6] text-zinc-900 font-sans antialiased min-h-screen flex flex-col">

  <!-- Top Navigation -->
  <header class="bg-white border-b border-stone-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
      <div class="flex items-center gap-2.5 min-w-0">
        <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" class="h-10 w-auto object-contain shrink-0">
        <div class="min-w-0 leading-tight">
          <a href="admin.php" class="font-semibold text-sm text-zinc-900 truncate block">
            Panel Panitia Dauroh
          </a>
          <div class="text-xs text-zinc-500 truncate">Pondok Pesantren Imam Syafii Brebes</div>
        </div>
      </div>
      <nav class="flex items-center gap-1 sm:gap-2" aria-label="Navigasi panel panitia">
        <a href="index.php" class="px-3 py-2 min-h-[44px] inline-flex items-center text-sm font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors">
          Formulir
        </a>
        <a href="scan.php" class="px-3 py-2 min-h-[44px] inline-flex items-center text-sm font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors">
          Scan QR
        </a>
        <?php if ($loggedIn): ?>
          <button type="button" id="btn-logout" class="px-3 py-2 min-h-[44px] text-sm font-medium rounded-lg text-zinc-600 hover:text-red-700 hover:bg-red-50 transition-colors cursor-pointer">
            Keluar
          </button>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8">
    <?php if (!$loggedIn): ?>
      <section class="max-w-sm mx-auto mt-8 sm:mt-16 bg-white border border-stone-200 rounded-xl p-6 sm:p-7">
        <h1 class="text-lg font-bold text-zinc-900">Masuk Panel Panitia</h1>
        <p class="mt-1 text-sm text-zinc-600">
          Kelola data pendaftar, kuota peserta, scan QR kedatangan, dan unduh Excel.
        </p>

        <div id="login-alert" class="hidden mt-4 px-3.5 py-2.5 rounded-lg text-sm border" role="alert"></div>

        <form id="login-form" class="mt-5 space-y-4">
          <div>
            <label for="username" class="block text-sm font-medium text-zinc-800 mb-1.5">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username" placeholder="Masukkan username"
              class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
          </div>
          <div>
            <label for="password" class="block text-sm font-medium text-zinc-800 mb-1.5">Kata Sandi</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"
              class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
          </div>
          <button type="submit" id="btn-login"
            class="w-full min-h-[44px] px-4 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer">
            Masuk
          </button>
        </form>
      </section>

      <script>
        (function () {
          const form = document.getElementById('login-form');
          const alertEl = document.getElementById('login-alert');
          const btn = document.getElementById('btn-login');

          form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            alertEl.classList.add('hidden');
            btn.disabled = true;
            btn.textContent = 'Memeriksa...';

            try {
              const res = await fetch('api.php?action=admin_login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  username: form.username.value.trim(),
                  password: form.password.value,
                }),
              });
              const data = await res.json();
              if (!res.ok || !data.ok) {
                const msg = data.message || 'Gagal masuk.';
                alertEl.className = 'mt-4 px-3.5 py-2.5 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
                alertEl.textContent = msg;
                alertEl.classList.remove('hidden');
                window.DaurohAlert.error('Gagal Masuk', msg);
                return;
              }
              await window.DaurohAlert.toast('success', 'Berhasil masuk ke panel panitia');
              window.location.reload();
            } catch (err) {
              const msg = 'Koneksi ke server gagal. Coba lagi.';
              alertEl.className = 'mt-4 px-3.5 py-2.5 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              alertEl.textContent = msg;
              alertEl.classList.remove('hidden');
              window.DaurohAlert.error('Gangguan Koneksi', msg);
            } finally {
              btn.disabled = false;
              btn.textContent = 'Masuk';
            }
          });
        })();
      </script>
    <?php else: ?>

      <!-- Workspace Header + Inline Metrics (No 4-card AI dashboard shell) -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-stone-200">
        <div>
          <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-zinc-900">
            Data Pendaftar Dauroh Syaikh
          </h1>
          <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-zinc-600">
            <span>
              Terdaftar: <strong class="text-zinc-900" id="stat-total"><?= $stats['total'] ?></strong> / <span id="stat-quota-inline"><?= $stats['quota'] ?></span>
            </span>
            <span class="text-stone-300" aria-hidden="true">|</span>
            <span>
              Sisa kuota: <strong class="text-zinc-900" id="stat-remaining"><?= $stats['remaining'] ?></strong>
            </span>
            <span class="text-stone-300" aria-hidden="true">|</span>
            <span>
              Hadir QR: <strong class="text-emerald-800" id="stat-checked"><?= $stats['checked_in'] ?></strong>
            </span>
            <span class="text-stone-300" aria-hidden="true">|</span>
            <span id="stat-open-label">
              <?php if (!$stats['is_open']): ?>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-800 border border-red-200">Ditutup Manual</span>
              <?php elseif ($stats['is_full']): ?>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-800 border border-red-200">Kuota Penuh</span>
              <?php else: ?>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Dibuka</span>
              <?php endif; ?>
            </span>
          </div>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
          <a href="export.php?status=all" id="btn-export-excel"
            class="px-4 py-2.5 min-h-[44px] inline-flex items-center rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors">
            Unduh Excel (.xlsx)
          </a>
        </div>
      </div>

      <!-- Tabs -->
      <div class="mt-5 flex items-center gap-1 border-b border-stone-200 overflow-x-auto" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-admin-tab="list"
          class="px-4 py-2.5 min-h-[44px] text-sm font-semibold border-b-2 border-emerald-800 text-emerald-900 whitespace-nowrap cursor-pointer">
          Daftar Pendaftar
        </button>
        <button type="button" role="tab" aria-selected="false" data-admin-tab="scanner"
          class="px-4 py-2.5 min-h-[44px] text-sm font-medium border-b-2 border-transparent text-zinc-600 hover:text-zinc-900 whitespace-nowrap cursor-pointer">
          Scan QR Kedatangan
        </button>
        <button type="button" role="tab" aria-selected="false" data-admin-tab="settings"
          class="px-4 py-2.5 min-h-[44px] text-sm font-medium border-b-2 border-transparent text-zinc-600 hover:text-zinc-900 whitespace-nowrap cursor-pointer">
          Kuota &amp; Pengaturan
        </button>
      </div>

      <!-- TAB 1: DAFTAR PENDAFTAR -->
      <section id="admin-tab-list" class="mt-5" role="tabpanel">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 mb-4">
          <input type="search" id="search-input" placeholder="Cari nama, kode, WA, pesantren, yayasan..." aria-label="Cari pendaftar"
            class="flex-1 sm:max-w-sm min-h-[44px] px-3.5 py-2 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
          <select id="filter-status" aria-label="Filter status kehadiran"
            class="min-h-[44px] px-3.5 py-2 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:outline-none">
            <option value="all">Semua Status</option>
            <option value="checked_in">Sudah Hadir</option>
            <option value="pending">Belum Hadir</option>
          </select>
          <button type="button" id="btn-refresh"
            class="min-h-[44px] px-4 py-2 text-sm font-medium bg-white border border-stone-300 rounded-lg text-zinc-700 hover:bg-stone-50 transition-colors cursor-pointer">
            Muat Ulang
          </button>
        </div>

        <div id="list-alert" class="hidden mb-4 px-4 py-3 rounded-lg text-sm border" role="alert"></div>

        <div id="list-state" class="bg-white border border-stone-200 rounded-xl px-6 py-12 text-center">
          <p class="text-sm font-semibold text-zinc-900">Memuat daftar pendaftar...</p>
          <p class="mt-1 text-sm text-zinc-500">Sedang mengambil data terbaru dari basis data.</p>
        </div>

        <div id="table-container" class="hidden bg-white border border-stone-200 rounded-xl overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
              <thead>
                <tr class="bg-stone-50 border-b border-stone-200 text-xs font-semibold text-zinc-600 uppercase tracking-wider">
                  <th class="py-3 px-4 w-12">No</th>
                  <th class="py-3 px-4 whitespace-nowrap">Kode &amp; Waktu</th>
                  <th class="py-3 px-4">Nama &amp; WA</th>
                  <th class="py-3 px-4">Jenis / Informasi Lembaga</th>
                  <th class="py-3 px-4">Alamat</th>
                  <th class="py-3 px-4 whitespace-nowrap">Kehadiran</th>
                  <th class="py-3 px-4 whitespace-nowrap">Aksi</th>
                </tr>
              </thead>
              <tbody id="registrations-tbody" class="divide-y divide-stone-200"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 2: SCAN QR KEDATANGAN -->
      <section id="admin-tab-scanner" class="hidden mt-5 bg-white border border-stone-200 rounded-xl p-5 sm:p-7" role="tabpanel">
        <div class="pb-3 mb-5 border-b border-stone-200">
          <h2 class="text-base font-semibold text-zinc-900">Scan QR Registrasi Kedatangan</h2>
          <p class="text-xs text-zinc-500 mt-0.5">Mendukung kamera di semua browser (HP &amp; laptop) serta scanner barcode USB atau input kode manual.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
          <div>
            <div class="aspect-[4/3] bg-zinc-950 rounded-lg overflow-hidden border border-stone-300 flex items-center justify-center">
              <video id="qr-video" class="hidden w-full h-full object-cover" playsinline muted></video>
              <div id="camera-placeholder" class="px-6 text-center text-sm text-zinc-300">
                Kamera belum aktif. Klik "Aktifkan Kamera" untuk memindai QR Code peserta.
              </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2.5">
              <button type="button" id="btn-start-camera"
                class="min-h-[44px] px-4 py-2 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors cursor-pointer">
                Aktifkan Kamera Belakang
              </button>
              <button type="button" id="btn-switch-camera"
                class="hidden min-h-[44px] px-4 py-2 rounded-lg bg-white border border-stone-300 hover:bg-stone-50 text-zinc-800 text-sm font-semibold transition-colors cursor-pointer">
                Ganti Kamera
              </button>
              <button type="button" id="btn-stop-camera"
                class="hidden min-h-[44px] px-4 py-2 rounded-lg bg-white border border-red-200 hover:bg-red-50 text-red-700 text-sm font-semibold transition-colors cursor-pointer">
                Matikan Kamera
              </button>
            </div>
          </div>

          <div>
            <form id="manual-checkin-form" class="space-y-3">
              <div>
                <label for="manual_reg_code" class="block text-sm font-medium text-zinc-800 mb-1.5">
                  Input Kode Registrasi / Scanner USB
                </label>
                <input type="text" id="manual_reg_code" placeholder="DRH-8K9M-4P2X" autocomplete="off"
                  class="w-full min-h-[44px] px-3.5 py-2.5 text-sm font-mono bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
                <p class="mt-1 text-xs text-zinc-500">Arahkan kursor di kolom ini untuk scanner USB, lalu tekan Enter.</p>
              </div>
              <button type="submit" id="btn-manual-checkin"
                class="w-full min-h-[44px] px-4 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors cursor-pointer">
                Verifikasi &amp; Tandai Hadir
              </button>
            </form>

            <div id="scan-result" class="hidden mt-4 px-4 py-3 rounded-lg text-sm border" role="status" aria-live="polite"></div>

            <div id="scan-participant-card" class="hidden mt-4 p-4 rounded-lg bg-stone-50 border border-stone-200 text-sm">
              <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
                <span id="sc-code" class="font-mono font-semibold text-zinc-900"></span>
                <span id="sc-status-chip"></span>
              </div>
              <div id="sc-nama" class="font-semibold text-base text-zinc-900"></div>
              <div id="sc-pesantren" class="text-xs text-zinc-600 mt-1"></div>
              <div id="sc-yayasan" class="text-xs text-zinc-600 mt-0.5"></div>
              <div id="sc-wa" class="text-xs text-zinc-600 mt-0.5"></div>
            </div>
          </div>
        </div>
      </section>

      <!-- TAB 3: KUOTA & PENGATURAN -->
      <section id="admin-tab-settings" class="hidden mt-5 max-w-2xl space-y-6" role="tabpanel">
        <div class="bg-white border border-stone-200 rounded-xl p-5 sm:p-7">
          <div class="pb-3 mb-5 border-b border-stone-200">
            <h2 class="text-base font-semibold text-zinc-900">Pengaturan Kuota &amp; Pendaftaran</h2>
          </div>

          <div id="settings-alert" class="hidden mb-4 px-4 py-3 rounded-lg text-sm border" role="alert"></div>

          <form id="settings-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="set_quota" class="block text-sm font-medium text-zinc-800 mb-1.5">Kuota Maksimal Pendaftar</label>
              <input type="number" id="set_quota" name="quota" min="1" max="100000" required value="<?= (int) $stats['quota'] ?>"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
              <p class="mt-1 text-xs text-zinc-500">Tutup otomatis jika pendaftar mencapai angka ini.</p>
            </div>

            <div>
              <label for="set_is_open" class="block text-sm font-medium text-zinc-800 mb-1.5">Status Pendaftaran</label>
              <select id="set_is_open" name="is_open"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:outline-none">
                <option value="1" <?= $stats['is_open'] ? 'selected' : '' ?>>Dibuka (Menerima Pendaftar)</option>
                <option value="0" <?= !$stats['is_open'] ? 'selected' : '' ?>>Ditutup Sementara</option>
              </select>
            </div>

            <div class="sm:col-span-2">
              <label for="set_scan_pin" class="block text-sm font-medium text-zinc-800 mb-1.5">PIN Akses Halaman Scan Kedatangan</label>
              <input type="text" id="set_scan_pin" name="scan_pin" required minlength="4" maxlength="20" value="<?= htmlspecialchars($stats['scan_pin'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: 2026"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm font-mono bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
              <p class="mt-1 text-xs text-zinc-500">Digunakan petugas meja registrasi untuk membuka halaman scan.php tanpa perlu akun admin.</p>
            </div>

            <div class="sm:col-span-2">
              <label for="set_wa_group_url" class="block text-sm font-medium text-zinc-800 mb-1.5">Link Grup WhatsApp Peserta (Wajib Gabung)</label>
              <input type="text" id="set_wa_group_url" name="wa_group_url" maxlength="250" value="<?= htmlspecialchars($stats['wa_group_url'], ENT_QUOTES, 'UTF-8') ?>" placeholder="https://chat.whatsapp.com/..."
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
              <p class="mt-1 text-xs text-zinc-500">Muncul otomatis setelah peserta berhasil mendaftar agar segera bergabung ke grup.</p>
            </div>

            <div>
              <label for="set_admin_wa" class="block text-sm font-medium text-zinc-800 mb-1.5">Contact Person 1 (WhatsApp)</label>
              <input type="tel" id="set_admin_wa" name="admin_wa" maxlength="25" value="<?= htmlspecialchars($stats['admin_wa'], ENT_QUOTES, 'UTF-8') ?>" placeholder="08xxxxxxxxxx"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
              <p class="mt-1 text-xs text-zinc-500">Nomor WA panitia 1.</p>
            </div>

            <div>
              <label for="set_admin_wa_2" class="block text-sm font-medium text-zinc-800 mb-1.5">Contact Person 2 (WhatsApp)</label>
              <input type="tel" id="set_admin_wa_2" name="admin_wa_2" maxlength="25" value="<?= htmlspecialchars($stats['admin_wa_2'], ENT_QUOTES, 'UTF-8') ?>" placeholder="08xxxxxxxxxx"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
              <p class="mt-1 text-xs text-zinc-500">Nomor WA panitia 2 (Opsional).</p>
            </div>

            <div class="sm:col-span-2">
              <label for="set_event_info" class="block text-sm font-medium text-zinc-800 mb-1.5">Informasi Tambahan Kegiatan (Opsional)</label>
              <textarea id="set_event_info" name="event_info" rows="3" maxlength="600" placeholder="Tanggal, lokasi majelis, atau kitab yang dikaji"
                class="w-full px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none"><?= htmlspecialchars($stats['event_info'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="sm:col-span-2 flex justify-end pt-1">
              <button type="submit" id="btn-save-settings"
                class="min-h-[44px] px-5 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer">
                Simpan Pengaturan
              </button>
            </div>
          </form>
        </div>

        <div class="bg-white border border-stone-200 rounded-xl p-5 sm:p-7">
          <div class="pb-3 mb-5 border-b border-stone-200">
            <h2 class="text-base font-semibold text-zinc-900">Akun Panel Panitia</h2>
          </div>

          <div id="account-alert" class="hidden mb-4 px-4 py-3 rounded-lg text-sm border" role="alert"></div>

          <form id="account-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="new_username" class="block text-sm font-medium text-zinc-800 mb-1.5">Username Admin</label>
              <input type="text" id="new_username" name="new_username" required minlength="3" maxlength="60" value="<?= htmlspecialchars($settings['admin_username'] ?? 'admin', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
            </div>

            <div>
              <label for="current_password" class="block text-sm font-medium text-zinc-800 mb-1.5">Kata Sandi Saat Ini</label>
              <input type="password" id="current_password" name="current_password" required placeholder="Wajib diisi"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
              <label for="new_password" class="block text-sm font-medium text-zinc-800 mb-1.5">Kata Sandi Baru (Opsional)</label>
              <input type="password" id="new_password" name="new_password" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
            </div>

            <div class="sm:col-span-2 flex justify-end pt-1">
              <button type="submit" id="btn-save-account"
                class="min-h-[44px] px-5 py-2.5 rounded-lg bg-white border border-stone-300 hover:bg-stone-50 disabled:opacity-60 text-zinc-800 text-sm font-semibold transition-colors cursor-pointer">
                Perbarui Akun
              </button>
            </div>
          </form>
        </div>
      </section>

      <!-- MODAL QR PESERTA -->
      <div id="qr-modal" class="hidden fixed inset-0 z-50 bg-zinc-900/50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="qr-modal-title">
        <div class="bg-white border border-stone-200 rounded-xl w-full max-w-sm overflow-hidden">
          <div class="px-5 py-3.5 border-b border-stone-200 flex items-center justify-between">
            <h3 id="qr-modal-title" class="text-base font-semibold text-zinc-900">QR Code Peserta</h3>
            <button type="button" id="btn-close-qr-modal" class="min-h-[40px] px-3 text-sm font-medium text-zinc-600 hover:text-zinc-900 rounded-lg hover:bg-stone-100 cursor-pointer">
              Tutup
            </button>
          </div>
          <div class="p-6 text-center">
            <div id="mq-nama" class="font-semibold text-zinc-900"></div>
            <div id="mq-pesantren" class="text-xs text-zinc-500 mt-0.5 mb-4"></div>
            <div class="inline-block p-2.5 bg-white border border-stone-200 rounded-lg">
              <canvas id="mq-canvas" width="210" height="210"></canvas>
            </div>
            <div id="mq-code" class="mt-3 font-mono text-sm font-semibold text-zinc-900"></div>
          </div>
        </div>
      </div>

      <script src="assets/qrcode.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
      <script>
        (function () {
          'use strict';

          const CSRF = <?= json_encode($csrfToken) ?>;
          let rowsCache = [];
          let cameraStream = null;
          let scanLoopTimer = null;
          let lastScannedCode = '';
          let lastScannedAt = 0;

          const activeTabClass = 'px-4 py-2.5 min-h-[44px] text-sm font-semibold border-b-2 border-emerald-800 text-emerald-900 whitespace-nowrap cursor-pointer';
          const idleTabClass = 'px-4 py-2.5 min-h-[44px] text-sm font-medium border-b-2 border-transparent text-zinc-600 hover:text-zinc-900 whitespace-nowrap cursor-pointer';

          const tabBtns = document.querySelectorAll('[data-admin-tab]');
          const tabPanels = {
            list: document.getElementById('admin-tab-list'),
            scanner: document.getElementById('admin-tab-scanner'),
            settings: document.getElementById('admin-tab-settings'),
          };

          function switchAdminTab(name) {
            tabBtns.forEach((btn) => {
              const active = btn.dataset.adminTab === name;
              btn.className = active ? activeTabClass : idleTabClass;
              btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            Object.keys(tabPanels).forEach((k) => {
              tabPanels[k].classList.toggle('hidden', k !== name);
            });
            if (name !== 'scanner') {
              stopCamera();
            } else {
              document.getElementById('manual_reg_code').focus();
            }
          }

          tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => switchAdminTab(btn.dataset.adminTab));
          });

          document.getElementById('btn-logout').addEventListener('click', async () => {
            const ok = await window.DaurohAlert.confirmAction({
              title: 'Keluar dari Panel Panitia?',
              text: 'Anda perlu masuk kembali untuk mengelola data pendaftar.',
              confirmText: 'Ya, Keluar',
            });
            if (!ok) return;
            await fetch('api.php?action=admin_logout', { method: 'POST' });
            window.location.reload();
          });

          function updateStatsUI(stats) {
            if (!stats) return;
            document.getElementById('stat-total').textContent = stats.total;
            document.getElementById('stat-quota-inline').textContent = stats.quota;
            document.getElementById('stat-remaining').textContent = stats.remaining;
            document.getElementById('stat-checked').textContent = stats.checked_in;

            const openLabel = document.getElementById('stat-open-label');
            if (!stats.is_open) {
              openLabel.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-800 border border-red-200">Ditutup Manual</span>';
            } else if (stats.is_full) {
              openLabel.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-800 border border-red-200">Kuota Penuh</span>';
            } else {
              openLabel.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Dibuka</span>';
            }
          }

          function escHtml(str) {
            return String(str ?? '')
              .replace(/&/g, '&amp;')
              .replace(/</g, '&lt;')
              .replace(/>/g, '&gt;')
              .replace(/"/g, '&quot;');
          }

          const searchInput = document.getElementById('search-input');
          const filterStatus = document.getElementById('filter-status');
          const exportLink = document.getElementById('btn-export-excel');
          const listState = document.getElementById('list-state');
          const tableContainer = document.getElementById('table-container');
          const tbody = document.getElementById('registrations-tbody');
          const listAlert = document.getElementById('list-alert');

          function showListAlert(type, msg) {
            listAlert.className = type === 'error'
              ? 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200'
              : 'mb-4 px-4 py-3 rounded-lg text-sm border bg-emerald-50 text-emerald-900 border-emerald-200';
            listAlert.textContent = msg;
            listAlert.classList.remove('hidden');
          }

          async function loadRegistrations() {
            const q = searchInput.value.trim();
            const status = filterStatus.value;
            exportLink.href = 'export.php?status=' + encodeURIComponent(status);

            listState.classList.remove('hidden');
            listState.innerHTML = '<p class="text-sm font-semibold text-zinc-900">Memuat daftar pendaftar...</p><p class="mt-1 text-sm text-zinc-500">Sedang mengambil data terbaru dari basis data.</p>';
            tableContainer.classList.add('hidden');

            try {
              const url = 'api.php?action=admin_list&search=' + encodeURIComponent(q) + '&status=' + encodeURIComponent(status);
              const res = await fetch(url);
              const data = await res.json();
              if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memuat data.');
              }

              rowsCache = data.registrations || [];
              updateStatsUI(data.stats);

              if (rowsCache.length === 0) {
                const isFiltered = q !== '' || status !== 'all';
                listState.innerHTML = isFiltered
                  ? '<p class="text-sm font-semibold text-zinc-900">Tidak ada data yang cocok</p><p class="mt-1 text-sm text-zinc-500">Ubah kata kunci pencarian atau pilih filter "Semua Status".</p>'
                  : '<p class="text-sm font-semibold text-zinc-900">Belum ada peserta yang mendaftar</p><p class="mt-1 text-sm text-zinc-500">Data pendaftar akan tampil di sini setelah formulir diisi.</p>';
                return;
              }

              tbody.innerHTML = rowsCache.map((r, idx) => {
                const isChecked = Number(r.checked_in) === 1;
                const statusBadge = isChecked
                  ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Hadir</span><div class="text-xs text-zinc-500 mt-1">' + escHtml(r.checked_in_at || '') + '</div>'
                  : '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">Belum Hadir</span>';

                const toggleBtn = isChecked
                  ? '<button type="button" class="px-2.5 py-1.5 min-h-[36px] text-xs font-medium rounded-md border border-stone-300 text-zinc-700 hover:bg-stone-50 cursor-pointer" data-act="undo" data-id="' + r.id + '">Batal</button>'
                  : '<button type="button" class="px-2.5 py-1.5 min-h-[36px] text-xs font-semibold rounded-md bg-emerald-800 text-white hover:bg-emerald-900 cursor-pointer" data-act="checkin" data-id="' + r.id + '">Hadir</button>';

                return '<tr class="hover:bg-stone-50/70 align-top">'
                  + '<td class="py-3.5 px-4 text-zinc-500">' + (idx + 1) + '</td>'
                  + '<td class="py-3.5 px-4 whitespace-nowrap"><div class="font-mono text-xs font-semibold text-zinc-900">' + escHtml(r.reg_code) + '</div><div class="text-xs text-zinc-500 mt-0.5">' + escHtml(r.created_at) + '</div></td>'
                  + '<td class="py-3.5 px-4"><div class="font-semibold text-zinc-900">' + escHtml(r.nama_lengkap) + '</div><div class="text-xs text-zinc-500 mt-0.5">' + escHtml(r.no_wa) + '</div></td>'
                  + '<td class="py-3.5 px-4"><div class="inline-flex px-2 py-0.5 rounded text-xs font-semibold ' + (r.registration_type === 'pribadi' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200') + '">' + (r.registration_type === 'pribadi' ? 'Pribadi' : 'Utusan Lembaga') + '</div>' + (r.registration_type === 'pribadi' ? '<div class="text-xs text-zinc-500 mt-1">Izin pribadi: ' + (Number(r.konfirmasi_izin_pribadi) === 1 ? 'Disetujui' : 'Belum') + '</div>' : '<div class="font-medium text-zinc-900 mt-1">' + escHtml(r.nama_pesantren) + '</div><div class="text-xs text-zinc-500 mt-0.5">Mengajar: ' + escHtml(r.tempat_mengajar) + '</div><div class="text-xs text-zinc-500">Yayasan: ' + escHtml(r.nama_yayasan) + '</div>') + '</td>'
                  + '<td class="py-3.5 px-4 text-xs text-zinc-700 max-w-[220px]">' + escHtml(r.alamat_lengkap) + '</td>'
                  + '<td class="py-3.5 px-4 whitespace-nowrap">' + statusBadge + '</td>'
                  + '<td class="py-3.5 px-4 whitespace-nowrap"><div class="flex items-center gap-1.5">'
                    + toggleBtn
                    + '<button type="button" class="px-2.5 py-1.5 min-h-[36px] text-xs font-medium rounded-md border border-stone-300 text-zinc-700 hover:bg-stone-50 cursor-pointer" data-act="qr" data-id="' + r.id + '">QR</button>'
                    + '<button type="button" class="px-2.5 py-1.5 min-h-[36px] text-xs font-medium rounded-md border border-red-200 text-red-700 hover:bg-red-50 cursor-pointer" data-act="delete" data-id="' + r.id + '">Hapus</button>'
                  + '</div></td>'
                  + '</tr>';
              }).join('');

              listState.classList.add('hidden');
              tableContainer.classList.remove('hidden');
            } catch (err) {
              listState.innerHTML = '<p class="text-sm font-semibold text-red-800">Gagal memuat daftar pendaftar</p><p class="mt-1 text-sm text-zinc-600">' + escHtml(err.message) + '</p>'
                + '<button type="button" id="btn-retry-list" class="mt-3 px-4 py-2 min-h-[40px] rounded-lg bg-emerald-800 text-white text-sm font-semibold cursor-pointer">Coba Lagi</button>';
              const retryBtn = document.getElementById('btn-retry-list');
              if (retryBtn) retryBtn.addEventListener('click', loadRegistrations);
            }
          }

          let searchTimer = null;
          searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(loadRegistrations, 250);
          });
          filterStatus.addEventListener('change', loadRegistrations);
          document.getElementById('btn-refresh').addEventListener('click', loadRegistrations);

          tbody.addEventListener('click', async (ev) => {
            const btn = ev.target.closest('button[data-act]');
            if (!btn) return;
            const act = btn.dataset.act;
            const id = Number(btn.dataset.id);
            const row = rowsCache.find((r) => Number(r.id) === id);
            if (!row) return;

            if (act === 'qr') {
              openQrModal(row);
              return;
            }

            if (act === 'checkin' || act === 'undo') {
              if (act === 'undo') {
                const okUndo = await window.DaurohAlert.confirmAction({
                  title: 'Batalkan Status Hadir?',
                  text: 'Status kehadiran "' + row.nama_lengkap + '" akan dikembalikan menjadi Belum Hadir.',
                  confirmText: 'Ya, Batalkan',
                });
                if (!okUndo) return;
              }
              btn.disabled = true;
              try {
                const res = await fetch('api.php?action=admin_checkin', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                  body: JSON.stringify({ id, mode: act === 'undo' ? 'undo' : 'checkin' }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                  const msg = data.message || 'Gagal memperbarui kehadiran.';
                  showListAlert('error', msg);
                  window.DaurohAlert.error('Gagal Memperbarui', msg);
                } else {
                  showListAlert('success', data.message);
                  window.DaurohAlert.toast('success', data.message);
                  await loadRegistrations();
                }
              } finally {
                btn.disabled = false;
              }
              return;
            }

            if (act === 'delete') {
              const ok = await window.DaurohAlert.confirmDelete({
                title: 'Hapus Data Pendaftar?',
                text: 'Data "' + row.nama_lengkap + '" (' + row.reg_code + ') akan dihapus permanen dan kursi otomatis kembali ke kuota.',
                confirmText: 'Ya, Hapus Data',
              });
              if (!ok) return;
              btn.disabled = true;
              try {
                const res = await fetch('api.php?action=admin_delete', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                  body: JSON.stringify({ id }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                  const msg = data.message || 'Gagal menghapus data.';
                  showListAlert('error', msg);
                  window.DaurohAlert.error('Gagal Menghapus', msg);
                } else {
                  showListAlert('success', data.message);
                  window.DaurohAlert.success('Data Dihapus', data.message);
                  await loadRegistrations();
                }
              } finally {
                btn.disabled = false;
              }
            }
          });

          // QR Modal
          const qrModal = document.getElementById('qr-modal');
          const closeQrBtn = document.getElementById('btn-close-qr-modal');

          function openQrModal(row) {
            document.getElementById('mq-nama').textContent = row.nama_lengkap;
            document.getElementById('mq-pesantren').textContent = row.registration_type === 'pribadi'
              ? 'Pendaftaran Pribadi'
              : row.nama_pesantren + ' (' + row.nama_yayasan + ')';
            document.getElementById('mq-code').textContent = row.reg_code;
            window.DaurohQR.drawToCanvas(document.getElementById('mq-canvas'), 'DAUROH|' + row.reg_code, {
              size: 210,
              margin: 4,
              dark: '#18181B',
              light: '#FFFFFF',
            });
            qrModal.classList.remove('hidden');
            closeQrBtn.focus();
          }

          function closeQrModal() {
            qrModal.classList.add('hidden');
          }

          closeQrBtn.addEventListener('click', closeQrModal);
          qrModal.addEventListener('click', (ev) => {
            if (ev.target === qrModal) closeQrModal();
          });
          document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape' && !qrModal.classList.contains('hidden')) closeQrModal();
          });

          // QR Scanner
          const scanResultEl = document.getElementById('scan-result');
          const scanCardEl = document.getElementById('scan-participant-card');
          const manualCodeInput = document.getElementById('manual_reg_code');
          const videoEl = document.getElementById('qr-video');
          const placeholderEl = document.getElementById('camera-placeholder');
          const startCamBtn = document.getElementById('btn-start-camera');
          const switchCamBtn = document.getElementById('btn-switch-camera');
          const stopCamBtn = document.getElementById('btn-stop-camera');
          let currentFacing = 'environment';

          async function processCheckinCode(rawCode) {
            const code = String(rawCode || '').trim();
            if (!code) return;

            scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-stone-50 text-zinc-700 border-stone-200';
            scanResultEl.textContent = 'Memverifikasi kode ' + code + '...';
            scanResultEl.classList.remove('hidden');

            try {
              const res = await fetch('api.php?action=admin_checkin', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                body: JSON.stringify({ reg_code: code, mode: 'checkin' }),
              });
              const data = await res.json();

              if (!res.ok || !data.ok) {
                const msg = data.message || 'Kode tidak ditemukan.';
                scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
                scanResultEl.textContent = msg;
                scanCardEl.classList.add('hidden');
                window.DaurohAlert.error('QR Tidak Terdaftar', msg);
                return;
              }

              scanResultEl.className = data.status === 'already_checked_in'
                ? 'mt-4 px-4 py-3 rounded-lg text-sm border bg-amber-50 text-amber-800 border-amber-200'
                : 'mt-4 px-4 py-3 rounded-lg text-sm border bg-emerald-50 text-emerald-900 border-emerald-200';
              scanResultEl.textContent = data.message;

              if (data.status === 'already_checked_in') {
                window.DaurohAlert.warning('Peserta Sudah Hadir', data.message);
              } else {
                window.DaurohAlert.toast('success', data.message);
              }

              const p = data.participant;
              document.getElementById('sc-code').textContent = p.reg_code;
              document.getElementById('sc-nama').textContent = p.nama_lengkap;
              document.getElementById('sc-pesantren').textContent = 'Pesantren: ' + p.nama_pesantren + ' (' + p.tempat_mengajar + ')';
              document.getElementById('sc-yayasan').textContent = 'Yayasan: ' + p.nama_yayasan;
              document.getElementById('sc-wa').textContent = 'WA: ' + p.no_wa;
              document.getElementById('sc-status-chip').innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Hadir (' + escHtml(p.checked_in_at || '') + ')</span>';
              scanCardEl.classList.remove('hidden');

              if (data.stats) updateStatsUI(data.stats);
              loadRegistrations();
            } catch (err) {
              scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              scanResultEl.textContent = 'Gagal terhubung ke server saat memverifikasi QR Code.';
            }
          }

          document.getElementById('manual-checkin-form').addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const val = manualCodeInput.value.trim();
            if (!val) return;
            await processCheckinCode(val);
            manualCodeInput.value = '';
            manualCodeInput.focus();
          });

          async function startCamera(facingMode) {
            stopCamera();
            currentFacing = facingMode || 'environment';

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
              scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              scanResultEl.textContent = 'Akses kamera memerlukan koneksi HTTPS atau localhost.';
              scanResultEl.classList.remove('hidden');
              return;
            }

            const hasNativeDetector = 'BarcodeDetector' in window;
            const hasJsQR = typeof window.jsQR === 'function';
            if (!hasNativeDetector && !hasJsQR) {
              scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-amber-50 text-amber-800 border-amber-200';
              scanResultEl.textContent = 'Library pembaca QR belum termuat (periksa koneksi internet) atau gunakan input kode manual / scanner USB.';
              scanResultEl.classList.remove('hidden');
              return;
            }

            try {
              const detector = hasNativeDetector ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null;
              const scanCanvas = document.createElement('canvas');
              const scanCtx = scanCanvas.getContext('2d', { willReadFrequently: true });

              const attempts = [
                { video: { facingMode: { exact: currentFacing }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
                { video: { facingMode: { ideal: currentFacing }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
                { video: true, audio: false },
              ];
              let stream = null;
              for (const c of attempts) {
                try { stream = await navigator.mediaDevices.getUserMedia(c); break; } catch (_) {}
              }
              if (!stream) throw new Error('Kamera tidak tersedia');
              cameraStream = stream;

              videoEl.srcObject = cameraStream;
              await videoEl.play();
              videoEl.classList.remove('hidden');
              placeholderEl.classList.add('hidden');
              startCamBtn.classList.add('hidden');
              switchCamBtn.classList.remove('hidden');
              stopCamBtn.classList.remove('hidden');
              scanResultEl.classList.add('hidden');

              scanLoopTimer = window.setInterval(async () => {
                if (videoEl.readyState < 2 || videoEl.videoWidth === 0) return;
                let detectedValue = '';

                try {
                  if (detector) {
                    const codes = await detector.detect(videoEl);
                    if (codes && codes.length > 0 && codes[0].rawValue) {
                      detectedValue = codes[0].rawValue;
                    }
                  } else if (hasJsQR) {
                    scanCanvas.width = videoEl.videoWidth;
                    scanCanvas.height = videoEl.videoHeight;
                    scanCtx.drawImage(videoEl, 0, 0, scanCanvas.width, scanCanvas.height);
                    const imgData = scanCtx.getImageData(0, 0, scanCanvas.width, scanCanvas.height);
                    const code = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                    if (code && code.data) {
                      detectedValue = code.data;
                    }
                  }
                } catch (_) {}

                if (detectedValue) {
                  const now = Date.now();
                  if (detectedValue !== lastScannedCode || now - lastScannedAt > 3500) {
                    lastScannedCode = detectedValue;
                    lastScannedAt = now;
                    await processCheckinCode(detectedValue);
                  }
                }
              }, 250);
            } catch (err) {
              scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              scanResultEl.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera diberikan dan tidak sedang dipakai aplikasi lain.';
              scanResultEl.classList.remove('hidden');
            }
          }

          function stopCamera() {
            if (scanLoopTimer) {
              clearInterval(scanLoopTimer);
              scanLoopTimer = null;
            }
            if (cameraStream) {
              cameraStream.getTracks().forEach((t) => t.stop());
              cameraStream = null;
            }
            videoEl.srcObject = null;
            videoEl.classList.add('hidden');
            placeholderEl.classList.remove('hidden');
            startCamBtn.classList.remove('hidden');
            switchCamBtn.classList.add('hidden');
            stopCamBtn.classList.add('hidden');
          }

          startCamBtn.addEventListener('click', () => startCamera('environment'));
          switchCamBtn.addEventListener('click', () => startCamera(currentFacing === 'environment' ? 'user' : 'environment'));
          stopCamBtn.addEventListener('click', stopCamera);

          // Settings Form
          const settingsForm = document.getElementById('settings-form');
          const settingsAlert = document.getElementById('settings-alert');
          const saveSettingsBtn = document.getElementById('btn-save-settings');

          settingsForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            settingsAlert.classList.add('hidden');
            saveSettingsBtn.disabled = true;
            saveSettingsBtn.textContent = 'Menyimpan...';

            try {
              const res = await fetch('api.php?action=admin_update_settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                body: JSON.stringify({
                  quota: Number(document.getElementById('set_quota').value),
                  is_open: document.getElementById('set_is_open').value === '1' ? 1 : 0,
                  admin_wa: document.getElementById('set_admin_wa').value.trim(),
                  admin_wa_2: document.getElementById('set_admin_wa_2').value.trim(),
                  wa_group_url: document.getElementById('set_wa_group_url').value.trim(),
                  scan_pin: document.getElementById('set_scan_pin').value.trim(),
                  event_info: document.getElementById('set_event_info').value.trim(),
                }),
              });
              const data = await res.json();
              const msg = data.message || 'Gagal menyimpan pengaturan.';
              settingsAlert.className = (!res.ok || !data.ok)
                ? 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200'
                : 'mb-4 px-4 py-3 rounded-lg text-sm border bg-emerald-50 text-emerald-900 border-emerald-200';
              settingsAlert.textContent = msg;
              if (data.stats) updateStatsUI(data.stats);
              settingsAlert.classList.remove('hidden');
              if (!res.ok || !data.ok) {
                window.DaurohAlert.error('Gagal Menyimpan', msg);
              } else {
                window.DaurohAlert.success('Pengaturan Disimpan', msg);
              }
            } catch (err) {
              const msg = 'Gagal terhubung ke server.';
              settingsAlert.className = 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              settingsAlert.textContent = msg;
              settingsAlert.classList.remove('hidden');
              window.DaurohAlert.error('Gangguan Koneksi', msg);
            } finally {
              saveSettingsBtn.disabled = false;
              saveSettingsBtn.textContent = 'Simpan Pengaturan';
            }
          });

          // Account Form
          const accountForm = document.getElementById('account-form');
          const accountAlert = document.getElementById('account-alert');
          const saveAccountBtn = document.getElementById('btn-save-account');

          accountForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            accountAlert.classList.add('hidden');
            saveAccountBtn.disabled = true;
            saveAccountBtn.textContent = 'Memperbarui...';

            try {
              const res = await fetch('api.php?action=admin_change_password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                body: JSON.stringify({
                  new_username: document.getElementById('new_username').value.trim(),
                  current_password: document.getElementById('current_password').value,
                  new_password: document.getElementById('new_password').value,
                }),
              });
              const data = await res.json();
              const msg = data.message || 'Gagal memperbarui akun.';
              accountAlert.className = (!res.ok || !data.ok)
                ? 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200'
                : 'mb-4 px-4 py-3 rounded-lg text-sm border bg-emerald-50 text-emerald-900 border-emerald-200';
              accountAlert.textContent = msg;
              if (res.ok && data.ok) {
                document.getElementById('current_password').value = '';
                document.getElementById('new_password').value = '';
                window.DaurohAlert.success('Akun Diperbarui', msg);
              } else {
                window.DaurohAlert.error('Gagal Memperbarui Akun', msg);
              }
              accountAlert.classList.remove('hidden');
            } catch (err) {
              const msg = 'Gagal terhubung ke server.';
              accountAlert.className = 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              accountAlert.textContent = msg;
              accountAlert.classList.remove('hidden');
              window.DaurohAlert.error('Gangguan Koneksi', msg);
            } finally {
              saveAccountBtn.disabled = false;
              saveAccountBtn.textContent = 'Perbarui Akun';
            }
          });

          loadRegistrations();
        })();
      </script>
    <?php endif; ?>
  </main>

  <footer class="border-t border-stone-200 bg-white py-5 px-4">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
      <div class="flex items-center gap-2.5">
        <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" class="h-7 w-auto object-contain shrink-0">
        <span>&copy; <?= date('Y') ?> Pondok Pesantren Imam Syafii Brebes. Seluruh hak cipta dilindungi.</span>
      </div>
      <span>Panel Panitia Dauroh Syaikh Dr. Amin Al Anshori</span>
    </div>
  </footer>
</body>
</html>
