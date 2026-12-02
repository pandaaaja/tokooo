<?php require 'config.php'; need(); checkCsrf(); $a=isAdmin(); $uid=(int)me()['id'];
$own=$a?'1=1':'user_id='.$uid; $msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(($_POST['aksi']??'')==='hapus'){
    $pdo->prepare("DELETE FROM transaksi WHERE id=? AND $own")->execute([(int)$_POST['id']]); $msg='Transaksi dihapus.';
  } else {
    $d=[$_POST['tanggal'],$_POST['jenis']==='keluar'?'keluar':'masuk',trim($_POST['kategori']),max(0,(float)$_POST['jumlah']),trim($_POST['keterangan'])];
    if(!empty($_POST['id'])){
      $pdo->prepare("UPDATE transaksi SET tanggal=?,jenis=?,kategori=?,jumlah=?,keterangan=? WHERE id=? AND $own")->execute([...$d,(int)$_POST['id']]);
      $msg='Transaksi diperbarui.';
    } else {
      $pdo->prepare("INSERT INTO transaksi(tanggal,jenis,kategori,jumlah,keterangan,user_id) VALUES(?,?,?,?,?,?)")->execute([...$d,$uid]);
      $msg='Transaksi disimpan.';
    }
  }
}
$edit=null;
if(isset($_GET['edit'])){ $s=$pdo->prepare("SELECT * FROM transaksi WHERE id=? AND $own"); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }
$rows=$pdo->query("SELECT t.*,u.nama FROM transaksi t JOIN users u ON u.id=t.user_id WHERE ".($a?'1=1':"t.user_id=$uid")." ORDER BY t.tanggal DESC,t.id DESC LIMIT 200")->fetchAll();
if(isset($_GET['export'])){
  $q=$pdo->query("SELECT t.*,u.nama FROM transaksi t JOIN users u ON u.id=t.user_id WHERE ".($a?'1=1':"t.user_id=$uid")." ORDER BY t.tanggal,t.id");
  $safe=fn($v)=>preg_match('/^[=+\-@]/',(string)$v)?"'".$v:$v;
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="transaksi_'.date('Ymd').'.csv"');
  $o=fopen('php://output','w'); fwrite($o,"\xEF\xBB\xBF"); fputcsv($o,['Tanggal','Pengguna','Jenis','Kategori','Jumlah','Keterangan'],';');
  foreach($q as $r) fputcsv($o,[$r['tanggal'],$safe($r['nama']),$r['jenis'],$safe($r['kategori']),(int)$r['jumlah'],$safe($r['keterangan'])],';');
  exit;
}
head('Transaksi'); ?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px"><h1><?=$a?'Semua transaksi':'Transaksi saya'?></h1><a class="btn s" href="?export=1">Ekspor CSV</a></div>
<?php if($msg): ?><div class="msg"><?=e($msg)?></div><?php endif; ?>
<form method="post" class="card f"><?=csrf()?><input type="hidden" name="id" value="<?=e($edit['id']??'')?>">
<div><label>Tanggal</label><input type="date" name="tanggal" required value="<?=e($edit['tanggal']??date('Y-m-d'))?>"></div>
<div><label>Jenis</label><select name="jenis"><option value="masuk" <?=($edit['jenis']??'')=='masuk'?'selected':''?>>Pemasukan</option><option value="keluar" <?=($edit['jenis']??'')=='keluar'?'selected':''?>>Pengeluaran</option></select></div>
<div><label>Kategori</label><input name="kategori" required placeholder="Penjualan, Stok, Gaji..." value="<?=e($edit['kategori']??'')?>"></div>
<div><label>Jumlah (Rp)</label><input type="number" name="jumlah" min="0" step="1" required value="<?=e($edit['jumlah']??'')?>"></div>
<div><label>Keterangan</label><input name="keterangan" value="<?=e($edit['keterangan']??'')?>"></div>
<div><button><?=$edit?'Simpan perubahan':'Simpan transaksi'?></button> <?php if($edit): ?><a class="btn s" href="transaksi.php">Batal</a><?php endif; ?></div>
</form>
<div class="card wrap"><table><tr><th>Tanggal</th><?php if($a): ?><th>Pengguna</th><?php endif; ?><th>Jenis</th><th>Kategori</th><th>Jumlah</th><th>Keterangan</th><th></th></tr>
<?php foreach($rows as $r): ?><tr><td><?=e($r['tanggal'])?></td><?php if($a): ?><td><?=e($r['nama'])?></td><?php endif; ?>
<td class="<?=$r['jenis']=='masuk'?'in':'out'?>"><?=$r['jenis']=='masuk'?'Masuk':'Keluar'?></td><td><?=e($r['kategori'])?></td><td><?=rp($r['jumlah'])?></td><td><?=e($r['keterangan'])?></td>
<td><a class="btn s" href="?edit=<?=$r['id']?>">Ubah</a>
<form method="post" style="display:inline" onsubmit="return confirm('Hapus transaksi ini?')"><?=csrf()?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="d btn">Hapus</button></form></td></tr>
<?php endforeach; if(!$rows) echo '<tr><td colspan="7">Belum ada transaksi.</td></tr>'; ?></table></div>
<?php foot();
