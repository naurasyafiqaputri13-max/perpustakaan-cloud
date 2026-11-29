<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

// Mendukung nama variabel koneksi $conn atau $koneksi
$db = $conn ?? $koneksi ?? null;

if (!$db instanceof mysqli) {
    die("Koneksi database tidak ditemukan.");
}

// Pastikan proses berasal dari form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

// Ambil data dari form (mendukung field 'identity' maupun 'email')
$identity = trim((string) ($_POST['identity'] ?? $_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

// Validasi input
if ($identity === '' || $password === '') {
    header("Location: ../index.php?status=login_kosong");
    exit;
}

// Validasi email hanya jika input berupa email
if (strpos($identity, '@') !== false && !filter_var($identity, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../index.php?status=email_tidak_valid");
    exit;
}

// Cari pengguna berdasarkan email atau NIM
$sql = "SELECT id, nim, nama, email, password, role
        FROM users
        WHERE LOWER(email) = LOWER(?) OR nim = ?
        LIMIT 1";

$stmt = $db->prepare($sql);

if (!$stmt) {
    die("Terjadi kesalahan pada query login: " . $db->error);
}

$stmt->bind_param("ss", $identity, $identity);
$stmt->execute();

$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;

$stmt->close();

// Verifikasi akun dan password (mendukung hash password_hash maupun fallback teks lama jika ada)
$password_valid = false;
if ($user) {
    $stored_hash = (string) ($user['password'] ?? '');
    if ($stored_hash !== '' && password_verify($password, $stored_hash)) {
        $password_valid = true;
    } elseif ($stored_hash !== '' && hash_equals($stored_hash, $password)) {
        $password_valid = true;
    }
}

if (!$user || !$password_valid) {
    header("Location: ../index.php?status=login_gagal");
    exit;
}

$role = strtolower(trim((string) ($user['role'] ?? '')));

// Pastikan role pengguna valid
if (!in_array($role, ['admin', 'mahasiswa'], true)) {
    header("Location: ../index.php?status=role_tidak_valid");
    exit;
}

// Perbarui session ID untuk keamanan
session_regenerate_id(true);

// Simpan informasi pengguna ke session
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['nim'] = $user['nim'] ?? '';
$_SESSION['nama'] = $user['nama'] ?? 'Pengguna';
$_SESSION['email'] = $user['email'] ?? '';
$_SESSION['role'] = $role;

// Arahkan pengguna berdasarkan role
if ($role === 'admin') {
    header("Location: ../admin/dashboard.php");
} else {
    header("Location: ../mahasiswa/dashboard.php");
}

exit;