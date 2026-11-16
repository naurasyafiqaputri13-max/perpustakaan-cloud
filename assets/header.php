<?php
/**
 * includes/header.php
 * Template header bersama untuk halaman mahasiswa.
 *
 * Variabel opsional yang bisa diset SEBELUM include:
 *   $judul_halaman  -> judul tab & judul halaman
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    function e($teks)
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}

$judul_halaman = $judul_halaman ?? 'Perpustakaan';
$halaman_aktif = basename($_SERVER['PHP_SELF']);

$menu_mahasiswa = [
    'dashboard.php' => ['Beranda',          'bi-house'],
    'pengajuan.php' => ['Ajukan Peminjaman', 'bi-journal-plus'],
    'riwayat.php'   => ['Riwayat',           'bi-clock-history'],
    'profil.php'    => ['Profil',            'bi-person-circle'],
];

$nama_tampil = $_SESSION['nama'] ?? 'Mahasiswa';

// Pesan flash (diset oleh halaman sebelum redirect)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_halaman) ?> | Perpustakaan Cloud</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Stylesheet proyek (dimuat terakhir agar bisa menimpa Bootstrap) -->
    <link href="../assets/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="dashboard.php">
            <i class="bi bi-book-half me-1"></i> Perpustakaan Cloud
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#menuUtama" aria-controls="menuUtama"
                aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php foreach ($menu_mahasiswa as $file => [$label, $ikon]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $halaman_aktif === $file ? 'active fw-semibold' : '' ?>"
                           href="<?= e($file) ?>">
                            <i class="bi <?= e($ikon) ?> me-1"></i><?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="d-flex align-items-center gap-3 text-white">
                <span class="small"><i class="bi bi-person me-1"></i><?= e($nama_tampil) ?></span>
                <a href="../auth/logout.php" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right me-1"></i>Keluar
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['tipe']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['pesan']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
