<?php
declare(strict_types=1);
require_once __DIR__.'/../src/includes/helpers.php';
require_once __DIR__.'/../src/config/database.php';
require_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_verify(); $action=$_POST['action']??'';
 if($action==='create'){
  $apartmentId=filter_input(INPUT_POST,'apartment_id',FILTER_VALIDATE_INT);
  $type=in_array($_POST['transaction_type']??'',['borc','odeme'],true)?$_POST['transaction_type']:'';
  $amount=filter_input(INPUT_POST,'amount',FILTER_VALIDATE_FLOAT);
  $date=$_POST['transaction_date']??'';$description=trim((string)($_POST['description']??''));
  if(!$apartmentId||$type===''||$amount===false||$amount<=0||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||$description===''){
   flash('error','Hareket bilgilerini gecerli sekilde doldurun.');
  }else{$stmt=$pdo->prepare('INSERT INTO dues_transactions(apartment_id,transaction_type,amount,transaction_date,description,created_by) VALUES(:apartment_id,:type,:amount,:date,:description,:created_by)');$stmt->execute(['apartment_id'=>$apartmentId,'type'=>$type,'amount'=>$amount,'date'=>$date,'description'=>$description,'created_by'=>$_SESSION['user']['id']]);flash('success','Aidat hareketi kaydedildi.');}
 }elseif($action==='delete'){
  $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('DELETE FROM dues_transactions WHERE id=:id');$stmt->execute(['id'=>$id]);flash('success','Hareket silindi.');}
 }
 redirect('transactions.php');
}
$apartments=$pdo->query('SELECT id,block_name,apartment_no FROM apartments ORDER BY block_name,apartment_no')->fetchAll();
$filter=filter_var($_GET['apartment_id']??'',FILTER_VALIDATE_INT);
$sql='SELECT t.*,a.block_name,a.apartment_no FROM dues_transactions t JOIN apartments a ON a.id=t.apartment_id';
$params=[];
if($filter){$sql.=' WHERE t.apartment_id=:apartment_id';$params['apartment_id']=$filter;}
$sql.=' ORDER BY t.transaction_date DESC,t.id DESC';
$stmt=$pdo->prepare($sql);$stmt->execute($params);$transactions=$stmt->fetchAll();
include __DIR__.'/../src/views/header.php';
?>
<main class="container"><section class="page-heading"><div><p class="eyebrow">Yonetim</p><h1>Aidat Hareketleri</h1></div></section>
<?php foreach(['success','error'] as $key):if($message=flash($key)):?><div class="alert <?= $key==='error'?'error':'success' ?>"><?= e($message) ?></div><?php endif;endforeach;?>
<div class="grid two"><section class="panel"><h2>Yeni Hareket</h2><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create">
<label>Daire<select name="apartment_id" required><option value="">Secin</option><?php foreach($apartments as $a):?><option value="<?= e($a['id']) ?>"><?= e($a['block_name'].' / '.$a['apartment_no']) ?></option><?php endforeach;?></select></label>
<label>Tur<select name="transaction_type" required><option value="borc">Borç</option><option value="odeme">Ödeme</option></select></label>
<label>Tutar (TL)<input type="number" name="amount" step="0.01" min="0.01" required></label><label>Tarih<input type="date" name="transaction_date" required value="<?= e(date('Y-m-d')) ?>"></label><label>Aciklama<input name="description" maxlength="255" required></label><button class="btn primary">Kaydet</button></form></section>
<section class="panel"><form class="filter" method="get"><select name="apartment_id"><option value="">Tum daireler</option><?php foreach($apartments as $a):?><option value="<?= e($a['id']) ?>" <?= $filter==$a['id']?'selected':'' ?>><?= e($a['block_name'].' / '.$a['apartment_no']) ?></option><?php endforeach;?></select><button class="btn secondary">Filtrele</button></form><div class="table-wrap"><table><thead><tr><th>Daire</th><th>Tarih</th><th>Tur</th><th>Tutar</th><th></th></tr></thead><tbody><?php foreach($transactions as $t):?><tr><td><?= e($t['block_name'].' / '.$t['apartment_no']) ?></td><td><?= e(date('d.m.Y',strtotime($t['transaction_date']))) ?></td><td><?= $t['transaction_type']==='borc'?'Borç':'Ödeme' ?></td><td class="<?= $t['transaction_type']==='borc'?'negative':'positive' ?>"><?= number_format((float)$t['amount'],2,',','.') ?> TL</td><td><form class="inline" method="post" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($t['id']) ?>"><button class="link-danger">Sil</button></form></td></tr><?php endforeach;?></tbody></table></div></section></div></main>
<?php include __DIR__.'/../src/views/footer.php'; ?>
