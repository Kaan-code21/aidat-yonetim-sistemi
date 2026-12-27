<?php
declare(strict_types=1);
require_once __DIR__.'/../src/includes/helpers.php';
require_once __DIR__.'/../src/config/database.php';
require_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_verify();$action=$_POST['action']??'';
 if($action==='create'||$action==='update'){
  $title=trim((string)($_POST['title']??''));$content=trim((string)($_POST['content']??''));$published=isset($_POST['is_published'])?1:0;
  if(mb_strlen($title)<3||mb_strlen($content)<3){flash('error','Baslik ve duyuru metni en az 3 karakter olmali.');
  }elseif($action==='create'){$stmt=$pdo->prepare('INSERT INTO announcements(title,content,is_published,created_by) VALUES(:title,:content,:published,:created_by)');$stmt->execute(['title'=>$title,'content'=>$content,'published'=>$published,'created_by'=>$_SESSION['user']['id']]);flash('success','Duyuru yayinlandi.');
  }else{$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('UPDATE announcements SET title=:title,content=:content,is_published=:published WHERE id=:id');$stmt->execute(['title'=>$title,'content'=>$content,'published'=>$published,'id'=>$id]);flash('success','Duyuru guncellendi.');}}
 }elseif($action==='delete'){$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('DELETE FROM announcements WHERE id=:id');$stmt->execute(['id'=>$id]);flash('success','Duyuru silindi.');}}
 redirect('announcements.php');
}
$search=trim((string)($_GET['q']??''));$sql='SELECT * FROM announcements';$params=[];
if($search!==''){$sql.=' WHERE title LIKE :q OR content LIKE :q';$params['q']='%'.$search.'%';}$sql.=' ORDER BY created_at DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$announcements=$stmt->fetchAll();$edit=null;if(isset($_GET['edit'])){$id=filter_var($_GET['edit'],FILTER_VALIDATE_INT);if($id){$stmt=$pdo->prepare('SELECT * FROM announcements WHERE id=:id');$stmt->execute(['id'=>$id]);$edit=$stmt->fetch()?:null;}}
include __DIR__.'/../src/views/header.php';
?>
<main class="container"><section class="page-heading"><div><p class="eyebrow">Yonetim</p><h1>Duyurular</h1></div></section>
<?php foreach(['success','error'] as $key):if($message=flash($key)):?><div class="alert <?= $key==='error'?'error':'success' ?>"><?= e($message) ?></div><?php endif;endforeach;?>
<div class="grid two"><section class="panel"><h2><?= $edit?'Duyuruyu Duzenle':'Yeni Duyuru' ?></h2><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $edit?'update':'create' ?>"><?php if($edit):?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif;?>
<label>Baslik<input name="title" maxlength="150" required value="<?= e($edit['title']??'') ?>"></label><label>Icerik<textarea name="content" rows="8" maxlength="5000" required><?= e($edit['content']??'') ?></textarea></label><label class="check"><input type="checkbox" name="is_published" <?= ($edit['is_published']??1)?'checked':'' ?>> Yayinda</label><button class="btn primary"><?= $edit?'Guncelle':'Yayinla' ?></button><?= $edit?' <a class="btn secondary" href="announcements.php">Vazgec</a>':'' ?></form></section>
<section class="panel"><form class="filter" method="get"><input name="q" placeholder="Baslik veya icerik ara" value="<?= e($search) ?>"><button class="btn secondary">Ara</button></form><div class="announcement-list"><?php foreach($announcements as $a):?><article class="announcement"><h3><?= e($a['title']) ?></h3><p><?= nl2br(e($a['content'])) ?></p><time><?= e(date('d.m.Y H:i',strtotime($a['created_at']))) ?> · <?= $a['is_published']?'Yayinda':'Taslak' ?></time><div><a class="action" href="?edit=<?= e($a['id']) ?>">Duzenle</a><form class="inline" method="post" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button class="link-danger">Sil</button></form></div></article><?php endforeach;?></div></section></div></main>
<?php include __DIR__.'/../src/views/footer.php'; ?>
