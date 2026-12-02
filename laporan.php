<?php require 'config.php'; need(); $a=isAdmin();
$ok=fn($d,$def)=>preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$d)?$d:$def;
$dari=$ok($_GET['dari']??'',date('Y-m-01')); $sampai=$ok($_GET['sampai']??'',date('Y-m-d'));
$uid=$a?(int)($_GET['user']??0):(int)me()['id'];
$w='t.tanggal BETWEEN ? AND ?'; $p=[$dari,$sampai]; if($uid){ $w.=' AND t.user_id=?'; $p[]=$uid; }
$s=$pdo->prepare("SELECT t.*,u.nama FROM transaksi t JOIN users u ON u.id=t.user_id WHERE $w ORDER BY t.tanggal,t.id"); $s->execute($p); $rows=$s->fetchAll();

if(isset($_GET['export'])){
  $safe=fn($v)=>preg_match('/^[=+\-@]/',(string)$v)?"'".$v:$v;
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="laporan_'.$dari.'_sd_'.$sampai.'.csv"');
  $o=fopen('php://output','w'); fwrite($o,"\xEF\xBB\xBF");
  fputcsv($o,['Tanggal','Pengguna','Jenis','Kategori','Jumlah','Keterangan'],';');
  $m=0;$k=0;
  foreach($rows as $r){ fputcsv($o,[$r['tanggal'],$safe($r['nama']),$r['jenis'],$safe($r['kategori']),(int)$r['jumlah'],$safe($r['keterangan'])],';');
    if($r['jenis']=='masuk')$m+=$r['jumlah']; else $k+=$r['jumlah']; }
  fputcsv($o,[],';'); fputcsv($o,['Total pemasukan','','','',(int)$m],';');
  fputcsv($o,['Total pengeluaran','','','',(int)$k],';'); fputcsv($o,['Saldo','','','',(int)($m-$k)],';');
  exit;
}
$m=$k=0; $hari=[]; $kat=[];
foreach($rows as $r){
  $d=$r['tanggal']; $hari[$d]??=['m'=>0,'k'=>0];
  if($r['jenis']=='masuk'){ $m+=$r['jumlah']; $hari[$d]['m']+=$r['jumlah']; }
  else { $k+=$r['jumlah']; $hari[$d]['k']+=$r['jumlah']; $kat[$r['kategori']]=($kat[$r['kategori']]??0)+$r['jumlah']; }
}
arsort($kat);
$users=$a?$pdo->query('SELECT id,nama FROM users ORDER BY nama')->fetchAll():[];
$qs=http_build_query(['dari'=>$dari,'sampai'=>$sampai,'user'=>$uid,'export'=>1]);
head('Laporan'); ?>
<style>@media print{nav,.np{display:none!important}body{background:#fff}}</style>
<h1>Laporan keuangan</h1>
<form method="get" class="card f np">
<div><label>Dari</label><input type="date" name="dari" value="<?=e($dari)?>"></div>
<div><label>Sampai</label><input type="date" name="sampai" value="<?=e($sampai)?>"></div>
<?php if($a): ?><div><label>Pengguna</label><select name="user"><option value="0">Semua pengguna</option>
<?php foreach($users as $u): ?><option value="<?=$u['id']?>" <?=$uid==$u['id']?'selected':''?>><?=e($u['nama'])?></option><?php endforeach; ?></select></div><?php endif; ?>
<div><button>Tampilkan</button> <a class="btn s" href="?<?=e($qs)?>">Ekspor CSV</a> <button type="button" class="btn s" onclick="print()">Cetak / PDF</button></div>
</form>
<p style="color:var(--mut)">Periode <?=e($dari)?> sampai <?=e($sampai)?> &middot; <?=count($rows)?> transaksi</p>
<div class="stat">
<div><small>Pemasukan</small><strong class="in"><?=rp($m)?></strong></div>
<div><small>Pengeluaran</small><strong class="out"><?=rp($k)?></strong></div>
<div><small>Saldo</small><strong><?=rp($m-$k)?></strong></div></div>
<?php if(!$rows): ?><div class="card">Tidak ada transaksi pada periode ini. Ubah tanggal lalu klik Tampilkan.</div><?php else: ?>
<div class="grid">
<div class="card"><b>Pemasukan dan pengeluaran per hari</b><canvas id="c1"></canvas></div>
<div class="card"><b>Pengeluaran per kategori</b><canvas id="c2"></canvas></div></div>
<div class="card wrap"><table><tr><th>Tanggal</th><?php if($a): ?><th>Pengguna</th><?php endif; ?><th>Jenis</th><th>Kategori</th><th>Jumlah</th><th>Keterangan</th></tr>
<?php foreach($rows as $r): ?><tr><td><?=e($r['tanggal'])?></td><?php if($a): ?><td><?=e($r['nama'])?></td><?php endif; ?>
<td class="<?=$r['jenis']=='masuk'?'in':'out'?>"><?=$r['jenis']=='masuk'?'Masuk':'Keluar'?></td><td><?=e($r['kategori'])?></td><td><?=rp($r['jumlah'])?></td><td><?=e($r['keterangan'])?></td></tr>
<?php endforeach; ?></table></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const h=<?=json_encode($hari)?>, kat=<?=json_encode($kat)?>, css=getComputedStyle(document.documentElement), c=n=>css.getPropertyValue(n).trim(), L=Object.keys(h);
Chart.defaults.color=c('--mut');
new Chart(c1,{type:'bar',data:{labels:L,datasets:[{label:'Masuk',data:L.map(x=>h[x].m),backgroundColor:c('--in')},{label:'Keluar',data:L.map(x=>h[x].k),backgroundColor:c('--out')}]}});
new Chart(c2,{type:'doughnut',data:{labels:Object.keys(kat),datasets:[{data:Object.values(kat),backgroundColor:['#243b6b','#c2410c','#1f7a5c','#b8860b','#7a4e9c','#2a8fa8','#8a8f3c','#9c4e5e']}]}});
</script>
<?php endif; foot();
