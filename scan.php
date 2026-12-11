<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = get_db();
$stats = get_registration_stats($pdo);
$unlocked = is_scan_authorized();
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Scan Kedatangan Dauroh Syaikh Dr. Amin Al Anshori</title>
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
    <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
      <a href="index.php" class="flex items-center gap-2.5 min-w-0 hover:opacity-90 transition-opacity">
        <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" class="h-10 w-auto object-contain shrink-0">
        <div class="min-w-0 leading-tight">
          <div class="font-semibold text-sm text-zinc-900 truncate">Scan Kedatangan Dauroh</div>
          <div class="text-xs text-zinc-500 truncate">Pondok Pesantren Imam Syafii Brebes</div>
        </div>
      </a>
      <nav class="flex items-center gap-1 sm:gap-2" aria-label="Navigasi">
        <a href="index.php" class="px-3 py-2 min-h-[44px] inline-flex items-center text-sm font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors">
          Formulir
        </a>
        <a href="scan.php" class="px-3 py-2 min-h-[44px] inline-flex items-center text-sm font-medium rounded-lg text-emerald-900 bg-emerald-50 transition-colors">
          Scan QR
        </a>
        <a href="admin.php" class="px-3.5 py-2 min-h-[40px] inline-flex items-center text-sm font-semibold rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white transition-colors">
          Admin
        </a>
      </nav>
    </div>
  </header>

  <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-9">

    <?php if (!$unlocked): ?>
      <section class="max-w-sm mx-auto mt-8 sm:mt-16 bg-white border border-stone-200 rounded-xl p-6 sm:p-7">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Akses Petugas Registrasi</p>
        <h1 class="text-lg font-bold text-zinc-900 mt-1">Masukkan PIN Scanner</h1>
        <p class="mt-1 text-sm text-zinc-600">
          Masukkan PIN meja registrasi untuk membuka kamera pemindai QR Code kedatangan.
        </p>

        <div id="pin-alert" class="hidden mt-4 px-3.5 py-2.5 rounded-lg text-sm border" role="alert"></div>

        <form id="pin-form" class="mt-5 space-y-4">
          <div>
            <label for="scan_pin_input" class="block text-sm font-medium text-zinc-800 mb-1.5">PIN Scanner</label>
            <input type="password" id="scan_pin_input" name="pin" required inputmode="numeric" autocomplete="off" autofocus
              placeholder="Masukkan PIN"
              class="w-full min-h-[46px] px-3.5 py-2.5 text-center text-lg tracking-widest font-mono bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
          </div>
          <button type="submit" id="btn-unlock-pin"
            class="w-full min-h-[44px] px-4 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer">
            Buka Scanner
          </button>
        </form>
      </section>

      <script>
        (function () {
          const form = document.getElementById('pin-form');
          const alertEl = document.getElementById('pin-alert');
          const btn = document.getElementById('btn-unlock-pin');

          form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            alertEl.classList.add('hidden');
            btn.disabled = true;
            btn.textContent = 'Memeriksa PIN...';

            try {
              const res = await fetch('api.php?action=scan_unlock', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ pin: document.getElementById('scan_pin_input').value.trim() }),
              });
              const data = await res.json();
              if (!res.ok || !data.ok) {
                const msg = data.message || 'PIN salah.';
                alertEl.className = 'mt-4 px-3.5 py-2.5 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
                alertEl.textContent = msg;
                alertEl.classList.remove('hidden');
                window.DaurohAlert.error('PIN Scanner Salah', msg);
                document.getElementById('scan_pin_input').select();
                return;
              }
              await window.DaurohAlert.toast('success', 'PIN benar, membuka scanner...');
              window.location.reload();
            } catch (err) {
              const msg = 'Koneksi ke server gagal. Coba lagi.';
              alertEl.className = 'mt-4 px-3.5 py-2.5 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              alertEl.textContent = msg;
              alertEl.classList.remove('hidden');
              window.DaurohAlert.error('Gangguan Koneksi', msg);
            } finally {
              btn.disabled = false;
              btn.textContent = 'Buka Scanner';
            }
          });
        })();
      </script>
    <?php else: ?>

    <!-- Header & Live Count -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-5 mb-6 border-b border-stone-200">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Registrasi Kedatangan Peserta</p>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-zinc-900 mt-1">
          Scan QR Code Kehadiran
        </h1>
      </div>
      <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
        <div class="flex items-center gap-3 text-sm text-zinc-600 bg-white border border-stone-200 rounded-lg px-4 py-2">
          <span>Hadir: <strong id="stat-checked" class="text-emerald-800"><?= $stats['checked_in'] ?></strong></span>
          <span class="text-stone-300" aria-hidden="true">|</span>
          <span>Terdaftar: <strong id="stat-total" class="text-zinc-900"><?= $stats['total'] ?></strong></span>
        </div>
        <?php if (!is_admin_logged_in()): ?>
          <button type="button" id="btn-lock-scan" class="min-h-[40px] px-3 py-2 text-xs font-medium rounded-lg border border-stone-300 bg-white text-zinc-700 hover:bg-stone-50 cursor-pointer">
            Kunci PIN
          </button>
        <?php endif; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- Camera Scanner Column -->
      <section class="lg:col-span-7 bg-white border border-stone-200 rounded-xl p-4 sm:p-6">
        <div class="relative aspect-[4/3] bg-zinc-950 rounded-lg overflow-hidden border border-stone-300 flex items-center justify-center">
          <video id="qr-video" class="hidden w-full h-full object-cover" playsinline muted></video>

          <!-- Subtle Scan Guide Overlay (shown when camera active) -->
          <div id="scan-guide" class="hidden pointer-events-none absolute inset-0 flex items-center justify-center">
            <div class="w-52 h-52 sm:w-60 sm:h-60 border-2 border-white/80 rounded-lg shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]"></div>
          </div>

          <div id="camera-placeholder" class="px-6 text-center text-sm text-zinc-300">
            Klik "Aktifkan Kamera" untuk mulai memindai QR Code peserta (otomatis memilih kamera belakang pada HP).
          </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2.5">
          <button type="button" id="btn-start-camera"
            class="min-h-[44px] px-4 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors cursor-pointer">
            Aktifkan Kamera Belakang
          </button>
          <button type="button" id="btn-switch-camera"
            class="hidden min-h-[44px] px-4 py-2.5 rounded-lg bg-white border border-stone-300 hover:bg-stone-50 text-zinc-800 text-sm font-semibold transition-colors cursor-pointer">
            Ganti Kamera (Depan/Belakang)
          </button>
          <button type="button" id="btn-stop-camera"
            class="hidden min-h-[44px] px-4 py-2.5 rounded-lg bg-white border border-red-200 hover:bg-red-50 text-red-700 text-sm font-semibold transition-colors cursor-pointer">
            Matikan
          </button>
        </div>

        <p id="camera-info" class="mt-2.5 text-xs text-zinc-500">
          Jika diakses dari HP lewat jaringan lokal, pastikan alamat menggunakan HTTPS atau localhost agar izin kamera aktif.
        </p>
      </section>

      <!-- Manual Input + Live Result Column -->
      <section class="lg:col-span-5 space-y-5">
        <div class="bg-white border border-stone-200 rounded-xl p-5">
          <form id="manual-checkin-form" class="space-y-3">
            <div>
              <label for="manual_reg_code" class="block text-sm font-medium text-zinc-800 mb-1.5">
                Input Kode Manual / Scanner USB
              </label>
              <input type="text" id="manual_reg_code" placeholder="DRH-8K9M-4P2X" autocomplete="off"
                class="w-full min-h-[44px] px-3.5 py-2.5 text-sm font-mono bg-white border border-stone-300 rounded-lg text-zinc-900 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
            </div>
            <button type="submit" id="btn-manual-checkin"
              class="w-full min-h-[44px] px-4 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors cursor-pointer">
              Verifikasi &amp; Tandai Hadir
            </button>
          </form>

          <div id="scan-result" class="hidden mt-4 px-4 py-3 rounded-lg text-sm border" role="status" aria-live="polite"></div>

          <div id="scan-participant-card" class="hidden mt-4 p-4 rounded-lg bg-stone-50 border border-stone-200 text-sm">
            <div class="flex items-center justify-between gap-2 flex-wrap mb-1.5">
              <span id="sc-code" class="font-mono text-xs font-semibold text-zinc-900"></span>
              <span id="sc-status-chip"></span>
            </div>
            <div id="sc-nama" class="font-semibold text-base text-zinc-900"></div>
            <div id="sc-pesantren" class="text-xs text-zinc-600 mt-1"></div>
            <div id="sc-yayasan" class="text-xs text-zinc-600 mt-0.5"></div>
          </div>
        </div>

        <!-- Recent Check-ins -->
        <div class="bg-white border border-stone-200 rounded-xl p-5">
          <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-zinc-900">Terakhir Check-in</h2>
            <button type="button" id="btn-refresh-recent" class="text-xs font-medium text-emerald-800 hover:underline min-h-[36px] px-1 cursor-pointer">
              Segarkan
            </button>
          </div>
          <div id="recent-list" class="divide-y divide-stone-200 text-sm">
            <p class="py-3 text-xs text-zinc-500">Memuat riwayat kehadiran...</p>
          </div>
        </div>
      </section>

    </div>

  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
  <script>
    (function () {
      'use strict';

      let cameraStream = null;
      let scanLoopTimer = null;
      let currentFacing = 'environment'; // default rear camera
      let lastScannedCode = '';
      let lastScannedAt = 0;

      const videoEl = document.getElementById('qr-video');
      const guideEl = document.getElementById('scan-guide');
      const placeholderEl = document.getElementById('camera-placeholder');
      const startBtn = document.getElementById('btn-start-camera');
      const switchBtn = document.getElementById('btn-switch-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      const cameraInfoEl = document.getElementById('camera-info');

      const scanResultEl = document.getElementById('scan-result');
      const scanCardEl = document.getElementById('scan-participant-card');
      const manualInput = document.getElementById('manual_reg_code');
      const recentListEl = document.getElementById('recent-list');

      function escHtml(str) {
        return String(str ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function playBeep(ok) {
        try {
          const AudioCtx = window.AudioContext || window.webkitAudioContext;
          if (!AudioCtx) return;
          const ctx = new AudioCtx();
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sine';
          osc.frequency.value = ok ? 880 : 320;
          gain.gain.value = 0.08;
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.start();
          osc.stop(ctx.currentTime + (ok ? 0.14 : 0.25));
        } catch (_) {}
      }

      async function loadRecent() {
        try {
          const res = await fetch('api.php?action=public_recent_checkins');
          const data = await res.json();
          if (!res.ok || !data.ok) return;

          if (data.stats) {
            document.getElementById('stat-checked').textContent = data.stats.checked_in;
            document.getElementById('stat-total').textContent = data.stats.total;
          }

          const rows = data.recent || [];
          if (rows.length === 0) {
            recentListEl.innerHTML = '<p class="py-3 text-xs text-zinc-500">Belum ada peserta yang check-in.</p>';
            return;
          }

          recentListEl.innerHTML = rows.map((r) => (
            '<div class="py-2.5 flex items-start justify-between gap-2">'
            + '<div class="min-w-0">'
              + '<div class="font-medium text-zinc-900 truncate">' + escHtml(r.nama_lengkap) + '</div>'
              + '<div class="text-xs text-zinc-500 truncate">' + escHtml(r.nama_pesantren) + ' &middot; <span class="font-mono">' + escHtml(r.reg_code) + '</span></div>'
            + '</div>'
            + '<span class="text-xs text-zinc-500 shrink-0">' + escHtml((r.checked_in_at || '').slice(11, 16)) + '</span>'
            + '</div>'
          )).join('');
        } catch (_) {
          recentListEl.innerHTML = '<p class="py-3 text-xs text-red-700">Gagal memuat riwayat kehadiran.</p>';
        }
      }

      async function processCheckinCode(rawCode) {
        const code = String(rawCode || '').trim();
        if (!code) return;

        scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-stone-50 text-zinc-700 border-stone-200';
        scanResultEl.textContent = 'Memverifikasi ' + code + '...';
        scanResultEl.classList.remove('hidden');

        try {
          const res = await fetch('api.php?action=public_checkin', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ reg_code: code }),
          });
          const data = await res.json();

          if (!res.ok || !data.ok) {
            playBeep(false);
            const msg = data.message || 'Kode tidak terdaftar.';
            scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            scanResultEl.textContent = msg;
            scanCardEl.classList.add('hidden');
            window.DaurohAlert.error('QR Tidak Terdaftar', msg);
            return;
          }

          playBeep(data.status === 'checked_in');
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
          document.getElementById('sc-status-chip').innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Hadir (' + escHtml(p.checked_in_at || '') + ')</span>';
          scanCardEl.classList.remove('hidden');

          await loadRecent();
        } catch (err) {
          playBeep(false);
          scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
          scanResultEl.textContent = 'Gagal terhubung ke server.';
        }
      }

      document.getElementById('manual-checkin-form').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const val = manualInput.value.trim();
        if (!val) return;
        await processCheckinCode(val);
        manualInput.value = '';
        manualInput.focus();
      });

      async function openStream(facingMode) {
        // Try exact facingMode first (forces rear camera on Android/iOS), then ideal, then default
        const attempts = [
          { video: { facingMode: { exact: facingMode }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
          { video: { facingMode: { ideal: facingMode }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false },
          { video: true, audio: false },
        ];

        let lastErr = null;
        for (const constraints of attempts) {
          try {
            return await navigator.mediaDevices.getUserMedia(constraints);
          } catch (e) {
            lastErr = e;
          }
        }
        throw lastErr;
      }

      async function startCamera(facingMode) {
        stopCamera();
        currentFacing = facingMode || 'environment';

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
          scanResultEl.textContent = 'Akses kamera memerlukan HTTPS atau localhost. Gunakan input manual / scanner USB jika memakai HTTP IP lokal.';
          scanResultEl.classList.remove('hidden');
          return;
        }

        const hasNative = 'BarcodeDetector' in window;
        const hasJsQR = typeof window.jsQR === 'function';
        if (!hasNative && !hasJsQR) {
          scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-amber-50 text-amber-800 border-amber-200';
          scanResultEl.textContent = 'Pembaca QR belum termuat. Periksa koneksi internet atau gunakan input manual.';
          scanResultEl.classList.remove('hidden');
          return;
        }

        try {
          cameraStream = await openStream(currentFacing);
          videoEl.srcObject = cameraStream;
          await videoEl.play();

          videoEl.classList.remove('hidden');
          guideEl.classList.remove('hidden');
          placeholderEl.classList.add('hidden');
          startBtn.classList.add('hidden');
          switchBtn.classList.remove('hidden');
          stopBtn.classList.remove('hidden');

          const activeTrack = cameraStream.getVideoTracks()[0];
          const label = activeTrack && activeTrack.label ? activeTrack.label : (currentFacing === 'environment' ? 'Kamera Belakang' : 'Kamera Depan');
          cameraInfoEl.textContent = 'Aktif: ' + label;

          const detector = hasNative ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null;
          const scanCanvas = document.createElement('canvas');
          const scanCtx = scanCanvas.getContext('2d', { willReadFrequently: true });

          scanLoopTimer = window.setInterval(async () => {
            if (videoEl.readyState < 2 || videoEl.videoWidth === 0) return;
            let detected = '';
            try {
              if (detector) {
                const codes = await detector.detect(videoEl);
                if (codes && codes.length > 0 && codes[0].rawValue) {
                  detected = codes[0].rawValue;
                }
              } else if (hasJsQR) {
                scanCanvas.width = videoEl.videoWidth;
                scanCanvas.height = videoEl.videoHeight;
                scanCtx.drawImage(videoEl, 0, 0, scanCanvas.width, scanCanvas.height);
                const imgData = scanCtx.getImageData(0, 0, scanCanvas.width, scanCanvas.height);
                const code = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                if (code && code.data) {
                  detected = code.data;
                }
              }
            } catch (_) {}

            if (detected) {
              const now = Date.now();
              if (detected !== lastScannedCode || now - lastScannedAt > 3500) {
                lastScannedCode = detected;
                lastScannedAt = now;
                await processCheckinCode(detected);
              }
            }
          }, 220);
        } catch (err) {
          scanResultEl.className = 'mt-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
          scanResultEl.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera sudah diberikan.';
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
        guideEl.classList.add('hidden');
        placeholderEl.classList.remove('hidden');
        startBtn.classList.remove('hidden');
        switchBtn.classList.add('hidden');
        stopBtn.classList.add('hidden');
      }

      startBtn.addEventListener('click', () => startCamera('environment'));
      switchBtn.addEventListener('click', () => {
        const next = currentFacing === 'environment' ? 'user' : 'environment';
        startCamera(next);
      });
      stopBtn.addEventListener('click', stopCamera);
      document.getElementById('btn-refresh-recent').addEventListener('click', loadRecent);

      const lockBtn = document.getElementById('btn-lock-scan');
      if (lockBtn) {
        lockBtn.addEventListener('click', async () => {
          const ok = await window.DaurohAlert.confirmAction({
            title: 'Kunci Halaman Scanner?',
            text: 'Anda perlu memasukkan PIN lagi untuk membuka kamera scanner.',
            confirmText: 'Ya, Kunci',
          });
          if (!ok) return;
          stopCamera();
          await fetch('api.php?action=scan_lock', { method: 'POST' });
          window.location.reload();
        });
      }

      loadRecent();
    })();
  </script>
    <?php endif; ?>
  </main>

  <footer class="border-t border-stone-200 bg-white py-5 px-4">
    <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
      <div class="flex items-center gap-2.5">
        <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" class="h-7 w-auto object-contain shrink-0">
        <span>&copy; <?= date('Y') ?> Pondok Pesantren Imam Syafii Brebes. Seluruh hak cipta dilindungi.</span>
      </div>
      <span>Panitia Dauroh Syaikh Dr. Amin Al Anshori</span>
    </div>
  </footer>
</body>
</html>
