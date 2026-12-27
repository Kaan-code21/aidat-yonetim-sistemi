<?php
declare(strict_types=1);
require_once __DIR__.'/../src/includes/helpers.php';
require_once __DIR__.'/../src/config/database.php';
require_login();
$search=trim((string)($_GET['q']??''));$sql='SELECT * FROM expenses';$params=[];
if($search!==''){$sql.=' WHERE title LIKE :q OR category LIKE :q';$params['q']='%'.$search.'%';}$sql.=' ORDER BY expense_date DESC,id DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$expenses=$stmt->fetchAll();
include __DIR__.'/../src/views/header.php';
?>
<main class="container"><section class="page-heading"><div><p class="eyebrow">Sakinler</p><h1>Giderler ve Makbuzlar</h1></div></section><section class="panel"><form class="filter" method="get"><input name="q" placeholder="Gider veya kategori ara" value="<?= e($search) ?>"><button class="btn secondary">Ara</button></form><div class="table-wrap"><table><thead><tr><th>Gider</th><th>Tarih</th><th>Tutar</th><th>Makbuz</th></tr></thead><tbody><?php foreach($expenses as $x):?><tr><td><?= e($x['title']) ?><small><?= e($x['category']) ?></small></td><td><?= e(date('d.m.Y',strtotime($x['expense_date']))) ?></td><td><?= number_format((float)$x['amount'],2,',','.') ?> TL</td><td><?php if($x['receipt_path']):?><a class="action" target="_blank" href="../uploads/<?= e($x['receipt_path']) ?>">Makbuza Bak</a><?php else:?>-<?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section></main>
<?php include __DIR__.'/../src/views/footer.php'; ?>
