<?php
session_start();
$DB = ['host'=>getenv('MYSQLHOST')?:'localhost','port'=>getenv('MYSQLPORT')?:'3306','name'=>getenv('MYSQLDATABASE')?:'toko_keuangan','user'=>getenv('MYSQLUSER')?:'root','pass'=>getenv('MYSQLPASSWORD')?:''];
try {
  $pdo = new PDO("mysql:host={$DB['host']};port={$DB['port']};dbname={$DB['name']};charset=utf8mb4", $DB['user'], $DB['pass'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
} catch (Exception $ex) { die('Database belum siap. Buka <a href="setup.php">setup.php</a> dulu.'); }
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n){ return 'Rp '.number_format((float)$n, 0, ',', '.'); }
function me(){ return $_SESSION['u'] ?? null; }
function isAdmin(){ return me() && me()['role']==='admin'; }
function need($admin=false){
  if(!me()){ header('Location: login.php'); exit; }
  if($admin && !isAdmin()){ http_response_code(403); exit('Akses ditolak.'); }
}
function csrf(){ if(empty($_SESSION['t'])) $_SESSION['t']=bin2hex(random_bytes(16)); return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">'; }
function checkCsrf(){ if($_SERVER['REQUEST_METHOD']==='POST' && (($_POST['t']??'')!==($_SESSION['t']??'x'))) exit('Token tidak valid.'); }
function head($title){ $u=me(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> - Kas Toko</title>
<style>
:root{--bg:#f4f5f0;--ink:#1d2a2f;--mut:#6b777b;--line:#dcdfd6;--in:#1f7a5c;--out:#c2410c;--pri:#243b6b;--card:#fff}
@media(prefers-color-scheme:dark){:root{--bg:#161b1d;--ink:#e8ece9;--mut:#93a0a4;--line:#2c3538;--in:#4cc39a;--out:#f08a5d;--pri:#8fa9e8;--card:#1f2629}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 "Segoe UI",system-ui,sans-serif}
nav{display:flex;gap:18px;align-items:center;padding:12px 24px;background:var(--card);border-bottom:1px solid var(--line);flex-wrap:wrap}
nav b{font-size:17px;margin-right:auto}nav a{color:var(--ink);text-decoration:none}nav a:hover,nav a.on{color:var(--pri);font-weight:600}
main{max-width:1100px;margin:24px auto;padding:0 16px}h1{margin:0 0 16px;font-size:24px}
.card{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:16px;margin-bottom:16px}
.grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}
.stat{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-bottom:16px}
.stat div{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:14px}.stat small{color:var(--mut)}.stat strong{display:block;font-size:22px}
.in{color:var(--in)}.out{color:var(--out)}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px;border-bottom:1px solid var(--line)}th{color:var(--mut);font-weight:600}
.wrap{overflow-x:auto}
input,select,textarea{width:100%;padding:8px;border:1px solid var(--line);border-radius:6px;background:var(--bg);color:var(--ink);font:inherit}
label{display:block;font-size:13px;color:var(--mut);margin-bottom:4px}
.f{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end}
button,.btn{background:var(--pri);color:#fff;border:0;border-radius:6px;padding:8px 14px;cursor:pointer;font:inherit;text-decoration:none;display:inline-block}
.btn.s{background:transparent;color:var(--pri);border:1px solid var(--pri)}.btn.d{background:var(--out)}
button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid var(--pri);outline-offset:2px}
.msg{padding:10px 14px;border-radius:6px;margin-bottom:12px;background:var(--card);border:1px solid var(--line)}
.box{max-width:380px;margin:8vh auto}
</style></head><body>
<?php if($u): $p=basename($_SERVER['PHP_SELF']); ?>
<nav><b>Kas Toko</b>
<a class="<?=$p=='dashboard.php'?'on':''?>" href="dashboard.php">Dashboard</a>
<a class="<?=$p=='transaksi.php'?'on':''?>" href="transaksi.php">Transaksi</a>
<a class="<?=$p=='laporan.php'?'on':''?>" href="laporan.php">Laporan</a>
<?php if(isAdmin()): ?><a class="<?=$p=='users.php'?'on':''?>" href="users.php">Kelola pengguna</a><?php endif; ?>
<span style="color:var(--mut)"><?=e($u['nama'])?> (<?=e($u['role'])?>)</span><a href="logout.php">Keluar</a></nav>
<?php endif; ?><main>
<?php }
function foot(){ echo '</main></body></html>'; }
