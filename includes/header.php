<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Perpustakaan Digital') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-3">
    <div class="container-fluid">
        <a class="navbar-brand" href="../admin/dashboard.php">Perpustakaan Digital</a>
        <div class="d-flex">
            <span class="navbar-text text-white me-3"><?= e($_SESSION['nama'] ?? '') ?> (<?= e($_SESSION['role'] ?? '') ?>)</span>
            <a class="btn btn-outline-light btn-sm" href="../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container">
<?php if (isset($judul)): ?>
    <h2 class="mb-3"><?= e($judul) ?></h2>
<?php endif; ?>
<?php if (function_exists('flash_message')) { flash_message(); } ?>
