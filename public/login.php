<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/includes/helpers.php';
require_once __DIR__ . '/../src/config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Gecerli bir e-posta adresi girin.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, apartment_id FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'apartment_id' => $user['apartment_id'] !== null ? (int) $user['apartment_id'] : null,
            ];
            redirect('index.php');
        }
        $error = 'E-posta veya sifre hatali.';
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giris | Aidat Yonetim</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
<main class="login-card">
    <div class="brand">AY</div>
    <h1>Aidat Yonetim</h1>
    <p class="muted">Apartman ve site hesaplarina giris</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>E-posta
            <input type="email" name="email" maxlength="150" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
        </label>
        <label>Sifre
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="btn primary">Giris Yap</button>
    </form>
</main>
</body>
</html>
