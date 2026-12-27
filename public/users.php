<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/includes/helpers.php';
require_once __DIR__ . '/../src/config/database.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
        $apartmentId = filter_input(INPUT_POST,'apartment_id',FILTER_VALIDATE_INT) ?: null;
        $password = (string)($_POST['password'] ?? '');
        if (mb_strlen($name) < 2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || ($action==='create' && mb_strlen($password)<6)) {
            flash('error','Kullanici bilgilerini kontrol edin. Sifre en az 6 karakter olmali.');
        } elseif ($action==='create') {
            $stmt=$pdo->prepare('INSERT INTO users(name,email,password_hash,role,apartment_id) VALUES(:name,:email,:password_hash,:role,:apartment_id)');
            $stmt->execute(['name'=>$name,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role,'apartment_id'=>$apartmentId]);
            flash('success','Kullanici eklendi.');
        } else {
            $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
            if ($id) {
                if ($password !== '') {
                    $sql='UPDATE users SET name=:name,email=:email,password_hash=:password_hash,role=:role,apartment_id=:apartment_id WHERE id=:id';
                    $params=['password_hash'=>password_hash($password,PASSWORD_DEFAULT)];
                } else {
                    $sql='UPDATE users SET name=:name,email=:email,role=:role,apartment_id=:apartment_id WHERE id=:id';
                    $params=[];
                }
                $stmt=$pdo->prepare($sql);
                $stmt->execute(array_merge(['name'=>$name,'email'=>$email,'role'=>$role,'apartment_id'=>$apartmentId,'id'=>$id],$params));
                flash('success','Kullanici guncellendi.');
            }
        }
    } elseif ($action==='delete') {
        $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
        if ($id && $id !== $_SESSION['user']['id']) {
            $stmt=$pdo->prepare('DELETE FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]); flash('success','Kullanici silindi.');
        } else flash('error','Kendi hesabinizi silemezsiniz.');
    }
    redirect('users.php');
}
$apartments=$pdo->query('SELECT id,block_name,apartment_no FROM apartments ORDER BY block_name,apartment_no')->fetchAll();
$search=trim((string)($_GET['q']??''));
$sql='SELECT u.*,a.block_name,a.apartment_no FROM users u LEFT JOIN apartments a ON a.id=u.apartment_id';
$params=[];
if($search!==''){$sql.=' WHERE u.name LIKE :q OR u.email LIKE :q';$params['q']='%'.$search.'%';}
$sql.=' ORDER BY u.name';
$stmt=$pdo->prepare($sql);$stmt->execute($params);$users=$stmt->fetchAll();
$edit=null;
if(isset($_GET['edit'])){$id=filter_var($_GET['edit'],FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('SELECT * FROM users WHERE id=:id');$stmt->execute(['id'=>$id]);$edit=$stmt->fetch()?:null;}}
include __DIR__.'/../src/views/header.php';
?>
<main class="container">
<section class="page-heading"><div><p class="eyebrow">Yonetim</p><h1>Kullanicilar</h1></div></section>
<?php foreach(['success','error'] as $key): if($message=flash($key)):?><div class="alert <?= $key === 'error' ? 'error' : 'success' ?>"><?= e($message) ?></div><?php endif;endforeach;?>
<div class="grid two">
<section class="panel"><h2><?= $edit?'Kullanici Duzenle':'Yeni Kullanici' ?></h2><form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $edit?'update':'create' ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif; ?>
<label>Ad Soyad<input name="name" maxlength="100" required value="<?= e($edit['name']??'') ?>"></label>
<label>E-posta<input type="email" name="email" maxlength="150" required value="<?= e($edit['email']??'') ?>"></label>
<label>Rol<select name="role"><option value="user" <?= ($edit['role']??'user')==='user'?'selected':'' ?>>Kullanici</option><option value="admin" <?= ($edit['role']??'')==='admin'?'selected':'' ?>>Yonetici</option></select></label>
<label>Daire<select name="apartment_id"><option value="">Daire atanmasin</option><?php foreach($apartments as $a):?><option value="<?= e($a['id']) ?>" <?= ($edit['apartment_id']??null)===$a['id']?'selected':'' ?>><?= e($a['block_name'].' / '.$a['apartment_no']) ?></option><?php endforeach;?></select></label>
<label>Sifre <?= $edit?'(degistirmeyecekseniz bos birakin)':'(en az 6 karakter)' ?><input type="password" name="password" minlength="<?= $edit?'0':'6' ?>" <?= $edit?'':'required' ?>></label>
<button class="btn primary"><?= $edit?'Guncelle':'Ekle' ?></button><?= $edit?' <a class="btn secondary" href="users.php">Vazgec</a>':'' ?>
</form></section>
<section class="panel"><form class="filter" method="get"><input name="q" placeholder="Ad veya e-posta ara" value="<?= e($search) ?>"><button class="btn secondary">Ara</button></form><div class="table-wrap"><table><thead><tr><th>Kullanici</th><th>Rol</th><th>Daire</th><th>Islem</th></tr></thead><tbody>
<?php foreach($users as $u):?><tr><td><?= e($u['name']) ?><small><?= e($u['email']) ?></small></td><td><?= $u['role']==='admin'?'Yonetici':'Kullanici' ?></td><td><?= $u['block_name']?e($u['block_name'].' / '.$u['apartment_no']):'-' ?></td><td><a class="action" href="?edit=<?= e($u['id']) ?>">Duzenle</a><?php if($u['id']!==$_SESSION['user']['id']):?><form class="inline" method="post" onsubmit="return confirm('Bu kullanici silinsin mi?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($u['id']) ?>"><button class="link-danger">Sil</button></form><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div></section>
</div></main>
<?php include __DIR__.'/../src/views/footer.php'; ?>
