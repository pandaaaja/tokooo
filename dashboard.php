<?php require 'config.php'; need();
$a=isAdmin(); $w=$a?'1=1':'user_id='.(int)me()['id'];
$t=$pdo->query("SELECT COALESCE(SUM(IF(jenis='masuk',jumlah,0)),0) m, COALESCE(SUM(IF(jenis='keluar',jumlah,0)),0) k, COUNT(*) n FROM transaksi WHERE $w")->fetch();
$bul=$pdo->query("SELECT DATE_FORMAT(tanggal,'%Y-%m') b, SUM(IF(jenis='masuk',jumlah,0)) m, SUM(IF(jenis='keluar',jumlah,0)) k
  FROM transaksi WHERE $w AND tanggal>=DATE_FORMAT(DATE_SUB(CURDATE(),INTERVAL 5 MONTH),'%Y-%m-01') GROUP BY b ORDER BY b")->fetchAll();
$kat=$pdo->query("SELECT kategori, SUM(jumlah) s FROM transaksi WHERE $w AND jenis='keluar' GROUP BY kategori ORDER BY s DESC LIMIT 8")->fetchAll();
$per=$a?$pdo->query("SELECT u.nama, COALESCE(SUM(IF(t.jenis='masuk',t.jumlah,-t.jumlah)),0) s FROM users u LEFT JOIN transaksi t ON t.user_id=u.id GROUP BY u.id ORDER BY s DESC")->fetchAll():[];
$jmlUser=$a?$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn():0;
head('Dashboard'); ?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px"><h1><?=$a?'Dashboard admin (semua pengguna)':'Dashboard saya'?></h1><a class="btn s" href="laporan.php">Laporan dan ekspor CSV</a></div>
<div class="stat">
<div><small>Pemasukan</small><strong class="in"><?=rp($t['m'])?></strong></div>
<div><small>Pengeluaran</small><strong class="out"><?=rp($t['k'])?></strong></div>
<div><small>Saldo</small><strong><?=rp($t['m']-$t['k'])?></strong></div>
<?php if($a): ?><div><small>Jumlah pengguna</small><strong><?=$jmlUser?></strong></div><?php else: ?><div><small>Jumlah transaksi</small><strong><?=$t['n']?></strong></div><?php endif; ?>
</div>
<?php if(!$t['n']): ?><div class="card">Belum ada transaksi. <a href="transaksi.php">Catat transaksi pertama</a>.</div><?php endif; ?>
<div class="grid">
<div class="card"><b>Pemasukan vs pengeluaran (6 bulan)</b><canvas id="c1"></canvas></div>
<div class="card"><b>Pengeluaran per kategori</b><canvas id="c2"></canvas></div>
<?php if($a): ?><div class="card" style="grid-column:1/-1"><b>Saldo bersih per pengguna</b><canvas id="c3" height="90"></canvas></div><?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const bul=<?=json_encode($bul)?>, kat=<?=json_encode($kat)?>, per=<?=json_encode($per)?>;
const css=getComputedStyle(document.documentElement), c=n=>css.getPropertyValue(n).trim();
Chart.defaults.color=c('--mut');
new Chart(c1,{type:'bar',data:{labels:bul.map(x=>x.b),datasets:[
 {label:'Masuk',data:bul.map(x=>+x.m),backgroundColor:c('--in')},
 {label:'Keluar',data:bul.map(x=>+x.k),backgroundColor:c('--out')}]}});
new Chart(c2,{type:'doughnut',data:{labels:kat.map(x=>x.kategori),datasets:[{data:kat.map(x=>+x.s),
 backgroundColor:['#243b6b','#c2410c','#1f7a5c','#b8860b','#7a4e9c','#2a8fa8','#8a8f3c','#9c4e5e']}]}});
<?php if($a): ?>new Chart(c3,{type:'bar',data:{labels:per.map(x=>x.nama),datasets:[{label:'Saldo',data:per.map(x=>+x.s),backgroundColor:c('--pri')}]}});<?php endif; ?>
</script>
<?php foot();
