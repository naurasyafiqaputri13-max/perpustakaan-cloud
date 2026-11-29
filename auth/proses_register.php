<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

// Mendukung nama variabel koneksi $conn atau $koneksi
$db = $conn ?? $koneksi ?? null;

// Periksa koneksi database
if (!$db) {
    die("Koneksi database tidak ditemukan.");
}

// Pastikan proses berasal dari form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

// Ambil data dari form
$nama = trim($_POST['nama'] ?? $_POST['nama_lengkap'] ?? '');
$nim = trim($_POST['nim'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirmation = $_POST['password_confirmation'] ?? '';

// Validasi input wajib
if (
    $nama === '' ||
    $nim === '' ||
    $email === '' ||
    $password === ''
) {
    header("Location: ../register.php?status=register_kosong");
    exit;
}

// Validasi konfirmasi kata sandi (jika dikirim)
if ($password_confirmation !== '' && $password !== $password_confirmation) {
    header("Location: ../register.php?status=password_tidak_cocok");
    exit;
}

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../register.php?status=email_tidak_valid");
    exit;
}

// Validasi panjang password
if (strlen($password) < 8) {
    header("Location: ../register.php?status=password_pendek");
    exit;
}

// Periksa apakah NIM atau email sudah digunakan
$sql = "SELECT id
        FROM users
        WHERE nim = ? OR email = ?
        LIMIT 1";

$stmt = $db->prepare($sql);

if (!$stmt) {
    die("Terjadi kesalahan pada proses registrasi.");
}

$stmt->bind_param("ss", $nim, $email);
$stmt->execute();

$result = $stmt->get_result();
$akun_ada = $result->num_rows > 0;

$stmt->close();

if ($akun_ada) {
    header("Location: ../register.php?status=akun_sudah_ada");
    exit;
}

// Enkripsi password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Role registrasi ditetapkan sebagai mahasiswa
$role = 'mahasiswa';

// Simpan akun ke database
$sql = "INSERT INTO users (nim, nama, email, password, role)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $db->prepare($sql);

if (!$stmt) {
    die("Terjadi kesalahan pada proses registrasi.");
}

$stmt->bind_param(
    "sssss",
    $nim,
    $nama,
    $email,
    $password_hash,
    $role
);

if ($stmt->execute()) {
    $stmt->close();

    header("Location: ../index.php?status=register_success");
    exit;
}

$stmt->close();

header("Location: ../register.php?status=register_gagal");
exit;
