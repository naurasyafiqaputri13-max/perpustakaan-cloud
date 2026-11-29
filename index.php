<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$status = $_GET['status'] ?? '';
$pesanSukses = '';
$pesanError = '';

switch ($status) {
    case 'register_success':
        $pesanSukses = 'Registrasi berhasil. Silakan masuk ke sistem.';
        break;
    case 'logout_success':
        $pesanSukses = 'Anda telah keluar dari sistem.';
        break;
    case 'login_kosong':
        $pesanError = 'NIM/Email dan kata sandi wajib diisi.';
        break;
    case 'email_tidak_valid':
        $pesanError = 'Format email tidak valid.';
        break;
    case 'login_gagal':
        $pesanError = 'NIM/Email atau kata sandi tidak sesuai.';
        break;
    case 'role_tidak_valid':
        $pesanError = 'Role akun tidak valid.';
        break;
    case 'belum_login':
        $pesanError = 'Silakan masuk terlebih dahulu.';
        break;
    case 'sso':
        $pesanError = 'SSO Kampus sedang dalam pengembangan. Gunakan login NIM/Email.';
        break;
    default:
        break;
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"/><meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" name="viewport"/><meta content="mobile_blank" name="shell-type"/><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/><script src="https://cdn.tailwindcss.com"></script><script id="tailwind-config">tailwind.config = { darkMode: "class", theme: { extend: { colors: { "on-tertiary-container": "#0b9ea4", "on-primary-fixed": "#011d35", "outline-variant": "#c3c6ce", "outline": "#74777e", "inverse-on-surface": "#eaf1ff", "surface-tint": "#49607c", "surface-dim": "#cbdbf5", "tertiary-container": "#002d2f", "surface-container-low": "#eff4ff", "on-secondary-fixed": "#001f29", "primary-fixed": "#d1e4ff", "error": "#ba1a1a", "secondary-container": "#7bdbff", "on-secondary": "#ffffff", "on-secondary-fixed-variant": "#004d61", "surface-container-highest": "#d3e4fe", "inverse-primary": "#b0c9e8", "secondary-fixed-dim": "#71d3f6", "tertiary-fixed-dim": "#63d7dd", "surface-bright": "#f8f9ff", "on-error": "#ffffff", "on-surface": "#0b1c30", "on-tertiary-fixed": "#002021", "surface-container-high": "#dce9ff", "on-primary-container": "#7991af", "surface-container-lowest": "#ffffff", "surface-container": "#e5eeff", "tertiary": "#001618", "on-surface-variant": "#43474d", "secondary-fixed": "#b9eaff", "on-error-container": "#93000a", "background": "#f8f9ff", "surface-variant": "#d3e4fe", "on-primary-fixed-variant": "#314863", "inverse-surface": "#213145", "on-tertiary": "#ffffff", "on-primary": "#ffffff", "on-secondary-container": "#006078", "primary": "#001428", "primary-fixed-dim": "#b0c9e8", "primary-container": "#0f2942", "tertiary-fixed": "#82f4fa", "on-background": "#0b1c30", "on-tertiary-fixed-variant": "#004f52", "secondary": "#006781", "error-container": "#ffdad6", "surface": "#f8f9ff" }, borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" }, spacing: { "space-sm": "0.5rem", "gutter": "1rem", "space-xl": "1.5rem", "margin": "1rem", "space-xs": "0.25rem", "space-lg": "1rem", "space-md": "0.75rem" }, fontFamily: { "headline-md": ["Plus Jakarta Sans"], "label-md": ["Plus Jakarta Sans"], "body-sm": ["Plus Jakarta Sans"], "headline-lg": ["Plus Jakarta Sans"], "label-sm": ["Plus Jakarta Sans"], "body-lg": ["Plus Jakarta Sans"], "label-lg": ["Plus Jakarta Sans"], "body-md": ["Plus Jakarta Sans"], "headline-xl": ["Plus Jakarta Sans"] }, fontSize: { "headline-md": ["18px", { lineHeight: "26px", fontWeight: "600" }], "label-md": ["12px", { lineHeight: "16px", fontWeight: "600" }], "body-sm": ["12px", { lineHeight: "18px", fontWeight: "400" }], "headline-lg": ["22px", { lineHeight: "30px", fontWeight: "700" }], "label-sm": ["11px", { lineHeight: "14px", letterSpacing: "0.025em", fontWeight: "700" }], "body-lg": ["16px", { lineHeight: "24px", fontWeight: "400" }], "label-lg": ["14px", { lineHeight: "20px", fontWeight: "600" }], "body-md": ["14px", { lineHeight: "20px", fontWeight: "400" }], "headline-xl": ["30px", { lineHeight: "38px", fontWeight: "700" }] } } } };</script><style>@layer base{html,body{width:100vw;margin:0;padding:0;}body{overscroll-behavior:none;}.pb-safe{padding-bottom:env(safe-area-inset-bottom,0px);}.pt-safe{padding-top:env(safe-area-inset-top,0px);}main>:first-child{margin-top:0!important;}main>:last-child{margin-bottom:0!important;}}::-webkit-scrollbar{display:none;}</style><style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
</head><body class="bg-surface font-body-md text-on-surface flex flex-col min-h-screen"><header class="fixed top-0 w-full z-50 bg-surface/85 backdrop-blur-xl pt-safe shadow-[0_1px_8px_rgba(0,0,0,0.03)]"><div class="h-16 px-margin flex items-center justify-between border-b border-surface-container-high/60"><div class="flex items-center gap-space-sm"><img src="logo.png" alt="Logo Perpustakaan Digital" class="h-8 w-auto object-contain" onerror="this.style.display='none'"/><div class="flex flex-col"><span class="font-headline-md text-headline-md text-on-surface leading-tight font-bold">Perpustakaan Digital</span><span class="font-label-sm text-label-sm text-secondary uppercase tracking-wider">Universitas Terpadu</span></div></div><div class="flex items-center gap-2"><span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#D1FAE5] text-[#065F46]"><span class="w-1.5 h-1.5 rounded-full bg-[#065F46] animate-pulse"></span>Sistem Sirkulasi Akademik Aktif</span><button aria-label="Bantuan Akun" class="w-10 h-10 flex items-center justify-center rounded-full text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-colors"><span class="material-symbols-outlined text-[20px]">help_outline</span></button></div></div></header><main class="flex flex-col relative w-full pt-16 pb-safe bg-surface min-h-screen"><div class="flex flex-col w-full">
<div class="px-margin pt-space-md pb-space-xl flex flex-col gap-space-md w-full max-w-md mx-auto"><div class="flex sm:hidden items-center justify-center"><span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#D1FAE5] text-[#065F46]"><span class="w-1.5 h-1.5 rounded-full bg-[#065F46] animate-pulse"></span>Sistem Sirkulasi Akademik Aktif</span></div><div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm border border-surface-container-high/60 flex flex-col gap-space-md"><div class="text-center flex flex-col items-center gap-1"><img src="logo.png" alt="Logo Perpustakaan Digital" class="h-12 w-auto object-contain mb-1"/><h1 class="font-headline-lg text-[22px] font-bold text-on-surface tracking-tight">Masuk ke Perpustakaan Digital</h1><p class="font-body-sm text-body-sm text-on-surface-variant max-w-xs leading-relaxed">Akses katalog akademik, peminjaman buku, dan riwayat sirkulasi mandiri.</p></div><div class="flex flex-col gap-2" id="authNotificationCluster">
<div class="p-3 rounded-lg bg-surface-container-low border border-surface-container-high flex items-start gap-2.5 text-left text-on-surface"><span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">info</span><div class="flex-1 text-[12px] leading-snug"><span class="font-semibold text-on-surface">Gunakan Akun Terpadu Kampus</span><p class="text-on-surface-variant mt-0.5">Mahasiswa dapat menggunakan NIM resmi dan staf menggunakan email institusi terdaftar.</p></div></div>
<?php if ($pesanSukses !== ''): ?>
<div class="p-3 rounded-lg bg-[#D1FAE5] border border-[#A7F3D0] flex items-center gap-2.5 text-left text-[#065F46]" id="alertSuccess"><span class="material-symbols-outlined text-[18px] shrink-0">check_circle</span><span class="text-[12px] font-medium leading-tight"><?php echo htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8'); ?></span></div>
<?php endif; ?>
<?php if ($pesanError !== ''): ?>
<div class="p-3 rounded-lg bg-error-container/60 border border-error/20 flex items-center gap-2.5 text-left text-on-error-container" id="alertError"><span class="material-symbols-outlined text-[18px] text-error shrink-0">error</span><span class="text-[12px] font-medium leading-tight"><?php echo htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8'); ?></span></div>
<?php endif; ?>
</div><form action="auth/proses_login.php" class="flex flex-col gap-space-md" id="circulationLoginForm" method="POST"><div class="flex flex-col gap-1.5"><label class="font-label-md text-label-md text-on-surface font-semibold flex items-center justify-between" for="identityInput"><span>NIM atau Email Kampus <span class="text-error">*</span></span></label><div class="relative flex items-center"><span class="material-symbols-outlined text-[18px] text-outline absolute left-3 pointer-events-none">badge</span><input autocomplete="username" class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg pl-9 pr-3 py-2.5 border border-surface-container-high focus:border-primary-container focus:bg-surface-container-lowest outline-none transition-colors" id="identityInput" name="identity" placeholder="2110512044 atau ahmad@kampus.ac.id" required="" type="text"/></div></div><div class="flex flex-col gap-1.5"><div class="flex items-center justify-between"><label class="font-label-md text-label-md text-on-surface font-semibold" for="passwordInput">Kata Sandi <span class="text-error">*</span></label><a class="font-label-sm text-secondary hover:underline" href="auth/lupa_password.php">Lupa Kata Sandi?</a></div><div class="relative flex items-center"><span class="material-symbols-outlined text-[18px] text-outline absolute left-3 pointer-events-none">lock</span><input autocomplete="current-password" class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg pl-9 pr-10 py-2.5 border border-surface-container-high focus:border-primary-container focus:bg-surface-container-lowest outline-none transition-colors" id="passwordInput" name="password" placeholder="Masukkan kata sandi Anda" required="" type="password"/><button aria-label="Tampilkan kata sandi" class="absolute right-2.5 p-1 text-on-surface-variant hover:text-on-surface focus:outline-none" id="togglePasswordVisibility" type="button"><span class="material-symbols-outlined text-[18px]" id="eyeIcon">visibility</span></button></div></div><div class="flex items-center justify-between pt-0.5"><label class="flex items-center gap-2 cursor-pointer select-none"><input class="w-4 h-4 rounded text-primary-container accent-primary-container cursor-pointer" id="rememberMe" name="remember" type="checkbox"/><span class="font-label-sm text-on-surface-variant text-[12px]">Ingat saya di perangkat ini</span></label><span class="font-label-sm text-[11px] text-outline flex items-center gap-1"><span class="material-symbols-outlined text-[13px] text-secondary">lock</span>TLS 1.3</span></div><button class="w-full h-11 bg-primary-container hover:bg-primary text-on-primary font-label-lg rounded-lg flex items-center justify-center gap-2 shadow-sm active:scale-[0.99] transition-all cursor-pointer font-bold" id="loginSubmitBtn" type="submit"><span>Masuk ke Sistem</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span></button><div class="flex items-center gap-space-sm my-0.5"><div class="h-px bg-surface-container-high flex-1"></div><span class="font-label-sm text-outline text-[11px] uppercase tracking-wider">atau</span><div class="h-px bg-surface-container-high flex-1"></div></div><a class="w-full h-10 bg-surface-container-low hover:bg-surface-container-high border border-surface-container-high text-on-surface font-label-md rounded-lg flex items-center justify-center gap-2 active:scale-[0.99] transition-colors" href="index.php?status=sso"><span class="material-symbols-outlined text-[18px] text-secondary">domain</span><span>Masuk dengan SSO Kampus</span></a></form><div class="flex flex-col items-center text-center pt-space-xs border-t border-surface-container-high/60"><p class="font-body-sm text-body-sm text-on-surface-variant">Belum memiliki akun? <a class="font-label-md text-secondary font-bold hover:underline ml-1" href="register.php">Daftar Akun Baru</a></p></div></div><div class="flex flex-col items-center text-center gap-1 text-[11px] text-outline pt-2"><p class="font-medium text-on-surface-variant">UPT Perpustakaan &amp; Layanan Koleksi Akademik</p><div class="flex items-center gap-2"><a class="hover:underline text-secondary" href="#">Ketentuan Layanan</a><span>•</span><a class="hover:underline text-secondary" href="#">Bantuan Sirkulasi</a></div></div></div>
<script>
    (function () {
      const toggleBtn = document.getElementById('togglePasswordVisibility');
      const passInput = document.getElementById('passwordInput');
      const eyeIcon = document.getElementById('eyeIcon');
      if (toggleBtn && passInput && eyeIcon) {
        toggleBtn.addEventListener('click', function () {
          const isPassword = passInput.getAttribute('type') === 'password';
          passInput.setAttribute('type', isPassword ? 'text' : 'password');
          eyeIcon.textContent = isPassword ? 'visibility_off' : 'visibility';
        });
      }
      const form = document.getElementById('circulationLoginForm');
      const loginBtn = document.getElementById('loginSubmitBtn');
      if (form && loginBtn) {
        form.addEventListener('submit', function () {
          const initialContent = loginBtn.innerHTML;
          loginBtn.innerHTML = `<span class="inline-block w-4 h-4 border-2 border-on-primary border-t-transparent rounded-full animate-spin"></span><span>Memverifikasi Akun...</span>`;
          loginBtn.disabled = true;
          setTimeout(() => { loginBtn.innerHTML = initialContent; loginBtn.disabled = false; }, 1500);
        });
      }
    })();
  </script>
</div></main><footer class="w-full py-space-md px-margin text-center bg-surface-container-low"><p class="font-label-sm text-label-sm text-on-surface-variant">Sistem Informasi Otomasi Sirkulasi Perpustakaan Kampus © 2025</p></footer></body></html>
