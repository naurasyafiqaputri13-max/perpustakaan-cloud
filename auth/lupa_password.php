<?php
$status = $_GET['status'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" name="viewport"/>
  <meta content="mobile_blank" name="shell-type"/>
  <title>Atur Ulang Kata Sandi - Perpustakaan Digital</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            "on-tertiary-container": "#0b9ea4",
            "on-primary-fixed": "#011d35",
            "outline-variant": "#c3c6ce",
            "outline": "#74777e",
            "inverse-on-surface": "#eaf1ff",
            "surface-tint": "#49607c",
            "surface-dim": "#cbdbf5",
            "tertiary-container": "#002d2f",
            "surface-container-low": "#eff4ff",
            "on-secondary-fixed": "#001f29",
            "primary-fixed": "#d1e4ff",
            "error": "#ba1a1a",
            "secondary-container": "#7bdbff",
            "on-secondary": "#ffffff",
            "surface": "#f8f9ff",
            "on-tertiary-fixed-variant": "#004f52",
            "on-tertiary-container": "#0b9ea4",
            "on-error": "#ffffff",
            "on-surface-variant": "#43474d",
            "on-tertiary": "#ffffff",
            "on-primary": "#ffffff",
            "on-background": "#0b1c30",
            "on-primary-fixed-variant": "#314863",
            "background": "#f8f9ff",
            "surface-container-lowest": "#ffffff",
            "surface-container-highest": "#d3e4fe",
            "on-error-container": "#93000a",
            "on-surface": "#0b1c30",
            "on-secondary-container": "#006078",
            "primary": "#001428",
            "primary-fixed-dim": "#b0c9e8",
            "primary-container": "#0f2942",
            "tertiary-fixed": "#82f4fa",
            "on-background": "#0b1c30",
            "on-tertiary-fixed-variant": "#004f52",
            "secondary": "#006781",
            "error-container": "#ffdad6",
            "surface": "#f8f9ff"
          },
          borderRadius: {
            "DEFAULT": "0.25rem",
            "lg": "0.5rem",
            "xl": "0.75rem",
            "full": "9999px"
          },
          spacing: {
            "space-sm": "0.5rem",
            "gutter": "1rem",
            "space-xl": "1.5rem",
            "margin": "1rem",
            "space-xs": "0.25rem",
            "space-lg": "1rem",
            "space-md": "0.75rem"
          },
          fontFamily: {
            "headline-md": ["Plus Jakarta Sans"],
            "label-md": ["Plus Jakarta Sans"],
            "body-sm": ["Plus Jakarta Sans"],
            "headline-lg": ["Plus Jakarta Sans"],
            "label-sm": ["Plus Jakarta Sans"],
            "body-lg": ["Plus Jakarta Sans"],
            "label-lg": ["Plus Jakarta Sans"],
            "body-md": ["Plus Jakarta Sans"],
            "headline-xl": ["Plus Jakarta Sans"]
          },
          fontSize: {
            "headline-md": ["18px", { lineHeight: "26px", fontWeight: "600" }],
            "label-md": ["12px", { lineHeight: "16px", fontWeight: "600" }],
            "body-sm": ["12px", { lineHeight: "18px", fontWeight: "400" }],
            "headline-lg": ["22px", { lineHeight: "30px", fontWeight: "700" }],
            "label-sm": ["11px", { lineHeight: "14px", letterSpacing: "0.025em", fontWeight: "700" }],
            "body-lg": ["16px", { lineHeight: "24px", fontWeight: "400" }],
            "label-lg": ["14px", { lineHeight: "20px", fontWeight: "600" }],
            "body-md": ["14px", { lineHeight: "20px", fontWeight: "400" }],
            "headline-xl": ["30px", { lineHeight: "38px", fontWeight: "700" }]
          }
        }
      }
    };
  </script>
  <style>
    @layer base {
      html, body { width: 100vw; margin: 0; padding: 0; }
      body { overscroll-behavior: none; min-height: max(884px, 100dvh); }
      .pb-safe { padding-bottom: env(safe-area-inset-bottom, 0px); }
      .pt-safe { padding-top: env(safe-area-inset-top, 0px); }
      main > :first-child { margin-top: 0 !important; }
      main > :last-child { margin-bottom: 0 !important; }
    }
    ::-webkit-scrollbar { display: none; }
  </style>
</head>
<body class="bg-surface font-body-md text-on-surface flex flex-col min-h-screen">
  <header class="fixed top-0 w-full z-50 bg-surface/85 backdrop-blur-xl pt-safe shadow-[0_1px_8px_rgba(0,0,0,0.03)]">
    <div class="h-16 px-margin flex items-center justify-between border-b border-surface-container-high/60">
      <div class="flex items-center gap-space-sm">
        <img src="../logo.png" alt="Logo Perpustakaan Digital" class="h-8 w-auto object-contain" onerror="this.style.display='none'"/>
        <div class="flex flex-col">
          <span class="font-headline-md text-headline-md text-on-surface leading-tight font-bold">Perpustakaan Digital</span>
          <span class="font-label-sm text-label-sm text-secondary uppercase tracking-wider">Universitas Terpadu</span>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#D1FAE5] text-[#065F46]">
          <span class="w-1.5 h-1.5 rounded-full bg-[#065F46] animate-pulse"></span>Sistem Sirkulasi Akademik Aktif
        </span>
        <button aria-label="Bantuan Akun" class="w-10 h-10 flex items-center justify-center rounded-full text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-colors" type="button">
          <span class="material-symbols-outlined text-[20px]">help_outline</span>
        </button>
      </div>
    </div>
  </header>

  <main class="flex flex-col relative w-full pt-16 pb-safe bg-surface min-h-screen flex-1">
    <div class="flex flex-col w-full px-margin pb-space-xl max-w-2xl mx-auto">
      <div class="flex items-center justify-between py-space-md">
        <a class="inline-flex items-center gap-1.5 text-on-surface-variant hover:text-on-surface transition-colors py-1 px-2 -ml-2 rounded-lg hover:bg-surface-container-low" href="../index.php">
          <span class="material-symbols-outlined text-[20px]">arrow_back</span>
          <span class="font-label-lg text-label-lg">Login</span>
        </a>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-low text-secondary font-label-sm text-label-sm shadow-sm" id="recovery-badge">
          <span class="w-1.5 h-1.5 rounded-full bg-secondary animate-pulse"></span>
          <span>Konfirmasi Lupa Kata Sandi</span>
        </div>
      </div>

      <div class="w-full bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col mt-space-xs gap-space-lg">
        <div class="flex flex-col items-center text-center">
          <img src="../logo.png" alt="Logo Perpustakaan Digital" class="h-16 w-auto object-contain mb-space-md"/>
          <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Lupa & Atur Ulang Kata Sandi</h1>
          <p class="font-body-md text-body-md text-on-surface-variant mt-1 px-1">
            Konfirmasi identitas akun dan permintaan lupa kata sandi Anda terlebih dahulu sebelum membuat kata sandi baru.
          </p>
        </div>

        <section class="bg-surface-container-low rounded-xl p-space-md flex flex-col gap-space-md border border-surface-container-high/70" id="step-confirm-forgot">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary text-label-sm font-label-sm flex items-center justify-center">1</span>
              <h2 class="font-label-lg text-label-lg text-on-surface">Konfirmasi Lupa Kata Sandi</h2>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-secondary-container font-label-sm text-[10px]" id="confirm-status-pill">
              Menunggu Konfirmasi
            </span>
          </div>

          <div class="flex flex-col gap-1.5">
            <label class="font-label-md text-label-md text-on-surface" for="recovery_identity">
              NIM / NIP atau Email Terdaftar <span class="text-error">*</span>
            </label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">badge</span>
              <input class="w-full bg-surface-container-lowest rounded-lg pl-10 pr-3.5 py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:shadow-md transition-all" id="recovery_identity" name="recovery_identity" placeholder="Contoh: 2110512044 atau nama@kampus.ac.id" type="text"/>
            </div>
          </div>

          <label class="flex items-start gap-space-sm p-2.5 rounded-lg bg-surface-container-lowest/80 cursor-pointer select-none">
            <input class="mt-0.5 w-4 h-4 rounded accent-[#0f2942] cursor-pointer" id="confirm_forgot_checkbox" name="confirm_forgot" required="" type="checkbox" value="1"/>
            <span class="font-body-sm text-body-sm text-on-surface-variant leading-normal">
              Saya mengonfirmasi bahwa saya benar-benar lupa kata sandi akun perpustakaan ini dan mengajukan penggantian kata sandi baru secara mandiri.
            </span>
          </label>

          <button class="w-full h-10 bg-secondary text-on-secondary hover:opacity-95 font-label-lg text-label-lg rounded-lg shadow-xs flex items-center justify-center gap-2 transition-all" id="btn-confirm-forgot" type="button">
            <span class="material-symbols-outlined text-[18px]">verified_user</span>
            <span>Konfirmasi Lupa Kata Sandi</span>
          </button>
        </section>

        <div class="bg-surface-container-low rounded-lg p-space-md flex items-center gap-space-md shadow-sm">
          <div class="w-10 h-10 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0 shadow-sm">
            <span class="material-symbols-outlined text-[20px]">account_circle</span>
          </div>
          <div class="flex flex-col min-w-0 flex-1">
            <div class="flex items-center justify-between gap-1">
              <span class="font-label-lg text-label-lg text-on-surface truncate" id="preview-account-name">Akun Perpustakaan</span>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-surface-container-high text-on-secondary-container font-label-sm text-[10px]" id="preview-account-badge">
                <span class="material-symbols-outlined text-[12px]">schedule</span>
                <span>Belum Dikonfirmasi</span>
              </span>
            </div>
            <span class="font-body-sm text-body-sm text-on-surface-variant truncate" id="preview-account-meta">Lengkapi konfirmasi lupa kata sandi di atas</span>
          </div>
        </div>

        <div class="<?php echo $status === 'success' ? 'flex' : 'hidden'; ?> items-start gap-space-sm p-space-md rounded-lg bg-surface-container text-secondary shadow-sm" id="php-alert-success">
          <span class="material-symbols-outlined text-[20px] text-secondary shrink-0">check_circle</span>
          <p class="font-body-sm text-body-sm text-on-surface" id="success-message">
            <?php echo htmlspecialchars($status === 'success' ? 'Kata sandi berhasil diperbarui. Silakan masuk ke sistem.' : 'Konfirmasi lupa kata sandi berhasil. Silakan isi kata sandi baru Anda.', ENT_QUOTES, 'UTF-8'); ?>
          </p>
        </div>

        <div class="<?php echo $error !== '' ? 'flex' : 'hidden'; ?> items-start gap-space-sm p-space-md rounded-lg bg-error-container text-on-error-container shadow-sm" id="php-alert-error">
          <span class="material-symbols-outlined text-[20px] shrink-0">error</span>
          <p class="font-body-sm text-body-sm" id="error-message">
            <?php echo htmlspecialchars($error !== '' ? $error : 'Harap konfirmasi permintaan lupa kata sandi terlebih dahulu.', ENT_QUOTES, 'UTF-8'); ?>
          </p>
        </div>

        <form action="reset_password_process.php" class="flex flex-col gap-space-lg" id="form-reset" method="POST">
          <input id="hidden-identity" name="identity" type="hidden" value=""/>
          <input id="hidden-confirmed" name="forgot_confirmed" type="hidden" value="0"/>

          <div class="flex flex-col gap-1.5">
            <label class="font-label-lg text-label-lg text-on-surface flex items-center justify-between" for="new_password">
              <span>Kata Sandi Baru <span class="text-error">*</span></span>
            </label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">lock</span>
              <input autocomplete="new-password" class="w-full bg-surface rounded-lg pl-10 pr-11 py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest focus:shadow-md transition-all" id="new_password" name="new_password" placeholder="Minimal 8 karakter" required="" type="password"/>
              <button aria-label="Tampilkan kata sandi baru" class="absolute right-2 p-1.5 text-outline hover:text-on-surface rounded-md transition-colors" id="toggle-new-pw" type="button">
                <span class="material-symbols-outlined text-[20px]">visibility</span>
              </button>
            </div>

            <div class="flex flex-col gap-2 mt-1">
              <div class="flex items-center justify-between">
                <span class="font-label-sm text-label-sm text-on-surface-variant">Kekuatan Sandi:</span>
                <span class="font-label-sm text-label-sm text-outline" id="strength-label">Belum terisi</span>
              </div>
              <div class="grid grid-cols-3 gap-1.5 h-1.5 w-full">
                <div class="h-full rounded-full bg-surface-container transition-all" id="bar-1"></div>
                <div class="h-full rounded-full bg-surface-container transition-all" id="bar-2"></div>
                <div class="h-full rounded-full bg-surface-container transition-all" id="bar-3"></div>
              </div>
              <div class="flex flex-col gap-1 mt-1 text-on-surface-variant">
                <div class="flex items-center gap-2 text-outline" id="rule-length">
                  <span class="material-symbols-outlined text-[16px]">radio_button_unchecked</span>
                  <span class="font-body-sm text-body-sm">Minimal 8 karakter</span>
                </div>
                <div class="flex items-center gap-2 text-outline" id="rule-casing">
                  <span class="material-symbols-outlined text-[16px]">radio_button_unchecked</span>
                  <span class="font-body-sm text-body-sm">Kombinasi huruf besar (A-Z) & kecil (a-z)</span>
                </div>
                <div class="flex items-center gap-2 text-outline" id="rule-number">
                  <span class="material-symbols-outlined text-[16px]">radio_button_unchecked</span>
                  <span class="font-body-sm text-body-sm">Mengandung angka (0-9) atau simbol</span>
                </div>
              </div>
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label class="font-label-lg text-label-lg text-on-surface" for="confirm_password">
              Konfirmasi Kata Sandi Baru <span class="text-error">*</span>
            </label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">sync_saved_locally</span>
              <input autocomplete="new-password" class="w-full bg-surface rounded-lg pl-10 pr-11 py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest focus:shadow-md transition-all" id="confirm_password" name="confirm_password" placeholder="Ulangi kata sandi baru" required="" type="password"/>
              <button aria-label="Tampilkan konfirmasi kata sandi" class="absolute right-2 p-1.5 text-outline hover:text-on-surface rounded-md transition-colors" id="toggle-confirm-pw" type="button">
                <span class="material-symbols-outlined text-[20px]">visibility</span>
              </button>
            </div>
            <div class="hidden items-center gap-1 text-secondary mt-0.5" id="match-status">
              <span class="material-symbols-outlined text-[16px]">check_circle</span>
              <span class="font-body-sm text-body-sm">Kata sandi cocok</span>
            </div>
          </div>

          <label class="flex items-start gap-space-sm p-space-sm rounded-lg hover:bg-surface cursor-pointer select-none">
            <input checked="" class="mt-1 w-4 h-4 rounded text-primary-container focus:ring-0 cursor-pointer accent-[#0f2942]" name="logout_all_devices" type="checkbox" value="1"/>
            <div class="flex flex-col">
              <span class="font-label-md text-label-md text-on-surface leading-tight">Keluarkan dari semua perangkat lain</span>
              <span class="font-body-sm text-body-sm text-on-surface-variant leading-normal mt-0.5">Disarankan untuk melindungi akun dari akses tidak sah di komputer umum/kampus.</span>
            </div>
          </label>

          <div class="flex flex-col gap-space-sm mt-space-xs">
            <button class="w-full h-11 bg-primary-container text-on-primary hover:opacity-95 active:scale-[0.99] font-label-lg text-label-lg rounded-lg shadow-sm flex items-center justify-center gap-2 transition-all" id="btn-submit" type="submit">
              <span>Simpan & Masuk ke Sistem</span>
              <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
            <a class="w-full h-10 bg-transparent text-secondary hover:bg-surface-container-low rounded-lg font-label-lg text-label-lg flex items-center justify-center transition-colors text-center" href="../index.php">
              Batal dan Kembali ke Login
            </a>
          </div>
        </form>
      </div>

      <div class="w-full mt-space-md p-space-md bg-surface-container-low rounded-xl flex items-start gap-space-md shadow-sm">
        <div class="w-8 h-8 rounded-lg bg-surface-container-high flex items-center justify-center text-secondary shrink-0 shadow-sm">
          <span class="material-symbols-outlined text-[18px]">lock_reset</span>
        </div>
        <div class="flex flex-col">
          <span class="font-label-md text-label-md text-on-surface">Tips Keamanan Akun Perpustakaan</span>
          <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5 leading-relaxed">
            Gunakan kata sandi unik yang tidak sama dengan portal akademik lainnya. Jika Anda tidak mengajukan pemulihan ini, segera hubungi Helpdesk UPT Perpustakaan.
          </p>
        </div>
      </div>
    </div>

    <script>
      (function() {
        const identityInput = document.getElementById('recovery_identity');
        const confirmCheckbox = document.getElementById('confirm_forgot_checkbox');
        const btnConfirmForgot = document.getElementById('btn-confirm-forgot');
        const confirmStatusPill = document.getElementById('confirm-status-pill');
        const previewBadge = document.getElementById('preview-account-badge');
        const previewMeta = document.getElementById('preview-account-meta');
        const hiddenIdentity = document.getElementById('hidden-identity');
        const hiddenConfirmed = document.getElementById('hidden-confirmed');

        const alertSuccess = document.getElementById('php-alert-success');
        const successMessage = document.getElementById('success-message');
        const alertError = document.getElementById('php-alert-error');
        const errorMessage = document.getElementById('error-message');

        const formReset = document.getElementById('form-reset');
        const pwInput = document.getElementById('new_password');
        const confirmInput = document.getElementById('confirm_password');
        const toggleNew = document.getElementById('toggle-new-pw');
        const toggleConfirm = document.getElementById('toggle-confirm-pw');
        const bar1 = document.getElementById('bar-1');
        const bar2 = document.getElementById('bar-2');
        const bar3 = document.getElementById('bar-3');
        const strengthLabel = document.getElementById('strength-label');
        const ruleLength = document.getElementById('rule-length');
        const ruleCasing = document.getElementById('rule-casing');
        const ruleNumber = document.getElementById('rule-number');
        const matchStatus = document.getElementById('match-status');

        function showError(msg) {
          alertSuccess.classList.add('hidden');
          alertSuccess.classList.remove('flex');
          errorMessage.textContent = msg;
          alertError.classList.remove('hidden');
          alertError.classList.add('flex');
        }

        function showSuccess(msg) {
          alertError.classList.add('hidden');
          alertError.classList.remove('flex');
          successMessage.textContent = msg;
          alertSuccess.classList.remove('hidden');
          alertSuccess.classList.add('flex');
        }

        if (btnConfirmForgot) {
          btnConfirmForgot.addEventListener('click', function() {
            const identityVal = identityInput ? identityInput.value.trim() : '';
            const isChecked = confirmCheckbox ? confirmCheckbox.checked : false;

            if (!identityVal) {
              showError('Masukkan NIM/NIP atau email akun yang lupa kata sandinya terlebih dahulu.');
              if (identityInput) identityInput.focus();
              return;
            }

            if (!isChecked) {
              showError('Centang kotak persetujuan konfirmasi lupa kata sandi terlebih dahulu.');
              if (confirmCheckbox) confirmCheckbox.focus();
              return;
            }

            hiddenIdentity.value = identityVal;
            hiddenConfirmed.value = '1';

            confirmStatusPill.textContent = 'Terkonfirmasi';
            confirmStatusPill.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-[10px]';

            previewBadge.innerHTML = '<span class="material-symbols-outlined text-[12px]">verified</span><span>Terkonfirmasi</span>';
            previewMeta.textContent = 'Identitas terkonfirmasi: ' + identityVal;

            showSuccess('Permintaan lupa kata sandi untuk "' + identityVal + '" telah dikonfirmasi. Silakan masukkan kata sandi baru.');
          });
        }

        function toggleVisibility(inputEl, btnEl) {
          const isPassword = inputEl.type === 'password';
          inputEl.type = isPassword ? 'text' : 'password';
          const icon = btnEl.querySelector('.material-symbols-outlined');
          if (icon) {
            icon.textContent = isPassword ? 'visibility_off' : 'visibility';
          }
        }

        if (toggleNew && pwInput) {
          toggleNew.addEventListener('click', function() {
            toggleVisibility(pwInput, toggleNew);
          });
        }

        if (toggleConfirm && confirmInput) {
          toggleConfirm.addEventListener('click', function() {
            toggleVisibility(confirmInput, toggleConfirm);
          });
        }

        function updateRule(elem, isPassed) {
          const icon = elem.querySelector('.material-symbols-outlined');
          if (isPassed) {
            elem.classList.remove('text-outline');
            elem.classList.add('text-secondary');
            if (icon) icon.textContent = 'check_circle';
          } else {
            elem.classList.remove('text-secondary');
            elem.classList.add('text-outline');
            if (icon) icon.textContent = 'radio_button_unchecked';
          }
        }

        function evaluateStrength(value) {
          let score = 0;
          const passLength = value.length >= 8;
          const passCasing = /[A-Z]/.test(value) && /[a-z]/.test(value);
          const passNumber = /[0-9]/.test(value) || /[^A-Za-z0-9]/.test(value);

          updateRule(ruleLength, passLength);
          updateRule(ruleCasing, passCasing);
          updateRule(ruleNumber, passNumber);

          if (passLength) score++;
          if (passCasing) score++;
          if (passNumber) score++;

          bar1.className = 'h-full rounded-full transition-all bg-surface-container';
          bar2.className = 'h-full rounded-full transition-all bg-surface-container';
          bar3.className = 'h-full rounded-full transition-all bg-surface-container';

          if (value.length === 0) {
            strengthLabel.textContent = 'Belum terisi';
            strengthLabel.className = 'font-label-sm text-label-sm text-outline';
            return;
          }

          if (score === 1) {
            bar1.classList.remove('bg-surface-container');
            bar1.classList.add('bg-error');
            strengthLabel.textContent = 'Lemah';
            strengthLabel.className = 'font-label-sm text-label-sm text-error';
          } else if (score === 2) {
            bar1.classList.remove('bg-surface-container');
            bar1.classList.add('bg-secondary-fixed-dim');
            bar2.classList.remove('bg-surface-container');
            bar2.classList.add('bg-secondary-fixed-dim');
            strengthLabel.textContent = 'Sedang';
            strengthLabel.className = 'font-label-sm text-label-sm text-secondary';
          } else if (score === 3) {
            bar1.classList.remove('bg-surface-container');
            bar1.classList.add('bg-secondary');
            bar2.classList.remove('bg-surface-container');
            bar2.classList.add('bg-secondary');
            bar3.classList.remove('bg-surface-container');
            bar3.classList.add('bg-secondary');
            strengthLabel.textContent = 'Sangat Kuat';
            strengthLabel.className = 'font-label-sm text-label-sm text-secondary';
          }
        }

        function checkMatch() {
          if (!confirmInput || !pwInput || !matchStatus) return;
          if (confirmInput.value.length > 0 && confirmInput.value === pwInput.value) {
            matchStatus.classList.remove('hidden');
            matchStatus.classList.add('flex');
          } else {
            matchStatus.classList.remove('flex');
            matchStatus.classList.add('hidden');
          }
        }

        if (pwInput) {
          pwInput.addEventListener('input', function() {
            evaluateStrength(this.value);
            checkMatch();
          });
        }

        if (confirmInput) {
          confirmInput.addEventListener('input', checkMatch);
        }

        if (formReset) {
          formReset.addEventListener('submit', function(e) {
            const identityVal = identityInput ? identityInput.value.trim() : '';
            const isChecked = confirmCheckbox ? confirmCheckbox.checked : false;

            if (!identityVal || !isChecked) {
              e.preventDefault();
              showError('Lengkapi identitas akun dan centang konfirmasi lupa kata sandi sebelum menyimpan kata sandi baru.');
              return;
            }

            hiddenIdentity.value = identityVal;
            hiddenConfirmed.value = '1';

            if (pwInput && pwInput.value.length < 8) {
              e.preventDefault();
              showError('Kata sandi baru minimal harus 8 karakter.');
              return;
            }

            if (pwInput && confirmInput && pwInput.value !== confirmInput.value) {
              e.preventDefault();
              showError('Konfirmasi kata sandi baru tidak cocok.');
              return;
            }
          });
        }
      })();
    </script>
  </main>

  <footer class="w-full py-space-md px-margin text-center bg-surface-container-low">
    <p class="font-label-sm text-label-sm text-on-surface-variant">Sistem Informasi Otomasi Sirkulasi Perpustakaan Kampus © 2025</p>
  </footer>
</body>
</html>