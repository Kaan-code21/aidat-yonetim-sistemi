<?php
declare(strict_types=1);
require_once __DIR__.'/../src/includes/helpers.php';
require_once __DIR__.'/../src/config/database.php';
require_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_verify();$action=$_POST['action']??'';
 if($action==='create'||$action==='update'){
  $title=trim((string)($_POST['title']??''));$category=trim((string)($_POST['category']??''));$amount=filter_input(INPUT_POST,'amount',FILTER_VALIDATE_FLOAT);$date=$_POST['expense_date']??'';$description=trim((string)($_POST['description']??''));
  $receiptPath=null;
  if(isset($_FILES['receipt'])&&$_FILES['receipt']['error']===UPLOAD_ERR_OK){
   $allowed=['image/jpeg','image/png','application/pdf'];$info=finfo_open(FILEINFO_MIME_TYPE);$mime=finfo_file($info,$_FILES['receipt']['tmp_name']);finfo_close($info);
   if(!in_array($mime,$allowed,true)||$_FILES['receipt']['size']>5*1024*1024){flash('error','Makbuz JPG, PNG veya PDF ve en fazla 5 MB olmalidir.');
   }else{$ext=$mime==='application/pdf'?'.pdf':($mime==='image/png'?'.png':'.jpg');$name=bin2hex(random_bytes(16)).$ext;$target=__DIR__.'/../uploads/receipts/'.$name;if(move_uploaded_file($_FILES['receipt']['tmp_name'],$target))$receiptPath='receipts/'.$name;}
  }
  if($title===''||$category===''||$amount===false||$amount<=0||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)){flash('error','Gider bilgilerini gecerli sekilde doldurun.');
  }elseif($action==='create'){ $stmt=$pdo->prepare('INSERT INTO expenses(title,category,amount,expense_date,description,receipt_path,created_by) VALUES(:title,:category,:amount,:date,:description,:receipt_path,:created_by)');$stmt->execute(['title'=>$title,'category'=>$category,'amount'=>$amount,'date'=>$date,'description'=>$description,'receipt_path'=>$receiptPath,'created_by'=>$_SESSION['user']['id']]);flash('success','Gider eklendi.');
  }else{$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if($id){if($receiptPath){$stmt=$pdo->prepare('UPDATE expenses SET title=:title,category=:category,amount=:amount,expense_date=:date,description=:description,receipt_path=:receipt_path WHERE id=:id');$params=['receipt_path'=>$receiptPath];}else{$stmt=$pdo->prepare('UPDATE expenses SET title=:title,category=:category,amount=:amount,expense_date=:date,description=:description WHERE id=:id');$params=[];} $stmt->execute(array_merge(['title'=>$title,'category'=>$category,'amount'=>$amount,'date'=>$date,'description'=>$description,'id'=>$id],$params));flash('success','Gider guncellendi.');}}
 }elseif($action==='delete'){$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('SELECT receipt_path FROM expenses WHERE id=:id');$stmt->execute(['id'=>$id]);$receipt=$stmt->fetchColumn();if($receipt&&str_starts_with($receipt,'receipts/')){$file=__DIR__.'/../uploads/'.$receipt;if(is_file($file))unlink($file);} $stmt=$pdo->prepare('DELETE FROM expenses WHERE id=:id');$stmt->execute(['id'=>$id]);flash('success','Gider silindi.');}}
 redirect('expenses.php');
}
$search=trim((string)($_GET['q']??''));$sql='SELECT * FROM expenses';$params=[];
if($search!==''){$sql.=' WHERE title LIKE :q OR category LIKE :q';$params['q']='%'.$search.'%';}$sql.=' ORDER BY expense_date DESC,id DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$expenses=$stmt->fetchAll();$edit=null;if(isset($_GET['edit'])){$id=filter_var($_GET['edit'],FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('SELECT * FROM expenses WHERE id=:id');$stmt->execute(['id'=>$id]);$edit=$stmt->fetch()?:null;}}
include __DIR__.'/../src/views/header.php';
?>
<main class="container"><section class="page-heading"><div><p class="eyebrow">Yonetim</p><h1>Giderler ve Makbuzlar</h1></div></section>
<?php foreach(['success','error'] as $key):if($message=flash($key)):?><div class="alert <?= $key==='error'?'error':'success' ?>"><?= e($message) ?></div><?php endif;endforeach;?>
<div class="grid two"><section class="panel"><h2><?= $edit?'Gideri Duzenle':'Yeni Gider' ?></h2><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $edit?'update':'create' ?>"><?php if($edit):?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif;?>
<label>Gider Adi<input name="title" maxlength="150" required value="<?= e($edit['title']??'') ?>"></label><label>Kategori<input name="category" maxlength="80" required value="<?= e($edit['category']??'') ?>"></label><label>Tutar (TL)<input type="number" name="amount" step="0.01" min="0.01" required value="<?= e($edit['amount']??'') ?>"></label><label>Tarih<input type="date" name="expense_date" required value="<?= e($edit['expense_date']??date('Y-m-d')) ?>"></label><label>Aciklama<textarea name="description" maxlength="1000"><?= e($edit['description']??'') ?></textarea></label><label>Makbuz (JPG, PNG, PDF - max 5 MB)<input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf"></label><button class="btn primary"><?= $edit?'Guncelle':'Ekle' ?></button><?= $edit?' <a class="btn secondary" href="expenses.php">Vazgec</a>':'' ?></form></section>
<section class="panel"><form class="filter" method="get"><input name="q" placeholder="Gider veya kategori ara" value="<?= e($search) ?>"><button class="btn secondary">Ara</button></form><div class="table-wrap"><table><thead><tr><th>Gider</th><th>Tarih</th><th>Tutar</th><th>Islem</th></tr></thead><tbody><?php foreach($expenses as $x):?><tr><td><?= e($x['title']) ?><small><?= e($x['category']) ?></small></td><td><?= e(date('d.m.Y',strtotime($x['expense_date']))) ?></td><td><?= number_format((float)$x['amount'],2,',','.') ?> TL</td><td><?php if($x['receipt_path']):?><a class="action" target="_blank" href="../uploads/<?= e($x['receipt_path']) ?>">Makbuz</a><?php endif;?> <a class="action" href="?edit=<?= e($x['id']) ?>">Duzenle</a><form class="inline" method="post" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($x['id']) ?>"><button class="link-danger">Sil</button></form></td></tr><?php endforeach;?></tbody></table></div></section></div></main>
<?php include __DIR__.'/../src/views/footer.php'; ?>
