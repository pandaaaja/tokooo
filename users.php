<?php require 'config.php'; need(true); checkCsrf(); $msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $aksi=$_POST['aksi']??''; $id=(int)($_POST['id']??0);
  try{
    if($aksi==='tambah'){
      $pdo->prepare("INSERT INTO users(nama,username,password,role) VALUES(?,?,?,?)")->execute([trim($_POST['nama']),trim($_POST['username']),password_hash($_POST['password'],PASSWORD_DEFAULT),$_POST['role']==='admin'?'admin':'user']); $msg='Pengguna ditambahkan.';
    } elseif($aksi==='reset' && strlen($_POST['password'])>=6){
      $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($_POST['password'],PASSWORD_DEFAULT),$id]); $msg='Password diperbarui.';
    } elseif($aksi==='role' && $id!=me()['id']){
      $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$_POST['role']==='admin'?'admin':'user',$id]); $msg='Peran diperbarui.';
    } elseif($aksi==='hapus' && $id!=me()['id']){
      $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]); $msg='Pengguna dan transaksinya dihapus.';
    } else $msg='Aksi tidak dapat dilakukan.';
  }catch(Exception $x){ $msg='Gagal: username mungkin sudah dipakai.'; }
}
$us=$pdo->query("SELECT u.*,COUNT(t.id) n FROM users u LEFT JOIN transaksi t ON t.user_id=u.id GROUP BY u.id ORDER BY u.id")->fetchAll();
if(isset($_GET['export'])){
  $safe=fn($v)=>preg_match('/^[=+\-@]/',(string)$v)?"'".$v:$v;
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="pengguna_'.date('Ymd').'.csv"');
  $o=fopen('php://output','w'); fwrite($o,"\xEF\xBB\xBF"); fputcsv($o,['Nama','Username','Peran','Jumlah transaksi','Terdaftar'],';');
  foreach($us as $u) fputcsv($o,[$safe($u['nama']),$safe($u['username']),$u['role'],$u['n'],$u['created_at']],';');
  exit;
}
head('Kelola pengguna'); ?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px"><h1>Kelola pengguna</h1><a class="btn s" href="?export=1">Ekspor CSV</a></div>
<?php if($msg): ?><div class="msg"><?=e($msg)?></div><?php endif; ?>
<form method="post" class="card f"><?=csrf()?><input type="hidden" name="aksi" value="tambah">
<div><label>Nama</label><input name="nama" required></div><div><label>Username</label><input name="username" required></div>
<div><label>Password</label><input type="password" name="password" minlength="6" required></div>
<div><label>Peran</label><select name="role"><option value="user">User</option><option value="admin">Admin</option></select></div>
<div><button>Tambah pengguna</button></div></form>
<div class="card wrap"><table><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Transaksi</th><th>Ubah peran</th><th>Reset password</th><th></th></tr>
<?php foreach($us as $u): $self=$u['id']==me()['id']; ?><tr><td><?=e($u['nama'])?></td><td><?=e($u['username'])?></td><td><?=e($u['role'])?></td><td><?=$u['n']?></td>
<td><?php if(!$self): ?><form method="post" style="display:flex;gap:6px"><?=csrf()?><input type="hidden" name="aksi" value="role"><input type="hidden" name="id" value="<?=$u['id']?>">
<select name="role"><option value="user" <?=$u['role']=='user'?'selected':''?>>User</option><option value="admin" <?=$u['role']=='admin'?'selected':''?>>Admin</option></select><button class="s btn">Simpan</button></form><?php else: ?>Akun Anda<?php endif; ?></td>
<td><form method="post" style="display:flex;gap:6px"><?=csrf()?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?=$u['id']?>"><input type="password" name="password" placeholder="Baru (min 6)" minlength="6" required><button class="s btn">Reset</button></form></td>
<td><?php if(!$self): ?><form method="post" onsubmit="return confirm('Hapus pengguna beserta semua transaksinya?')"><?=csrf()?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=$u['id']?>"><button class="d btn">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></table></div>
<?php foot();
