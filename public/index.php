<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/includes/helpers.php';
require_once __DIR__ . '/../src/config/database.php';
require_login();

$user = $_SESSION['user'];
$announcements = $pdo->query('SELECT title, content, created_at FROM announcements WHERE is_published = 1 ORDER BY created_at DESC LIMIT 5')->fetchAll();
$apartment = null;
$transactions = [];
$balance = 0.0;

if ($user['role'] === 'user' && $user['apartment_id']) {
    $stmt = $pdo->prepare('SELECT * FROM apartments WHERE id = :id');
    $stmt->execute(['id' => $user['apartment_id']]);
    $apartment = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT * FROM dues_transactions WHERE apartment_id = :id ORDER BY transaction_date DESC, id DESC LIMIT 20');
    $stmt->execute(['id' => $user['apartment_id']]);
    $transactions = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN transaction_type='borc' THEN amount ELSE -amount END),0) FROM dues_transactions WHERE apartment_id=:id");
    $stmt->execute(['id' => $user['apartment_id']]);
    $balance = (float) $stmt->fetchColumn();
}

include __DIR__ . '/../src/views/header.php';
?>
<main class="container">
    <section class="page-heading">
        <div>
            <p class="eyebrow">Genel Bakis</p>
            <h1>Merhaba, <?= e($user['name']) ?></h1>
        </div>
    </section>

    <?php if ($balance > 0): ?>
        <div class="alert warning">Toplam borcunuz: <strong><?= number_format($balance, 2, ',', '.') ?> TL</strong></div>
    <?php elseif ($balance < 0): ?>
        <div class="alert success">Kredi bakiyeniz: <strong><?= number_format(abs($balance), 2, ',', '.') ?> TL</strong></div>
    <?php endif; ?>

    <div class="grid two">
        <section class="panel">
            <h2>Duyuru Panosu</h2>
            <?php if (!$announcements): ?>
                <p class="muted">Henuz yayinlanmis duyuru yok.</p>
            <?php endif; ?>
            <?php foreach ($announcements as $announcement): ?>
                <article class="announcement">
                    <h3><?= e($announcement['title']) ?></h3>
                    <p><?= nl2br(e($announcement['content'])) ?></p>
                    <time><?= e(date('d.m.Y H:i', strtotime($announcement['created_at']))) ?></time>
                </article>
            <?php endforeach; ?>
        </section>

        <?php if ($user['role'] === 'user'): ?>
        <section class="panel">
            <h2>Daire Bilgileri</h2>
            <?php if ($apartment): ?>
                <dl class="details">
                    <dt>Blok / Daire</dt><dd><?= e($apartment['block_name']) ?> - <?= e($apartment['apartment_no']) ?></dd>
                    <dt>Kat</dt><dd><?= e($apartment['floor_number']) ?></dd>
                    <dt>Aylik aidat</dt><dd><?= number_format((float) $apartment['monthly_dues'], 2, ',', '.') ?> TL</dd>
                </dl>
                <h3>Hesap Hareketleri</h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Tarih</th><th>Aciklama</th><th>Tutar</th></tr></thead>
                        <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td><?= e(date('d.m.Y', strtotime($transaction['transaction_date']))) ?></td>
                                <td><?= e($transaction['description']) ?></td>
                                <td class="<?= $transaction['transaction_type'] === 'borc' ? 'negative' : 'positive' ?>">
                                    <?= $transaction['transaction_type'] === 'borc' ? '+' : '-' ?><?= number_format((float) $transaction['amount'], 2, ',', '.') ?> TL
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted">Hesabiniza bir daire tanimli degil.</p>
            <?php endif; ?>
        </section>
        <?php else: ?>
        <section class="panel">
            <h2>Yonetici Islemleri</h2>
            <div class="quick-actions">
                <a class="quick" href="apartments.php">Daireler</a>
                <a class="quick" href="users.php">Kullanicilar</a>
                <a class="quick" href="transactions.php">Aidat Hareketleri</a>
                <a class="quick" href="expenses.php">Giderler</a>
                <a class="quick" href="announcements.php">Duyurular</a>
            </div>
        </section>
        <?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/../src/views/footer.php'; ?>
