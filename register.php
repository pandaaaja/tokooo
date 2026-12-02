<?php require 'config.php'; checkCsrf(); $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $n=trim($_POST['nama']??''); $un=trim($_POST['username']??''); $pw=$_POST['password']??'';
  if(!$n||!preg_match('/^[a-zA-Z0-9_]{3,30}$/',$un)||strlen($pw)<6) $err='Isi semua kolom. Username 3-30 karakter (huruf, angka, _), password minimal 6 karakter.';
  else try{
    $pdo->prepare("INSERT INTO users(nama,username,password) VALUES(?,?,?)")->execute([$n,$un,password_hash($pw,PASSWORD_DEFAULT)]);
    header('Location: login.php'); exit;
  }catch(Exception $x){ $err='Username sudah dipakai.'; }
}
head('Daftar'); ?>
<div class="box card"><h1>Daftar</h1>
<?php if($err): ?><div class="msg out"><?=e($err)?></div><?php endif; ?>
<form method="post" class="f" style="grid-template-columns:1fr"><?=csrf()?>
<div><label>Nama</label><input name="nama" required></div>
<div><label>Username</label><input name="username" required></div>
<div><label>Password</label><input type="password" name="password" required></div>
<button>Buat akun</button></form>
<p><a href="login.php">Sudah punya akun? Masuk</a></p></div>
<?php foot();
