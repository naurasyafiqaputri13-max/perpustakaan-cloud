<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Escape output HTML
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Token CSRF sederhana
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function cek_csrf()
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Token CSRF tidak valid.');
    }
}

// Simpan pesan flash lalu redirect
function redirect_pesan($url, $pesan)
{
    $_SESSION['flash_message'] = $pesan;
    header('Location: ' . $url);
    exit;
}

// Tampilkan pesan flash (sekali pakai)
function flash_message()
{
    if (!empty($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        echo '<div class="alert alert-info alert-dismissible fade show" role="alert">'
            . e($msg) .
            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}
?>