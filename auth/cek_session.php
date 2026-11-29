<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Menentukan base path relatif menuju root aplikasi berdasarkan lokasi file pemanggil.
 */
function get_app_base_path(): string
{
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $parts = explode('/', trim($script_dir, '/'));
    $last_folder = end($parts);

    if (in_array($last_folder, ['admin', 'mahasiswa', 'auth'], true)) {
        return '../';
    }

    return './';
}

/**
 * Memeriksa status login dan hak akses pengguna.
 *
 * Contoh:
 * cek_session();             // Semua pengguna yang login
 * cek_session('admin');      // Khusus admin
 * cek_session('mahasiswa');  // Khusus mahasiswa
 */
function cek_session($role_diizinkan = null): void
{
    $base = get_app_base_path();

    // Periksa apakah pengguna sudah login
    if (empty($_SESSION['user_id'])) {
        header("Location: {$base}index.php?status=belum_login");
        exit;
    }

    $role_sekarang = strtolower(trim((string) ($_SESSION['role'] ?? '')));

    // Jika role tertentu diperlukan
    if ($role_diizinkan !== null) {
        $role_target = strtolower(trim((string) $role_diizinkan));

        if ($role_sekarang !== $role_target) {
            if ($role_sekarang === 'admin') {
                header("Location: {$base}admin/dashboard.php");
            } elseif ($role_sekarang === 'mahasiswa') {
                header("Location: {$base}mahasiswa/dashboard.php");
            } else {
                header("Location: {$base}index.php?status=role_tidak_valid");
            }
            exit;
        }
    }
}

/**
 * Alias untuk kompatibilitas dengan halaman admin.
 */
function wajib_role($role): void
{
    cek_session($role);
}