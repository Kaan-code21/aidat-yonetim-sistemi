<?php
$base = 'index.php';
$role = $_SESSION['user']['role'] ?? '';
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aidat Yonetim Sistemi</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar">
    <a class="brand-link" href="index.php"><span class="brand small">AY</span> Aidat Yonetim</a>
    <div class="nav-links">
        <a href="index.php">Ana Sayfa</a>
        <a href="expense-board.php">Giderler</a>
        <?php if ($role === 'admin'): ?>
            <a href="apartments.php">Daireler</a>
            <a href="users.php">Kullanicilar</a>
            <a href="transactions.php">Aidatlar</a>
            <a href="expenses.php">Giderler</a>
            <a href="announcements.php">Duyurular</a>
        <?php endif; ?>
        <a class="logout" href="logout.php">Cikis</a>
    </div>
</nav>
