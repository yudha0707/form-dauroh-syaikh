<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = get_db();
$stats = get_registration_stats($pdo);
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formulir Pendaftaran Dauroh Syaikh Dr. Amin Al Anshori</title>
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
    @media print {
      body { background: #fff !important; }
      .no-print { display: none !important; }
      #view-ticket { margin: 0 !important; }
    }
  </style>
</head>
<body class="bg-[#FAF9F6] text-zinc-900 font-sans antialiased min-h-screen flex flex-col">

  <!-- Top Navigation -->
  <header class="bg-white border-b border-stone-200 no-print">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
      <a href="index.php" class="flex items-center gap-2.5 min-w-0 hover:opacity-90 transition-opacity">
        <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" class="h-10 w-auto object-contain shrink-0">
        <div class="min-w-0 leading-tight">
          <div class="font-semibold text-sm text-zinc-900 truncate">Pondok Pesantren Imam Syafii Brebes</div>
          <div class="text-xs text-zinc-500 truncate">Dauroh Syaikh Dr. Amin Al Anshori</div>
        </div>
      </a>
      <nav class="flex items-center gap-1 sm:gap-2" aria-label="Navigasi utama">
        <button type="button" id="nav-tab-form" class="px-3 py-2 min-h-[44px] text-sm font-medium rounded-lg text-emerald-900 bg-emerald-50 transition-colors">
          Formulir
        </button>
        <button type="button" id="nav-tab-lookup" class="px-3 py-2 min-h-[44px] text-sm font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors">
          Cek QR
        </button>
        <a href="scan.php" class="px-3 py-2 min-h-[44px] inline-flex items-center text-sm font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors">
          Scan
        </a>
        <a href="admin.php" class="px-3.5 py-2 min-h-[40px] inline-flex items-center text-sm font-semibold rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white transition-colors">
          Admin
        </a>
      </nav>
    </div>
  </header>

  <main class="flex-1 max-w-3xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12">

    <!-- Page Title Block -->
    <div class="mb-6 no-print">
      <p class="text-xs font-semibold tracking-wider uppercase text-emerald-800 mb-2">
        Formulir Pendaftaran Dauroh Syaikh
      </p>
      <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-900 leading-snug">
        <?= htmlspecialchars($stats['event_title'], ENT_QUOTES, 'UTF-8') ?>
      </h1>
      <p class="mt-1.5 text-sm sm:text-base text-zinc-600">
        <?= htmlspecialchars($stats['event_subtitle'], ENT_QUOTES, 'UTF-8') ?>
      </p>

      <?php if (trim($stats['event_info']) !== ''): ?>
        <div class="mt-4 bg-white border border-stone-200 rounded-lg px-4 py-3 text-sm text-zinc-700 whitespace-pre-line">
          <?= htmlspecialchars($stats['event_info'], ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <!-- Clean Seat Availability Strip -->
      <div class="mt-5 bg-white border border-stone-200 rounded-lg px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm text-zinc-700">
          <span class="font-semibold text-zinc-900" id="seat-remaining-text">
            <?php if (!$stats['is_open']): ?>
              Pendaftaran ditutup
            <?php elseif ($stats['is_full']): ?>
              Kuota penuh
            <?php else: ?>
              Tersisa <?= $stats['remaining'] ?> dari <?= $stats['quota'] ?> kursi
            <?php endif; ?>
          </span>
          <span class="text-zinc-500 ml-1.5" id="seat-count-text">
            (<?= $stats['total'] ?> terdaftar)
          </span>
        </div>
        <div id="seat-status-wrap">
          <?php if ($stats['can_register']): ?>
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
              Pendaftaran Dibuka
            </span>
          <?php else: ?>
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-red-50 text-red-800 border border-red-200">
              <?= $stats['is_full'] ? 'Kuota Penuh' : 'Ditutup' ?>
            </span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- VIEW 1: REGISTRATION FORM -->
    <section id="view-form" class="bg-white border border-stone-200 rounded-xl p-5 sm:p-8">
      <?php if (!$stats['can_register']): ?>
        <div class="py-6 text-center">
          <h2 class="text-lg font-semibold text-zinc-900">
            <?= $stats['is_full'] ? 'Kuota Peserta Telah Terpenuhi' : 'Pendaftaran Sedang Ditutup' ?>
          </h2>
          <p class="mt-2 text-sm text-zinc-600 max-w-md mx-auto">
            <?php if ($stats['is_full']): ?>
              Seluruh kuota sebanyak <?= $stats['quota'] ?> peserta sudah terisi. Jika Anda sudah mendaftar sebelumnya, silakan buka menu Cek QR untuk mengambil kartu peserta.
            <?php else: ?>
              Pendaftaran saat ini ditutup oleh panitia. Peserta yang sudah mendaftar tetap dapat mengakses kartu QR Code melalui menu Cek QR.
            <?php endif; ?>
          </p>
          <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            <button type="button" id="btn-closed-lookup" class="px-4 py-2.5 min-h-[44px] rounded-lg text-sm font-semibold bg-emerald-800 text-white hover:bg-emerald-900 transition-colors">
              Cek Bukti &amp; QR Code
            </button>
            <?php if (trim($stats['admin_wa']) !== '' || trim($stats['admin_wa_2'] ?? '') !== ''): ?>
              <?php if (trim($stats['admin_wa']) !== ''): ?>
                <?php $waNum = normalize_wa($stats['admin_wa']); ?>
                <a target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= htmlspecialchars($waNum, ENT_QUOTES, 'UTF-8') ?>?text=<?= rawurlencode('Assalamualaikum panitia Dauroh Syaikh Dr. Amin Al Anshori, mohon informasi terkait kuota pendaftaran.') ?>" class="px-4 py-2.5 min-h-[44px] inline-flex items-center rounded-lg text-sm font-semibold border border-stone-300 text-zinc-800 hover:bg-stone-50 transition-colors">
                  Hubungi CP 1 via WA
                </a>
              <?php endif; ?>
              <?php if (trim($stats['admin_wa_2'] ?? '') !== ''): ?>
                <?php $waNum2 = normalize_wa($stats['admin_wa_2']); ?>
                <a target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= htmlspecialchars($waNum2, ENT_QUOTES, 'UTF-8') ?>?text=<?= rawurlencode('Assalamualaikum panitia Dauroh Syaikh Dr. Amin Al Anshori, mohon informasi terkait kuota pendaftaran.') ?>" class="px-4 py-2.5 min-h-[44px] inline-flex items-center rounded-lg text-sm font-semibold border border-stone-300 text-zinc-800 hover:bg-stone-50 transition-colors">
                  Hubungi CP 2 via WA
                </a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div id="form-alert" class="hidden mb-6 px-4 py-3 rounded-lg text-sm border" role="alert"></div>

        <form id="registration-form" novalidate class="space-y-8">
          <!-- Section 1: Data Diri -->
          <div>
            <div class="pb-3 mb-5 border-b border-stone-200 flex items-baseline justify-between">
              <h2 class="text-base font-semibold text-zinc-900">1. Data Diri</h2>
              <span class="text-xs text-zinc-500">Wajib diisi lengkap</span>
            </div>

            <div class="mb-5">
              <span class="block text-sm font-medium text-zinc-800 mb-2">Jenis Pendaftaran <span class="text-red-700">*</span></span>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start gap-3 p-4 rounded-lg border-2 border-emerald-700 bg-emerald-50/60 cursor-pointer" id="registration-type-institution-box">
                  <input type="radio" name="registration_type" id="registration_type_institution" value="utusan_lembaga" checked class="mt-0.5 w-4 h-4 accent-emerald-800 shrink-0">
                  <span><span class="block text-sm font-semibold text-zinc-900">Utusan Lembaga</span><span class="block mt-0.5 text-xs text-zinc-600">Mendaftar sebagai perwakilan dari lembaga.</span></span>
                </label>
                <label class="flex items-start gap-3 p-4 rounded-lg border border-stone-200 hover:bg-stone-50 cursor-pointer" id="registration-type-personal-box">
                  <input type="radio" name="registration_type" id="registration_type_personal" value="pribadi" class="mt-0.5 w-4 h-4 accent-emerald-800 shrink-0">
                  <span><span class="block text-sm font-semibold text-zinc-900">Pribadi</span><span class="block mt-0.5 text-xs text-zinc-600">Mendaftar atas nama pribadi, bukan utusan lembaga.</span></span>
                </label>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
              <div class="sm:col-span-2">
                <label for="nama_lengkap" class="block text-sm font-medium text-zinc-800 mb-1.5">
                  Nama Lengkap <span class="text-red-700">*</span>
                </label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" required maxlength="150" autocomplete="name"
                  placeholder="Masukkan nama lengkap sesuai identitas"
                  class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
                <p class="hidden mt-1 text-xs font-medium text-red-700" data-error-for="nama_lengkap"></p>
              </div>

              <div class="sm:col-span-2">
                <label for="alamat_lengkap" class="block text-sm font-medium text-zinc-800 mb-1.5">
                  Alamat Lengkap <span class="text-red-700">*</span>
                </label>
                <textarea id="alamat_lengkap" name="alamat_lengkap" rows="3" required maxlength="400" autocomplete="street-address"
                  placeholder="Jalan, desa/kelurahan, kecamatan, kabupaten/kota"
                  class="w-full px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none resize-y"></textarea>
                <p class="hidden mt-1 text-xs font-medium text-red-700" data-error-for="alamat_lengkap"></p>
              </div>

              <div>
                <label for="no_wa" class="block text-sm font-medium text-zinc-800 mb-1.5">
                  Nomor WA Aktif <span class="text-red-700">*</span>
                </label>
                <input type="tel" id="no_wa" name="no_wa" required maxlength="25" inputmode="tel" autocomplete="tel"
                  placeholder="08xxxxxxxxxx"
                  class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
                <p class="mt-1 text-xs text-zinc-500">Untuk konfirmasi &amp; cek ulang QR Code.</p>
                <p class="hidden mt-1 text-xs font-medium text-red-700" data-error-for="no_wa"></p>
              </div>

              <div id="institution-fields" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                <div>
                  <label for="tempat_mengajar" class="block text-sm font-medium text-zinc-800 mb-1.5">Mengajar di Sekolah <span class="text-red-700">*</span></label>
                  <input type="text" id="tempat_mengajar" name="tempat_mengajar" required maxlength="180" placeholder="Unit atau lembaga tempat mengajar" class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
                  <p class="hidden mt-1 text-xs font-medium text-red-700" data-error-for="tempat_mengajar"></p>
                </div>
                <div>
                  <label for="nama_yayasan" class="block text-sm font-medium text-zinc-800 mb-1.5">Nama Yayasan <span class="text-red-700">*</span></label>
                  <input type="text" id="nama_yayasan" name="nama_yayasan" required maxlength="180" placeholder="Nama yayasan menaungi" class="w-full min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
                  <p class="hidden mt-1 text-xs font-medium text-red-700" data-error-for="nama_yayasan"></p>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 2: Konfirmasi -->
          <div>
            <div class="pb-3 mb-4 border-b border-stone-200 flex items-baseline justify-between gap-2">
              <h2 class="text-base font-semibold text-zinc-900">2. Konfirmasi <span class="text-red-700">*</span></h2>
              <span class="text-xs font-medium text-red-700">Wajib dicentang semua</span>
            </div>

            <div class="space-y-2.5" id="konfirmasi-group">
              <label for="konfirmasi_bahasa" data-confirm-box="konfirmasi_bahasa" class="flex items-start gap-3 p-3.5 rounded-lg border border-stone-200 hover:bg-stone-50 cursor-pointer transition-colors">
                <input type="checkbox" id="konfirmasi_bahasa" name="konfirmasi_bahasa" value="1" required
                  class="mt-0.5 w-5 h-5 rounded border-stone-400 text-emerald-800 accent-emerald-800 cursor-pointer shrink-0">
                <span class="text-sm text-zinc-800 leading-relaxed">Saya mampu berbahasa Arab aktif dan pasif. <span class="text-red-700">*</span></span>
              </label>

              <label for="konfirmasi_selesai" data-confirm-box="konfirmasi_selesai" class="flex items-start gap-3 p-3.5 rounded-lg border border-stone-200 hover:bg-stone-50 cursor-pointer transition-colors">
                <input type="checkbox" id="konfirmasi_selesai" name="konfirmasi_selesai" value="1" required
                  class="mt-0.5 w-5 h-5 rounded border-stone-400 text-emerald-800 accent-emerald-800 cursor-pointer shrink-0">
                <span class="text-sm text-zinc-800 leading-relaxed">Saya bersedia mengikuti Dauroh sampai selesai. <span class="text-red-700">*</span></span>
              </label>

              <label for="konfirmasi_disiplin" data-confirm-box="konfirmasi_disiplin" class="flex items-start gap-3 p-3.5 rounded-lg border border-stone-200 hover:bg-stone-50 cursor-pointer transition-colors">
                <input type="checkbox" id="konfirmasi_disiplin" name="konfirmasi_disiplin" value="1" required
                  class="mt-0.5 w-5 h-5 rounded border-stone-400 text-emerald-800 accent-emerald-800 cursor-pointer shrink-0">
                <span class="text-sm text-zinc-800 leading-relaxed">Saya bersedia mengikuti Dauroh Syaikh dengan disiplin dan menaati tata tertib yang berlaku. <span class="text-red-700">*</span></span>
              </label>
            </div>
            <div id="personal-confirmation" class="hidden mt-3">
              <label for="konfirmasi_izin_pribadi" data-confirm-box="konfirmasi_izin_pribadi" class="flex items-start gap-3 p-3.5 rounded-lg border border-stone-200 hover:bg-stone-50 cursor-pointer transition-colors">
                <input type="checkbox" id="konfirmasi_izin_pribadi" name="konfirmasi_izin_pribadi" value="1" class="mt-0.5 w-5 h-5 rounded border-stone-400 text-emerald-800 accent-emerald-800 cursor-pointer shrink-0">
                <span class="text-sm text-zinc-800 leading-relaxed">Telah Mendapat Izin Secara Pribadi Dari Lembaga Terkait Untuk Mengikuti Dauroh Ini <span class="text-red-700">*</span></span>
              </label>
              <p class="hidden mt-2 text-xs font-medium text-red-700" data-error-for="konfirmasi_pribadi"></p>
            </div>
            <p class="hidden mt-2 text-xs font-medium text-red-700" data-error-for="konfirmasi"></p>
          </div>

          <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-3">
            <div>
              <h3 class="text-sm font-bold text-emerald-950">Wajib Bergabung ke Grup WhatsApp Peserta</h3>
              <p class="mt-1 text-sm text-emerald-900">Informasi resmi Dauroh, jadwal, materi, dan koordinasi akan disampaikan melalui grup ini.</p>
            </div>
            <a id="registration-wa-group-link" href="<?= htmlspecialchars($stats['wa_group_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
              class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">
              Buka &amp; Gabung Grup WhatsApp
            </a>
            <label for="wa_group_joined" data-confirm-box="wa_group_joined" class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-white p-3.5 cursor-pointer">
              <input type="checkbox" id="wa_group_joined" name="wa_group_joined" value="1" disabled
                class="mt-0.5 h-5 w-5 shrink-0 accent-emerald-800">
              <span class="text-sm leading-relaxed text-zinc-800">Saya sudah bergabung ke Grup WhatsApp Peserta Dauroh. <span class="text-red-700">*</span></span>
            </label>
            <p class="hidden text-xs font-medium text-red-700" data-error-for="wa_group_joined"></p>
            <p id="wa-group-instruction" class="text-xs text-emerald-800">Klik tombol “Buka &amp; Gabung Grup WhatsApp” terlebih dahulu. Setelah bergabung, kembali ke formulir dan centang konfirmasi.</p>
          </div>

          <div class="pt-2">
            <button type="submit" id="btn-submit"
              class="w-full min-h-[48px] px-5 py-3 rounded-lg bg-emerald-800 hover:bg-emerald-900 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer">
              Kirim Pendaftaran &amp; Buat QR Code
            </button>
          </div>
        </form>
      <?php endif; ?>
    </section>

    <!-- VIEW 2: LOOKUP QR -->
    <section id="view-lookup" class="hidden bg-white border border-stone-200 rounded-xl p-5 sm:p-8 no-print">
      <div class="pb-3 mb-4 border-b border-stone-200 flex items-center justify-between gap-3">
        <h2 class="text-base font-semibold text-zinc-900">Cek Bukti Pendaftaran &amp; QR Code</h2>
        <button type="button" id="btn-back-form-from-lookup" class="text-sm font-medium text-emerald-800 hover:underline min-h-[44px] px-2">
          Kembali ke Formulir
        </button>
      </div>
      <p class="text-sm text-zinc-600 mb-5">
        Masukkan Kode Registrasi (contoh: DRH-8K9M-4P2X) atau Nomor WhatsApp yang digunakan saat mendaftar.
      </p>

      <div id="lookup-alert" class="hidden mb-4 px-4 py-3 rounded-lg text-sm border" role="alert"></div>

      <form id="lookup-form" class="flex flex-col sm:flex-row gap-3">
        <input type="text" id="lookup_q" name="q" required placeholder="Kode registrasi atau nomor WA"
          class="flex-1 min-h-[44px] px-3.5 py-2.5 text-sm bg-white border border-stone-300 rounded-lg text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 focus:outline-none">
        <button type="submit" id="btn-lookup"
          class="min-h-[44px] px-5 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer">
          Cari Kartu
        </button>
      </form>
    </section>

    <!-- VIEW 3: REGISTRATION TICKET + QR CODE -->
    <section id="view-ticket" class="hidden" aria-live="polite">
      <div id="ticket-banner" class="mb-4 px-4 py-3 rounded-lg text-sm bg-emerald-50 text-emerald-900 border border-emerald-200 no-print">
        Pendaftaran berhasil disimpan. Simpan kartu QR Code di bawah ini untuk registrasi kedatangan.
      </div>

      <!-- Wajib Gabung Grup WhatsApp -->
      <div id="wa-group-box" class="mb-5 p-4 sm:p-5 rounded-xl bg-amber-50 border border-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
        <div class="min-w-0">
          <p class="text-xs font-bold uppercase tracking-wider text-amber-900">Langkah Wajib Setelah Mendaftar</p>
          <h3 class="text-base font-bold text-zinc-900 mt-0.5">Wajib Gabung Grup WhatsApp Peserta Dauroh</h3>
          <p class="text-sm text-zinc-700 mt-1">
            Seluruh informasi jadwal, materi kitab, dan koordinasi teknis Dauroh disampaikan melalui grup WhatsApp resmi berikut.
          </p>
        </div>
        <a id="btn-join-wa-group" href="<?= htmlspecialchars($stats['wa_group_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
          class="shrink-0 min-h-[46px] px-5 py-2.5 inline-flex items-center justify-center rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors">
          Gabung Grup WhatsApp
        </a>
      </div>

      <article class="bg-white border border-stone-200 rounded-xl overflow-hidden">
        <!-- Ticket Header -->
        <div class="px-5 sm:px-7 py-5 border-b border-stone-200 flex flex-wrap items-center justify-between gap-3 bg-stone-50/70">
          <div class="flex items-center gap-3">
            <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" id="tk-logo-img" class="h-12 w-auto object-contain shrink-0">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Bukti Pendaftaran Peserta</p>
              <h2 class="text-lg font-bold text-zinc-900 mt-0.5">Dauroh Syaikh Dr. Amin Al Anshori</h2>
              <p class="text-xs text-zinc-500">Pondok Pesantren Imam Syafii Brebes</p>
            </div>
          </div>
          <div id="tk-code" class="font-mono text-sm font-semibold px-3 py-1.5 rounded-md bg-white border border-stone-300 text-zinc-900">
            DRH-XXXX-XXXX
          </div>
        </div>

        <!-- Ticket Body -->
        <div class="p-5 sm:p-7 grid grid-cols-1 md:grid-cols-[1fr_230px] gap-6 items-start">
          <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
            <div>
              <dt class="text-xs font-medium text-zinc-500">Nama Lengkap</dt>
              <dd id="tk-nama" class="mt-0.5 font-semibold text-zinc-900"></dd>
            </div>
            <div>
              <dt class="text-xs font-medium text-zinc-500">Nomor WA Aktif</dt>
              <dd id="tk-wa" class="mt-0.5 font-semibold text-zinc-900"></dd>
            </div>
            <div>
              <dt class="text-xs font-medium text-zinc-500">Jenis Pendaftaran</dt>
              <dd id="tk-registration-type" class="mt-0.5 font-medium text-zinc-900"></dd>
            </div>
            <div id="ticket-institution-fields">
              <dt class="text-xs font-medium text-zinc-500">Tempat Mengajar</dt>
              <dd id="tk-tempat" class="mt-0.5 font-medium text-zinc-900"></dd>
            </div>
            <div id="ticket-yayasan-field">
              <dt class="text-xs font-medium text-zinc-500">Nama Yayasan</dt>
              <dd id="tk-yayasan" class="mt-0.5 font-medium text-zinc-900"></dd>
            </div>
            <div>
              <dt class="text-xs font-medium text-zinc-500">Status Kehadiran</dt>
              <dd id="tk-status" class="mt-1"></dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-xs font-medium text-zinc-500">Alamat Lengkap</dt>
              <dd id="tk-alamat" class="mt-0.5 text-zinc-800"></dd>
            </div>
          </dl>

          <div class="md:border-l md:border-dashed md:border-stone-200 md:pl-6 flex flex-col items-center text-center">
            <div class="p-2.5 bg-white border border-stone-200 rounded-lg">
              <canvas id="tk-qr-canvas" width="196" height="196" aria-label="QR Code Registrasi Kedatangan"></canvas>
            </div>
            <p class="mt-2.5 text-xs text-zinc-500 max-w-[200px]">
              Tunjukkan QR Code ini kepada panitia saat registrasi kedatangan.
            </p>
          </div>
        </div>

        <!-- Ticket Actions -->
        <div class="px-5 sm:px-7 py-4 bg-stone-50/70 border-t border-stone-200 flex flex-wrap gap-2.5 no-print">
          <button type="button" id="btn-download-card" class="px-4 py-2.5 min-h-[44px] rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold transition-colors cursor-pointer">
            Unduh Kartu QR (PNG)
          </button>
          <button type="button" id="btn-print-card" class="px-4 py-2.5 min-h-[44px] rounded-lg bg-white border border-stone-300 hover:bg-stone-50 text-zinc-800 text-sm font-semibold transition-colors cursor-pointer">
            Cetak Bukti
          </button>
          <a href="#" target="_blank" rel="noopener noreferrer" id="btn-wa-confirm" class="hidden px-4 py-2.5 min-h-[44px] inline-flex items-center rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-sm font-semibold transition-colors">
            Konfirmasi ke WA Panitia
          </a>
          <a href="#" target="_blank" rel="noopener noreferrer" id="btn-wa-confirm-2" class="hidden px-4 py-2.5 min-h-[44px] inline-flex items-center rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-sm font-semibold transition-colors">
            Konfirmasi ke WA CP 2
          </a>
          <button type="button" id="btn-back-to-form" class="px-4 py-2.5 min-h-[44px] rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 text-sm font-medium transition-colors cursor-pointer sm:ml-auto">
            Kembali
          </button>
        </div>
      </article>
    </section>

  </main>

  <footer class="border-t border-stone-200 bg-white py-5 px-4 no-print">
    <div class="max-w-3xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
      <div class="flex items-center gap-2.5">
        <img src="LOGO%20PUTRA.png" alt="Logo Pondok Pesantren Imam Syafii Brebes" class="h-7 w-auto object-contain shrink-0">
        <span>&copy; <?= date('Y') ?> Pondok Pesantren Imam Syafii Brebes. Seluruh hak cipta dilindungi.</span>
      </div>
      <span>Panitia Dauroh Syaikh Dr. Amin Al Anshori</span>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="assets/notify.js"></script>
  <script src="assets/qrcode.js"></script>
  <script>
    (function () {
      'use strict';

      const ADMIN_WA = <?= json_encode($stats['admin_wa'], JSON_UNESCAPED_UNICODE) ?>;
      const ADMIN_WA_2 = <?= json_encode($stats['admin_wa_2'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
      const WA_GROUP_URL = <?= json_encode($stats['wa_group_url'], JSON_UNESCAPED_UNICODE) ?>;
      let currentParticipant = null;

      const navForm = document.getElementById('nav-tab-form');
      const navLookup = document.getElementById('nav-tab-lookup');
      const viewForm = document.getElementById('view-form');
      const viewLookup = document.getElementById('view-lookup');
      const viewTicket = document.getElementById('view-ticket');

      const activeNavClass = 'px-3 py-2 min-h-[44px] text-sm font-medium rounded-lg text-emerald-900 bg-emerald-50 transition-colors';
      const idleNavClass = 'px-3 py-2 min-h-[44px] text-sm font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors';

      function showView(name) {
        viewForm.classList.toggle('hidden', name !== 'form');
        viewLookup.classList.toggle('hidden', name !== 'lookup');
        viewTicket.classList.toggle('hidden', name !== 'ticket');
        navForm.className = name === 'form' ? activeNavClass : idleNavClass;
        navLookup.className = name === 'lookup' ? activeNavClass : idleNavClass;
      }

      navForm.addEventListener('click', () => showView('form'));
      navLookup.addEventListener('click', () => {
        showView('lookup');
        document.getElementById('lookup_q').focus();
      });
      document.getElementById('btn-back-form-from-lookup').addEventListener('click', () => showView('form'));

      const closedLookupBtn = document.getElementById('btn-closed-lookup');
      if (closedLookupBtn) {
        closedLookupBtn.addEventListener('click', () => {
          showView('lookup');
          document.getElementById('lookup_q').focus();
        });
      }

      function normalizeWaClient(raw) {
        const d = String(raw || '').replace(/\D+/g, '');
        if (!d) return '';
        if (d.startsWith('0')) return '62' + d.slice(1);
        if (d.startsWith('8')) return '62' + d;
        return d;
      }

      function updateSeatStrip(stats) {
        if (!stats) return;
        const remEl = document.getElementById('seat-remaining-text');
        const cntEl = document.getElementById('seat-count-text');
        const badgeWrap = document.getElementById('seat-status-wrap');

        if (!stats.is_open) {
          remEl.textContent = 'Pendaftaran ditutup';
        } else if (stats.is_full) {
          remEl.textContent = 'Kuota penuh';
        } else {
          remEl.textContent = 'Tersisa ' + stats.remaining + ' dari ' + stats.quota + ' kursi';
        }
        cntEl.textContent = '(' + stats.total + ' terdaftar)';

        if (stats.can_register) {
          badgeWrap.innerHTML = '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Pendaftaran Dibuka</span>';
        } else {
          badgeWrap.innerHTML = '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-red-50 text-red-800 border border-red-200">' + (stats.is_full ? 'Kuota Penuh' : 'Ditutup') + '</span>';
        }
      }

      function renderTicket(participant, bannerText, adminWaOverride, adminWa2Override, waGroupOverride) {
        currentParticipant = participant;
        document.getElementById('tk-code').textContent = participant.reg_code;
        const personalRegistration = participant.registration_type === 'pribadi';
        document.getElementById('tk-registration-type').textContent = personalRegistration ? 'Pribadi' : 'Utusan Lembaga';
        document.getElementById('ticket-institution-fields').classList.toggle('hidden', personalRegistration);
        document.getElementById('ticket-yayasan-field').classList.toggle('hidden', personalRegistration);
        document.getElementById('tk-nama').textContent = participant.nama_lengkap;
        document.getElementById('tk-wa').textContent = participant.no_wa;
        document.getElementById('tk-tempat').textContent = participant.tempat_mengajar;
        document.getElementById('tk-yayasan').textContent = participant.nama_yayasan;
        document.getElementById('tk-alamat').textContent = participant.alamat_lengkap;

        const statusEl = document.getElementById('tk-status');
        if (Number(participant.checked_in) === 1) {
          statusEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">Hadir (' + (participant.checked_in_at || '') + ')</span>';
        } else {
          statusEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">Terdaftar (Belum Check-in)</span>';
        }

        document.getElementById('ticket-banner').textContent = bannerText;

        window.DaurohQR.drawToCanvas(document.getElementById('tk-qr-canvas'), 'DAUROH|' + participant.reg_code, {
          size: 196,
          margin: 4,
          dark: '#18181B',
          light: '#FFFFFF',
        });

        const waBtn = document.getElementById('btn-wa-confirm');
        const waBtn2 = document.getElementById('btn-wa-confirm-2');
        const waTarget = normalizeWaClient(adminWaOverride !== undefined ? adminWaOverride : ADMIN_WA);
        const waTarget2 = normalizeWaClient(adminWa2Override !== undefined ? adminWa2Override : ADMIN_WA_2);
        const hasBoth = Boolean(waTarget && waTarget2);

        if (waTarget) {
          const msg = [
            'Assalamualaikum Panitia Dauroh Syaikh Dr. Amin Al Anshori,',
            'Saya telah mendaftar dengan data berikut:',
            'Kode Registrasi: ' + participant.reg_code,
            'Nama: ' + participant.nama_lengkap,
            'Pesantren: ' + participant.nama_pesantren,
            'Yayasan: ' + participant.nama_yayasan,
            'Mohon konfirmasi pendaftaran saya. Jazakumullahu khairan.',
          ].join('\n');
          waBtn.href = 'https://wa.me/' + waTarget + '?text=' + encodeURIComponent(msg);
          waBtn.textContent = hasBoth ? 'Konfirmasi ke CP 1 (WA)' : 'Konfirmasi ke WA Panitia';
          waBtn.classList.remove('hidden');
        } else {
          waBtn.classList.add('hidden');
        }

        if (waTarget2) {
          const msg2 = [
            'Assalamualaikum Panitia Dauroh Syaikh Dr. Amin Al Anshori,',
            'Saya telah mendaftar dengan data berikut:',
            'Kode Registrasi: ' + participant.reg_code,
            'Nama: ' + participant.nama_lengkap,
            'Pesantren: ' + participant.nama_pesantren,
            'Yayasan: ' + participant.nama_yayasan,
            'Mohon konfirmasi pendaftaran saya. Jazakumullahu khairan.',
          ].join('\n');
          waBtn2.href = 'https://wa.me/' + waTarget2 + '?text=' + encodeURIComponent(msg2);
          waBtn2.textContent = hasBoth ? 'Konfirmasi ke CP 2 (WA)' : 'Konfirmasi ke WA CP 2';
          waBtn2.classList.remove('hidden');
        } else {
          waBtn2.classList.add('hidden');
        }

        const waGroupBox = document.getElementById('wa-group-box');
        const waGroupBtn = document.getElementById('btn-join-wa-group');
        const groupUrl = (typeof waGroupOverride === 'string' ? waGroupOverride : WA_GROUP_URL) || '';
        if (groupUrl.trim() !== '') {
          waGroupBtn.href = groupUrl.trim();
          waGroupBox.classList.remove('hidden');
        } else {
          waGroupBox.classList.add('hidden');
        }

        showView('ticket');
        viewTicket.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }

      // Download clean PNG pass
      document.getElementById('btn-download-card').addEventListener('click', () => {
        if (!currentParticipant) return;
        const p = currentParticipant;
        const out = document.createElement('canvas');
        out.width = 900;
        out.height = 520;
        const ctx = out.getContext('2d');

        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, out.width, out.height);

        ctx.strokeStyle = '#E7E5E4';
        ctx.lineWidth = 4;
        ctx.strokeRect(12, 12, out.width - 24, out.height - 24);

        ctx.fillStyle = '#065F46';
        ctx.fillRect(12, 12, out.width - 24, 8);

        const logoEl = document.getElementById('tk-logo-img');
        let textX = 44;
        if (logoEl && logoEl.complete && logoEl.naturalWidth > 0) {
          const logoH = 74;
          const logoW = Math.round((logoEl.naturalWidth / logoEl.naturalHeight) * logoH);
          ctx.drawImage(logoEl, 44, 42, logoW, logoH);
          textX = 44 + logoW + 18;
        }

        ctx.fillStyle = '#065F46';
        ctx.font = 'bold 13px sans-serif';
        ctx.fillText('BUKTI PENDAFTARAN PESERTA', textX, 58);

        ctx.fillStyle = '#18181B';
        ctx.font = 'bold 24px sans-serif';
        ctx.fillText('Dauroh Kitab Syaikh Dr. Amin Al Anshori', textX, 88);

        ctx.fillStyle = '#52525B';
        ctx.font = '14px sans-serif';
        ctx.fillText('Pondok Pesantren Imam Syafii Brebes', textX, 112);

        ctx.strokeStyle = '#D6D3D1';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(632, 46, 224, 42);
        ctx.fillStyle = '#18181B';
        ctx.font = 'bold 17px monospace';
        ctx.textAlign = 'center';
        ctx.fillText(p.reg_code, 744, 73);
        ctx.textAlign = 'left';

        ctx.fillStyle = '#E7E5E4';
        ctx.fillRect(44, 136, out.width - 88, 1);

        const details = [
          ['Nama Lengkap', p.nama_lengkap],
          ['Nomor WA Aktif', p.no_wa],
          ['Tempat Mengajar', p.tempat_mengajar],
          ['Nama Pesantren', p.nama_pesantren],
          ['Nama Yayasan', p.nama_yayasan],
        ];

        let y = 178;
        details.forEach(([lbl, val]) => {
          ctx.fillStyle = '#71717A';
          ctx.font = '600 13px sans-serif';
          ctx.fillText(lbl, 44, y);
          ctx.fillStyle = '#18181B';
          ctx.font = 'bold 18px sans-serif';
          const text = String(val || '').length > 40 ? String(val).slice(0, 40) + '...' : String(val || '');
          ctx.fillText(text, 44, y + 23);
          y += 62;
        });

        const qrSrc = document.getElementById('tk-qr-canvas');
        ctx.strokeStyle = '#E7E5E4';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(616, 166, 240, 290);
        ctx.drawImage(qrSrc, 638, 184, 196, 196);

        ctx.fillStyle = '#18181B';
        ctx.font = 'bold 14px monospace';
        ctx.textAlign = 'center';
        ctx.fillText(p.reg_code, 736, 412);
        ctx.fillStyle = '#71717A';
        ctx.font = '12px sans-serif';
        ctx.fillText('Scan saat registrasi kedatangan', 736, 436);

        const link = document.createElement('a');
        link.download = 'kartu-dauroh-' + p.reg_code + '.png';
        link.href = out.toDataURL('image/png');
        link.click();
        window.DaurohAlert.toast('success', 'Kartu QR berhasil diunduh');
      });

      document.getElementById('btn-print-card').addEventListener('click', () => window.print());
      document.getElementById('btn-back-to-form').addEventListener('click', () => showView('form'));

      // Registration submit
      const regForm = document.getElementById('registration-form');
      if (regForm) {
        const alertEl = document.getElementById('form-alert');
        const submitBtn = document.getElementById('btn-submit');

        function clearErrors() {
          alertEl.classList.add('hidden');
          alertEl.textContent = '';
          regForm.querySelectorAll('[data-error-for]').forEach((el) => {
            el.classList.add('hidden');
            el.textContent = '';
          });
          regForm.querySelectorAll('[data-confirm-box]').forEach((box) => {
            box.classList.remove('border-red-400', 'bg-red-50/50');
            box.classList.add('border-stone-200');
          });
        }

        function showFieldErrors(errors) {
          Object.keys(errors || {}).forEach((key) => {
            const el = regForm.querySelector('[data-error-for="' + key + '"]');
            if (el) {
              el.textContent = errors[key];
              el.classList.remove('hidden');
            }
          });
        }

        const confirmNames = ['konfirmasi_bahasa', 'konfirmasi_selesai', 'konfirmasi_disiplin'];
        const personalConfirmName = 'konfirmasi_izin_pribadi';
        const typeInstitution = document.getElementById('registration_type_institution');
        const typePersonal = document.getElementById('registration_type_personal');
        const institutionFields = document.getElementById('institution-fields');
        const personalConfirmation = document.getElementById('personal-confirmation');
        const waGroupLink = document.getElementById('registration-wa-group-link');
        const waGroupJoined = document.getElementById('wa_group_joined');
        let waGroupOpened = false;
        if (waGroupLink && waGroupJoined) {
          waGroupLink.addEventListener('click', () => {
            waGroupOpened = true;
            waGroupJoined.disabled = false;
            document.getElementById('wa-group-instruction').textContent = 'Jika sudah bergabung di grup, centang pernyataan di atas.';
          });
        }
        if (waGroupJoined) {
          waGroupJoined.addEventListener('change', () => {
            if (waGroupJoined.checked) {
              const err = regForm.querySelector('[data-error-for="wa_group_joined"]');
              if (err) { err.classList.add('hidden'); err.textContent = ''; }
            }
          });
        }

        function selectedRegistrationType() {
          return typePersonal && typePersonal.checked ? 'pribadi' : 'utusan_lembaga';
        }

        function updateRegistrationTypeUI() {
          const personal = selectedRegistrationType() === 'pribadi';
          institutionFields.classList.remove('hidden');
          personalConfirmation.classList.toggle('hidden', !personal);
          ['tempat_mengajar', 'nama_yayasan'].forEach((name) => {
            const field = regForm.elements[name];
            if (field) field.required = true;
          });
          document.getElementById('registration-type-institution-box').className = 'flex items-start gap-3 p-4 rounded-lg border-2 cursor-pointer ' + (personal ? 'border-stone-200 hover:bg-stone-50' : 'border-emerald-700 bg-emerald-50/60');
          document.getElementById('registration-type-personal-box').className = 'flex items-start gap-3 p-4 rounded-lg border-2 cursor-pointer ' + (personal ? 'border-emerald-700 bg-emerald-50/60' : 'border-stone-200 hover:bg-stone-50');
          if (!personal) regForm.elements[personalConfirmName].checked = false;
        }

        [typeInstitution, typePersonal].forEach((radio) => radio.addEventListener('change', updateRegistrationTypeUI));
        updateRegistrationTypeUI();
        [ ...confirmNames, personalConfirmName ].forEach((name) => {
          const cb = regForm.elements[name];
          if (cb) {
            cb.addEventListener('change', () => {
              const box = regForm.querySelector('[data-confirm-box="' + name + '"]');
              if (cb.checked && box) {
                box.classList.remove('border-red-400', 'bg-red-50/50');
                box.classList.add('border-stone-200');
              }
              const allChecked = confirmNames.every((n) => regForm.elements[n] && regForm.elements[n].checked)
                && (selectedRegistrationType() !== 'pribadi' || regForm.elements[personalConfirmName].checked);
              if (allChecked) {
                const errEl = regForm.querySelector('[data-error-for="konfirmasi"]');
                if (errEl) {
                  errEl.classList.add('hidden');
                  errEl.textContent = '';
                }
              }
            });
          }
        });

        regForm.addEventListener('submit', async (ev) => {
          ev.preventDefault();
          clearErrors();

          const missingConfirms = confirmNames.filter((n) => !regForm.elements[n] || !regForm.elements[n].checked);
          if (missingConfirms.length > 0) {
            missingConfirms.forEach((n) => {
              const box = regForm.querySelector('[data-confirm-box="' + n + '"]');
              if (box) {
                box.classList.remove('border-stone-200');
                box.classList.add('border-red-400', 'bg-red-50/50');
              }
            });
            showFieldErrors({ konfirmasi: 'Ketiga pernyataan konfirmasi wajib dicentang dan tidak boleh dikosongkan.' });
            alertEl.className = 'mb-6 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            alertEl.textContent = 'Mohon centang seluruh pernyataan pada bagian 2. Konfirmasi terlebih dahulu.';
            alertEl.classList.remove('hidden');
            window.DaurohAlert.warning('Konfirmasi Wajib Dicentang', 'Mohon centang ketiga pernyataan pada bagian 2. Konfirmasi terlebih dahulu.');
            const firstMissing = regForm.elements[missingConfirms[0]];
            if (firstMissing) {
              firstMissing.focus();
              firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
          }

          const registrationType = selectedRegistrationType();
          if (registrationType === 'pribadi' && !regForm.elements[personalConfirmName].checked) {
            const box = regForm.querySelector('[data-confirm-box="' + personalConfirmName + '"]');
            if (box) {
              box.classList.remove('border-stone-200');
              box.classList.add('border-red-400', 'bg-red-50/50');
            }
            showFieldErrors({ konfirmasi_pribadi: 'Persetujuan izin secara pribadi wajib dicentang.' });
            alertEl.className = 'mb-6 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            alertEl.textContent = 'Mohon nyatakan bahwa Anda telah memperoleh izin secara pribadi dari lembaga terkait.';
            alertEl.classList.remove('hidden');
            window.DaurohAlert.warning('Konfirmasi Izin Wajib', 'Centang persetujuan izin pribadi sebelum melanjutkan pendaftaran.');
            regForm.elements[personalConfirmName].focus();
            return;
          }

          if (!regForm.tempat_mengajar.value.trim() || !regForm.nama_yayasan.value.trim()) {
            const errors = {};
            if (!regForm.tempat_mengajar.value.trim()) errors.tempat_mengajar = 'Mengajar di Sekolah wajib diisi.';
            if (!regForm.nama_yayasan.value.trim()) errors.nama_yayasan = 'Nama Yayasan wajib diisi.';
            showFieldErrors(errors);
            alertEl.className = 'mb-6 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            alertEl.textContent = 'Mengajar di Sekolah dan Nama Yayasan wajib diisi untuk semua jenis pendaftaran.';
            alertEl.classList.remove('hidden');
            window.DaurohAlert.warning('Data Belum Lengkap', alertEl.textContent);
            const first = !regForm.tempat_mengajar.value.trim() ? regForm.tempat_mengajar : regForm.nama_yayasan;
            first.focus(); first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
          }

          if (!waGroupOpened || !waGroupJoined || !waGroupJoined.checked) {
            showFieldErrors({ wa_group_joined: 'Buka tautan grup WhatsApp, bergabung, lalu centang konfirmasi.' });
            alertEl.className = 'mb-6 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            alertEl.textContent = 'Anda wajib bergabung ke grup WhatsApp peserta sebelum mengirim pendaftaran.';
            alertEl.classList.remove('hidden');
            window.DaurohAlert.warning('Wajib Gabung Grup WhatsApp', alertEl.textContent);
            document.getElementById('wa-group-instruction').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
          }

          const payload = {
            registration_type: registrationType,
            nama_lengkap: regForm.nama_lengkap.value.trim(),
            alamat_lengkap: regForm.alamat_lengkap.value.trim(),
            no_wa: regForm.no_wa.value.trim(),
            tempat_mengajar: regForm.tempat_mengajar.value.trim(),
            nama_yayasan: regForm.nama_yayasan.value.trim(),
            konfirmasi_bahasa: regForm.konfirmasi_bahasa.checked ? 1 : 0,
            konfirmasi_selesai: regForm.konfirmasi_selesai.checked ? 1 : 0,
            konfirmasi_disiplin: regForm.konfirmasi_disiplin.checked ? 1 : 0,
            konfirmasi_izin_pribadi: registrationType === 'pribadi' && regForm.elements[personalConfirmName].checked ? 1 : 0,
            wa_group_joined: waGroupJoined.checked ? 1 : 0,
          };

          submitBtn.disabled = true;
          submitBtn.textContent = 'Menyimpan pendaftaran...';

          try {
            const res = await fetch('api.php?action=register', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(payload),
            });
            const data = await res.json();

            if (!res.ok || !data.ok) {
              const errMsg = data.message || 'Gagal mengirim pendaftaran. Periksa kembali isian Anda.';
              alertEl.className = 'mb-6 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
              alertEl.textContent = errMsg;
              alertEl.classList.remove('hidden');
              if (data.errors) showFieldErrors(data.errors);
              if (data.stats) updateSeatStrip(data.stats);
              window.DaurohAlert.error('Pendaftaran Belum Berhasil', errMsg);
              alertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
              return;
            }

            if (data.stats) updateSeatStrip(data.stats);
            regForm.reset();
            updateRegistrationTypeUI();
            renderTicket(
              data.participant,
              'Pendaftaran berhasil disimpan. Wajib gabung grup WhatsApp di bawah ini, lalu simpan kartu QR Code untuk registrasi kedatangan.',
              data.stats ? data.stats.admin_wa : ADMIN_WA,
              data.stats ? data.stats.admin_wa_2 : ADMIN_WA_2,
              data.stats ? data.stats.wa_group_url : WA_GROUP_URL
            );
            window.DaurohAlert.success(
              'Pendaftaran Berhasil',
              'Kode Registrasi Anda: ' + data.participant.reg_code + '. Silakan segera gabung grup WhatsApp peserta dan simpan kartu QR Code Anda.'
            );
          } catch (err) {
            const netMsg = 'Koneksi ke server gagal. Periksa jaringan Anda lalu coba lagi.';
            alertEl.className = 'mb-6 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            alertEl.textContent = netMsg;
            alertEl.classList.remove('hidden');
            window.DaurohAlert.error('Gangguan Koneksi', netMsg);
          } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Kirim Pendaftaran & Buat QR Code';
          }
        });
      }

      // Lookup submit
      const lookupForm = document.getElementById('lookup-form');
      const lookupAlert = document.getElementById('lookup-alert');
      const lookupBtn = document.getElementById('btn-lookup');

      lookupForm.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        lookupAlert.classList.add('hidden');
        const q = document.getElementById('lookup_q').value.trim();
        if (!q) {
          const msg = 'Masukkan Kode Registrasi atau Nomor WhatsApp Anda.';
          lookupAlert.className = 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
          lookupAlert.textContent = msg;
          lookupAlert.classList.remove('hidden');
          window.DaurohAlert.warning('Data Pencarian Kosong', msg);
          return;
        }

        lookupBtn.disabled = true;
        lookupBtn.textContent = 'Mencari...';

        try {
          const res = await fetch('api.php?action=lookup&q=' + encodeURIComponent(q));
          const data = await res.json();
          if (!res.ok || !data.ok) {
            const msg = data.message || 'Data pendaftaran tidak ditemukan.';
            lookupAlert.className = 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
            lookupAlert.textContent = msg;
            lookupAlert.classList.remove('hidden');
            window.DaurohAlert.error('Data Tidak Ditemukan', msg);
            return;
          }

          renderTicket(
            data.participant,
            'Data pendaftaran ditemukan. Pastikan Anda sudah bergabung di grup WhatsApp peserta dan tunjukkan QR Code saat kedatangan.',
            data.stats ? data.stats.admin_wa : ADMIN_WA,
            data.stats ? data.stats.admin_wa_2 : ADMIN_WA_2,
            data.stats ? data.stats.wa_group_url : WA_GROUP_URL
          );
          window.DaurohAlert.toast('success', 'Kartu peserta ditemukan');
        } catch (err) {
          const msg = 'Gagal menghubungi server. Coba beberapa saat lagi.';
          lookupAlert.className = 'mb-4 px-4 py-3 rounded-lg text-sm border bg-red-50 text-red-800 border-red-200';
          lookupAlert.textContent = msg;
          lookupAlert.classList.remove('hidden');
          window.DaurohAlert.error('Gangguan Koneksi', msg);
        } finally {
          lookupBtn.disabled = false;
          lookupBtn.textContent = 'Cari Kartu';
        }
      });
    })();
  </script>
</body>
</html>
