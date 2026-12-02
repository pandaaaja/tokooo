<?php
// Jalankan sekali: http://localhost/toko_keuangan/setup.php
$h=getenv('MYSQLHOST')?:'localhost'; $po=getenv('MYSQLPORT')?:'3306'; $db=getenv('MYSQLDATABASE')?:'toko_keuangan';
$pdo = new PDO("mysql:host=$h;port=$po;charset=utf8mb4",getenv('MYSQLUSER')?:'root',getenv('MYSQLPASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4");
$pdo->exec("USE `$db`");
$pdo->exec("CREATE TABLE IF NOT EXISTS users(
  id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL, role ENUM('admin','user') NOT NULL DEFAULT 'user', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE IF NOT EXISTS transaksi(
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tanggal DATE NOT NULL,
  jenis ENUM('masuk','keluar') NOT NULL, kategori VARCHAR(60) NOT NULL, jumlah DECIMAL(15,2) NOT NULL,
  keterangan VARCHAR(255) DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)");
$s=$pdo->prepare("SELECT COUNT(*) FROM users WHERE username='admin'"); $s->execute();
if(!$s->fetchColumn()){
  $pdo->prepare("INSERT INTO users(nama,username,password,role) VALUES('Administrator','admin',?,'admin')")
      ->execute([password_hash('admin123',PASSWORD_DEFAULT)]);
}
echo 'Setup selesai. <a href="login.php">Masuk</a> dengan username <b>admin</b>, password <b>admin123</b> (segera ganti). Hapus file setup.php setelah ini.';
