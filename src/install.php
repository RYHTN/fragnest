<?php
require __DIR__ . '/lib.php';
$tok = getenv('INSTALL_TOKEN');
if ($tok && !hash_equals($tok, (string)($_GET['t'] ?? ''))) { http_response_code(403); exit('Yetkisiz'); }
$db = db();
if ($db->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) { http_response_code(403); exit('Kurulum tamamlanmış. Bu dosyayı sil.'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $n = trim($_POST['name'] ?? ''); $p = (string)($_POST['pass'] ?? '');
  if (!preg_match('/^[\w.\-]{3,24}$/', $n)) $err = 'Kullanıcı adı 3-24 karakter (harf, rakam, . _ -)';
  elseif (strlen($p) < 10) $err = 'Şifre en az 10 karakter olmalı';
  else {
    $db->prepare('INSERT INTO users(name,hash,role,created) VALUES(?,?,?,?)')->execute([$n, password_hash($p, PASSWORD_DEFAULT), 'admin', time()]);
    $s = $db->prepare('INSERT INTO servers(name,note,addr,monitor,pos) VALUES(?,?,?,?,?)');
    foreach ([['Minecraft', 'Survival', 'mc.fragnest.com.tr', 7], ['Pterodactyl', 'Oyun paneli', 'panel.fragnest.com.tr', 2], ['Web sitesi', 'CyberPanel', 'fragnest.com.tr', 5]] as $i => $r) $s->execute([...$r, $i]);
    @mkdir(__DIR__ . '/radio', 0755, true);
    exit('Hazır. install.php dosyasını SİL, sonra /admin.php adresinden giriş yap.');
  }
}
?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kurulum</title>
<body style="background:#000;color:#f2f2f2;font:1.2rem Georgia,serif;max-width:26rem;margin:4rem auto;padding:0 1rem">
<h1 style="font-weight:400">fragnest kurulum</h1><p>İlk yönetici hesabını oluştur.</p><p style="color:#ccc"><?= htmlspecialchars($err) ?></p>
<form method="post"><p><input name="name" placeholder="kullanıcı adı" required style="width:100%;padding:.5rem;font:inherit"></p>
<p><input name="pass" type="password" placeholder="şifre (en az 10 karakter)" required style="width:100%;padding:.5rem;font:inherit"></p>
<button style="padding:.4rem 1.2rem;font:inherit">Oluştur</button></form>
