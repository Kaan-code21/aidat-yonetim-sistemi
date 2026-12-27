<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/includes/helpers.php';
require_once __DIR__ . '/../src/config/database.php';
require_admin();

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if ($action === 'create' || $action === 'update') {
        $block = trim((string) ($_POST['block_name'] ?? ''));
        $no = trim((string) ($_POST['apartment_no'] ?? ''));
        $floor = filter_input(INPUT_POST, 'floor_number', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 255]]);
        $dues = filter_input(INPUT_POST, 'monthly_dues', FILTER_VALIDATE_FLOAT);
        $owner = trim((string) ($_POST['owner_name'] ?? ''));
        if ($block === '' || $no === '' || $floor === false || $dues === false || $dues < 0 || $owner === '') {
            flash('error', 'Daire bilgilerini gecerli sekilde doldurun.');
        } elseif ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO apartments (block_name, apartment_no, floor_number, monthly_dues, owner_name) VALUES (:block_name,:apartment_no,:floor_number,:monthly_dues,:owner_name)');
            $stmt->execute(['block_name'=>$block,'apartment_no'=>$no,'floor_number'=>$floor,'monthly_dues'=>$dues,'owner_name'=>$owner]);
            flash('success', 'Daire basariyla eklendi.');
        } else {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) flash('error','Gecersiz daire kaydi.');
            else {
                $stmt = $pdo->prepare('UPDATE apartments SET block_name=:block_name,apartment_no=:apartment_no,floor_number=:floor_number,monthly_dues=:monthly_dues,owner_name=:owner_name WHERE id=:id');
                $stmt->execute(['block_name'=>$block,'apartment_no'=>$no,'floor_number'=>$floor,'monthly_dues'=>$dues,'owner_name'=>$owner,'id'=>$id]);
                flash('success','Daire basariyla guncellendi.');
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM apartments WHERE id=:id');
            $stmt->execute(['id'=>$id]);
            flash('success','Daire silindi.');
        }
    }
    redirect('apartments.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT * FROM apartments';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE block_name LIKE :q OR apartment_no LIKE :q OR owner_name LIKE :q';
    $params['q'] = '%' . $search . '%';
}
$sql .= ' ORDER BY block_name, apartment_no';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$apartments = $stmt->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM apartments WHERE id=:id');
        $stmt->execute(['id'=>$id]);
        $edit = $stmt->fetch() ?: null;
    }
}
include __DIR__ . '/../src/views/header.php';
?>
<main class="container">
    <section class="page-heading"><div><p class="eyebrow">Yonetim</p><h1>Daireler</h1></div></section>
    <?php foreach (['success','error'] as $key): if ($message=flash($key)): ?><div class="alert <?= $key === 'error' ? 'error' : 'success' ?>"><?= e($message) ?></div><?php endif; endforeach; ?>
    <div class="grid two">
        <section class="panel">
            <h2><?= $edit ? 'Daireyi Duzenle' : 'Yeni Daire' ?></h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
                <?php if ($edit): ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif; ?>
                <label>Blok<input name="block_name" maxlength="50" required value="<?= e($edit['block_name'] ?? '') ?>"></label>
                <label>Daire No<input name="apartment_no" maxlength="20" required value="<?= e($edit['apartment_no'] ?? '') ?>"></label>
                <label>Kat<input type="number" name="floor_number" min="0" max="255" required value="<?= e($edit['floor_number'] ?? '') ?>"></label>
                <label>Aylik Aidat (TL)<input type="number" step="0.01" min="0" name="monthly_dues" required value="<?= e($edit['monthly_dues'] ?? '') ?>"></label>
                <label>Daire Sahibi<input name="owner_name" maxlength="100" required value="<?= e($edit['owner_name'] ?? '') ?>"></label>
                <button class="btn primary"><?= $edit ? 'Guncelle' : 'Ekle' ?></button>
                <?php if ($edit): ?><a class="btn secondary" href="apartments.php">Vazgec</a><?php endif; ?>
            </form>
        </section>
        <section class="panel">
            <form class="filter" method="get"><input name="q" placeholder="Blok, daire veya sahip ara" value="<?= e($search) ?>"><button class="btn secondary">Ara</button></form>
            <div class="table-wrap"><table><thead><tr><th>Daire</th><th>Sahip</th><th>Aidat</th><th>Islem</th></tr></thead><tbody>
            <?php foreach ($apartments as $a): ?>
                <tr><td><?= e($a['block_name']) ?> / <?= e($a['apartment_no']) ?></td><td><?= e($a['owner_name']) ?></td><td><?= number_format((float)$a['monthly_dues'],2,',','.') ?> TL</td>
                <td><a class="action" href="?edit=<?= e($a['id']) ?>">Duzenle</a>
                    <form class="inline" method="post" onsubmit="return confirm('Bu daire silinsin mi?')">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button class="link-danger">Sil</button></form></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </section>
    </div>
</main>
<?php include __DIR__ . '/../src/views/footer.php'; ?>
