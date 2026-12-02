<?php require 'config.php'; checkCsrf(); $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $s=$pdo->prepare('SELECT * FROM users WHERE username=?'); $s->execute([trim($_POST['username']??'')]); $u=$s->fetch();
  if($u && password_verify($_POST['password']??'',$u['password'])){
    session_regenerate_id(true); $_SESSION['u']=['id'=>$u['id'],'nama'=>$u['nama'],'role'=>$u['role']];
    header('Location: dashboard.php'); exit;
  } $err='Username atau password salah.';
}
head('Masuk'); ?>
<div class="box card"><h1>Masuk</h1>
<?php if($err): ?><div class="msg out"><?=e($err)?></div><?php endif; ?>
<form method="post" class="f" style="grid-template-columns:1fr"><?=csrf()?>
<div><label>Username</label><input name="username" required autofocus></div>
<div><label>Password</label><input type="password" name="password" required></div>
<button>Masuk</button></form>
<p><a href="register.php">Belum punya akun? Daftar</a></p></div>
<?php foot();
