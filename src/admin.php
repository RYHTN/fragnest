<?php
require __DIR__ . '/lib.php';
boot();
const ROLES = ['admin', 'editor', 'dj'];
function cut(string $s, int $n): string { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); }
function inp(): array { return json_decode(file_get_contents('php://input'), true) ?: []; }
function need(?array $u, array $roles = []): array {
  if (!$u) throw new RuntimeException('Giriş gerekli');
  if ($roles && !in_array($u['role'], $roles, true)) throw new RuntimeException('Bu işlem için yetkin yok');
  return $u;
}
function run(string $a) {
  $db = db(); $u = user();
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? ''))
    throw new RuntimeException('Oturum süresi doldu, sayfayı yenile');
  $b = inp();
  switch ($a) {
    case 'login':
      $ip = ip();
      $db->prepare('DELETE FROM attempts WHERE t<?')->execute([time() - 600]);
      $c = $db->prepare('SELECT COUNT(*) FROM attempts WHERE ip=?'); $c->execute([$ip]);
      if ($c->fetchColumn() >= 5) throw new RuntimeException('Çok fazla deneme. 10 dakika sonra tekrar dene.');
      $q = $db->prepare('SELECT * FROM users WHERE name=?'); $q->execute([trim($b['name'] ?? '')]);
      $r = $q->fetch(PDO::FETCH_ASSOC);
      if (!$r || !password_verify((string)($b['pass'] ?? ''), $r['hash'])) {
        $db->prepare('INSERT INTO attempts VALUES(?,?)')->execute([$ip, time()]); usleep(400000);
        throw new RuntimeException('Kullanıcı adı veya şifre yanlış');
      }
      $db->prepare('DELETE FROM attempts WHERE ip=?')->execute([$ip]);
      session_regenerate_id(true); $_SESSION['uid'] = (int)$r['id'];
      return ['ok' => 1];
    case 'logout': session_destroy(); return ['ok' => 1];
    case 'passchange':
      need($u); $q = $db->prepare('SELECT hash FROM users WHERE id=?'); $q->execute([$u['id']]);
      if (!password_verify((string)($b['old'] ?? ''), (string)$q->fetchColumn())) throw new RuntimeException('Eski şifre yanlış');
      if (strlen((string)($b['new'] ?? '')) < 10) throw new RuntimeException('Yeni şifre en az 10 karakter olmalı');
      $db->prepare('UPDATE users SET hash=? WHERE id=?')->execute([password_hash($b['new'], PASSWORD_DEFAULT), $u['id']]);
      return ['ok' => 1];

    case 'tlist':
      need($u);
      $o = $db->query('SELECT t.id,t.title,t.duration,t.user_id,u.name AS who FROM tracks t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.id DESC')->fetchAll(PDO::FETCH_ASSOC);
      foreach ($o as &$r) $r['can'] = $u['role'] !== 'dj' || (int)$r['user_id'] === (int)$u['id'];
      return $o;
    case 'tupload':
      need($u);
      $f = $_FILES['file'] ?? null;
      if (!$f || (int)$f['error'] !== UPLOAD_ERR_OK) $codes = [UPLOAD_ERR_INI_SIZE => 'dosya PHP upload_max_filesize sınırını aşıyor', UPLOAD_ERR_FORM_SIZE => 'dosya çok büyük', UPLOAD_ERR_PARTIAL => 'dosya yarım geldi', UPLOAD_ERR_NO_FILE => 'dosya gelmedi (post_max_size aşılmış olabilir)', UPLOAD_ERR_NO_TMP_DIR => 'geçici klasör yok', UPLOAD_ERR_CANT_WRITE => 'diske yazılamadı', UPLOAD_ERR_EXTENSION => 'bir PHP uzantısı yüklemeyi durdurdu'];
        throw new RuntimeException('Yükleme başarısız: ' . ($codes[(int)($f['error'] ?? UPLOAD_ERR_NO_FILE)] ?? 'bilinmeyen hata') . ' [kod ' . ($f['error'] ?? 'yok') . ', tmp=' . (ini_get('upload_tmp_dir') ?: sys_get_temp_dir()) . ']' . ' (sınırlar: upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ')');
      $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
      if (!in_array($ext, ['mp3', 'm4a', 'aac', 'ogg', 'wav'], true)) throw new RuntimeException('Sadece mp3, m4a, aac, ogg, wav');
      $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
      if (!preg_match('~^(audio/|video/mp4|application/ogg)~', (string)$mime)) throw new RuntimeException('Bu dosya ses dosyası gibi görünmüyor (' . $mime . ')');
      $dur = (float)($_POST['duration'] ?? 0);
      if ($dur < 1 || $dur > 7200) throw new RuntimeException('Süre okunamadı');
      $title = trim(strip_tags($_POST['title'] ?? '')) ?: pathinfo($f['name'], PATHINFO_FILENAME);
      $name = bin2hex(random_bytes(8)) . '.' . $ext;
      if (!is_dir(__DIR__ . '/radio')) mkdir(__DIR__ . '/radio', 0755, true);
      if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/radio/' . $name)) throw new RuntimeException('Dosya kaydedilemedi');
      chmod(__DIR__ . '/radio/' . $name, 0644);
      try { $db->prepare('INSERT INTO tracks(file,title,duration,user_id,created) VALUES(?,?,?,?,?)')->execute([$name, cut($title, 120), round($dur, 2), $u['id'], time()]); }
      catch (Throwable $e) { @unlink(__DIR__ . '/radio/' . $name); throw $e; }
      return ['ok' => 1];
    case 'tdelete':
      need($u); $q = $db->prepare('SELECT * FROM tracks WHERE id=?'); $q->execute([(int)($b['id'] ?? 0)]); $r = $q->fetch(PDO::FETCH_ASSOC);
      if (!$r) throw new RuntimeException('Parça yok');
      if ($u['role'] === 'dj' && (int)$r['user_id'] !== (int)$u['id']) throw new RuntimeException('Sadece kendi yüklediğin parçayı silebilirsin');
      @unlink(__DIR__ . '/radio/' . basename($r['file']));
      $db->prepare('DELETE FROM tracks WHERE id=?')->execute([$r['id']]); return ['ok' => 1];

    case 'slist': need($u, ['admin', 'editor']); return $db->query('SELECT * FROM servers ORDER BY pos,id')->fetchAll(PDO::FETCH_ASSOC);
    case 'ssave':
      need($u, ['admin', 'editor']);
      $n = trim($b['name'] ?? ''); $ad = trim($b['addr'] ?? '');
      if ($n === '' || $ad === '') throw new RuntimeException('Ad ve adres zorunlu');
      $v = [cut($n, 40), cut(trim($b['note'] ?? ''), 60), cut($ad, 100), (int)($b['monitor'] ?? 0), (int)($b['pos'] ?? 0)];
      if (!empty($b['id'])) $db->prepare('UPDATE servers SET name=?,note=?,addr=?,monitor=?,pos=? WHERE id=?')->execute([...$v, (int)$b['id']]);
      else $db->prepare('INSERT INTO servers(name,note,addr,monitor,pos) VALUES(?,?,?,?,?)')->execute($v);
      return ['ok' => 1];
    case 'sdelete': need($u, ['admin', 'editor']); $db->prepare('DELETE FROM servers WHERE id=?')->execute([(int)($b['id'] ?? 0)]); return ['ok' => 1];

    case 'gget': need($u, ['admin']);
      return ['mc_addr' => setting('mc_addr', 'mc.fragnest.com.tr'), 'mc_monitor' => setting('mc_monitor', '7'), 'radio_title' => setting('radio_title', 'fragnest radyo'),
              'radio_text' => setting('radio_text', ''), 'links' => setting('links', "Discord | https://discord.gg/\nDurum sayfası | https://status.fragnest.com.tr")];
    case 'gset': need($u, ['admin']);
      foreach (['mc_addr', 'mc_monitor', 'radio_title', 'radio_text', 'links'] as $k) if (isset($b[$k])) put($k, cut(trim((string)$b[$k]), 2000));
      return ['ok' => 1];

    case 'ulist': need($u, ['admin']); return $db->query('SELECT id,name,role,created FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    case 'uadd': need($u, ['admin']);
      $n = trim($b['name'] ?? ''); $r = $b['role'] ?? 'dj';
      if (!preg_match('/^[\w.\-]{3,24}$/', $n)) throw new RuntimeException('Kullanıcı adı 3-24 karakter (harf, rakam, . _ -)');
      if (strlen((string)($b['pass'] ?? '')) < 10) throw new RuntimeException('Şifre en az 10 karakter olmalı');
      if (!in_array($r, ROLES, true)) throw new RuntimeException('Geçersiz rol');
      try { $db->prepare('INSERT INTO users(name,hash,role,created) VALUES(?,?,?,?)')->execute([$n, password_hash($b['pass'], PASSWORD_DEFAULT), $r, time()]); }
      catch (PDOException $e) { throw new RuntimeException('Bu kullanıcı adı zaten var'); }
      return ['ok' => 1];
    case 'urole': case 'upass': case 'udel':
      need($u, ['admin']); $id = (int)($b['id'] ?? 0);
      $admins = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
      $q = $db->prepare('SELECT role FROM users WHERE id=?'); $q->execute([$id]); $cur = $q->fetchColumn();
      if ($cur === false) throw new RuntimeException('Kullanıcı yok');
      if ($a === 'upass') {
        if (strlen((string)($b['pass'] ?? '')) < 10) throw new RuntimeException('Şifre en az 10 karakter olmalı');
        $db->prepare('UPDATE users SET hash=? WHERE id=?')->execute([password_hash($b['pass'], PASSWORD_DEFAULT), $id]);
      } else {
        if ($cur === 'admin' && $admins <= 1) throw new RuntimeException('Son yöneticiyi değiştiremez ya da silemezsin');
        if ($a === 'udel') { if ($id === (int)$u['id']) throw new RuntimeException('Kendini silemezsin'); $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]); }
        else { if (!in_array($b['role'] ?? '', ROLES, true)) throw new RuntimeException('Geçersiz rol'); $db->prepare('UPDATE users SET role=? WHERE id=?')->execute([$b['role'], $id]); }
      }
      return ['ok' => 1];
  }
  throw new RuntimeException('Bilinmeyen işlem');
}
if (isset($_GET['api'])) {
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  try { echo json_encode(run((string)$_GET['api']), JSON_UNESCAPED_UNICODE); }
  catch (RuntimeException $e) { http_response_code(400); echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE); }
  catch (Throwable $e) { http_response_code(500); echo json_encode(['error' => 'Sunucu hatası']); }
  exit;
}
header('Cache-Control: no-store'); header('X-Frame-Options: DENY'); header('X-Robots-Tag: noindex');
$me = user();
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>fragnest yönetim</title>
<link href="https://fonts.googleapis.com/css2?family=Pirata+One&family=Cormorant+Garamond:wght@500;700&display=swap" rel="stylesheet">
<style>
:root{--fg:#f2f2f2;--mute:#8f8f8f;--line:#3b3b3b;--d:"Pirata One",Georgia,serif;color-scheme:dark}
*{box-sizing:border-box;border-radius:0}body{margin:0;background:#000;color:var(--fg);font:500 1.1rem/1.5 "Cormorant Garamond",Georgia,serif}
.w{max-width:56rem;margin:0 auto;padding:1.2rem}h1,h2{font:400 2rem var(--d);margin:.2rem 0 1rem}h2{font-size:1.6rem}
.top{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem;border-bottom:1px solid var(--line);padding-bottom:.6rem;margin-bottom:1rem}
.tabs{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1.2rem}.tabs button.on{background:var(--fg);color:#000}
button,input,select,textarea{font:inherit;color:var(--fg);background:#000;border:1px solid var(--fg);padding:.25rem .7rem}
button{cursor:pointer;transition:.2s}button:hover{background:var(--fg);color:#000}textarea{width:100%;min-height:5rem}
input,select{min-width:0}.f{display:flex;gap:.5rem;flex-wrap:wrap;margin:.6rem 0}.f input{flex:1 1 9rem}
table{width:100%;border-collapse:collapse}td,th{padding:.45rem .4rem;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}th{color:var(--mute);font-weight:500}
.mute{color:var(--mute)}#msg{min-height:1.6rem;border:1px solid var(--line);padding:.3rem .7rem;margin-bottom:1rem}
.tab{display:none}.tab.on{display:block}.box{max-width:24rem;margin:5rem auto}.box input{width:100%;margin:.4rem 0}
</style></head><body><div class="w">
<?php if (!$me): ?>
<div class="box"><h1>fragnest</h1><p class="mute">Yönetim girişi</p><div id="msg"></div>
<input id="ln" placeholder="kullanıcı adı" autocomplete="username"><input id="lp" type="password" placeholder="şifre" autocomplete="current-password">
<button id="lb">Giriş yap</button></div>
<?php else: ?>
<div class="top"><h1>yönetim</h1><span><?= htmlspecialchars($me['name']) ?> <span class="mute">(<?= $me['role'] ?>)</span> <button id="pw">Şifremi değiştir</button> <button id="lo">Çıkış</button></span></div>
<div id="msg"></div><div class="tabs" id="tabs"></div>
<div class="tab" id="t-tracks"><h2>Şarkılar</h2>
 <div class="f"><input type="file" id="files" accept=".mp3,.m4a,.aac,.ogg,.wav" multiple><button id="up">Yükle</button></div>
 <table><thead><tr><th>Başlık</th><th>Süre</th><th>Ekleyen</th><th></th></tr></thead><tbody id="tl"></tbody></table></div>
<div class="tab" id="t-servers"><h2>Sunucular</h2>
 <div class="f"><input id="sn" placeholder="ad"><input id="so" placeholder="açıklama"><input id="sa" placeholder="adres"><input id="sm" type="number" placeholder="Kuma ID" style="max-width:7rem"><input id="sp" type="number" placeholder="sıra" style="max-width:5rem"><button id="ss">Kaydet</button></div>
 <input type="hidden" id="sid"><table><thead><tr><th>Ad</th><th>Adres</th><th>Kuma</th><th></th></tr></thead><tbody id="sl"></tbody></table></div>
<div class="tab" id="t-set"><h2>Ayarlar</h2>
 <div class="f"><input id="g1" placeholder="Minecraft adresi"><input id="g2" type="number" placeholder="Minecraft Kuma ID"></div>
 <div class="f"><input id="g3" placeholder="Radyo başlığı"></div><div class="f"><input id="g4" placeholder="Radyo açıklaması"></div>
 <p class="mute">Bağlantılar (her satır: Etiket | https://adres)</p><textarea id="g5"></textarea><div class="f"><button id="gs">Kaydet</button></div></div>
<div class="tab" id="t-users"><h2>Kullanıcılar</h2>
 <div class="f"><input id="un" placeholder="kullanıcı adı"><input id="up2" type="password" placeholder="şifre (10+)"><select id="ur"><option>dj</option><option>editor</option><option>admin</option></select><button id="ua">Ekle</button></div>
 <p class="mute">dj: sadece şarkı ekler, kendi şarkısını siler · editor: şarkı ve sunucu · admin: her şey</p>
 <table><thead><tr><th>Ad</th><th>Rol</th><th></th></tr></thead><tbody id="ul"></tbody></table></div>
<script>
const CSRF=<?= json_encode($_SESSION['csrf']) ?>, ME=<?= json_encode($me) ?>;
<?php endif; ?>
<?php if (!$me): ?><script>const CSRF=<?= json_encode($_SESSION['csrf']) ?>;<?php endif; ?>
const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const say=(t,bad)=>{const m=$('#msg');if(m)m.textContent=(bad?'Hata: ':'')+t};
async function api(a,body,form){const r=await fetch('?api='+a,{method:body?'POST':'GET',headers:Object.assign({'X-CSRF':CSRF},form?{}:{'Content-Type':'application/json'}),body:form?body:(body?JSON.stringify(body):undefined)});
 const j=await r.json();if(!r.ok)throw new Error(j.error||'Hata');return j}
const go=async(f)=>{try{await f()}catch(e){say(e.message,1)}};
const fmt=s=>Math.floor(s/60)+':'+String(Math.floor(s%60)).padStart(2,'0');
if(typeof ME==='undefined'){
 const login=()=>go(async()=>{await api('login',{name:$('#ln').value,pass:$('#lp').value});location.reload()});
 $('#lb').onclick=login;$('#lp').onkeydown=e=>{if(e.key==='Enter')login()};
}else{
 const tabs=[['tracks','Şarkılar',['admin','editor','dj']],['servers','Sunucular',['admin','editor']],['set','Ayarlar',['admin']],['users','Kullanıcılar',['admin']]].filter(t=>t[2].includes(ME.role));
 const show=id=>{document.querySelectorAll('.tab').forEach(e=>e.classList.toggle('on',e.id==='t-'+id));document.querySelectorAll('#tabs button').forEach(b=>b.classList.toggle('on',b.dataset.t===id));
  ({tracks:lt,servers:ls,set:lg,users:lu})[id]();};
 tabs.forEach(t=>{const b=document.createElement('button');b.textContent=t[1];b.dataset.t=t[0];b.onclick=()=>show(t[0]);$('#tabs').appendChild(b)});
 const lt=()=>go(async()=>{const r=await api('tlist');$('#tl').innerHTML=r.map(x=>`<tr><td>${esc(x.title)}</td><td>${fmt(x.duration)}</td><td class="mute">${esc(x.who||'')}</td><td>${x.can?`<button data-del="${x.id}">Sil</button>`:''}</td></tr>`).join('')||'<tr><td class="mute" colspan="4">Henüz şarkı yok.</td></tr>'});
 $('#tl').onclick=e=>{const id=e.target.dataset.del;if(id&&confirm('Silinsin mi?'))go(async()=>{await api('tdelete',{id});say('Silindi');lt()})};
 const dur=f=>new Promise((ok,no)=>{const a=new Audio(),u=URL.createObjectURL(f);a.preload='metadata';a.onloadedmetadata=()=>{URL.revokeObjectURL(u);ok(a.duration)};a.onerror=()=>no(new Error(f.name+': süre okunamadı'));a.src=u});
 $('#up').onclick=()=>go(async()=>{const fs=[...$('#files').files];if(!fs.length)throw new Error('Dosya seç');
  for(let i=0;i<fs.length;i++){say(`Yükleniyor ${i+1}/${fs.length}: ${fs[i].name}`);const fd=new FormData();fd.append('file',fs[i]);fd.append('duration',await dur(fs[i]));fd.append('title',fs[i].name.replace(/\.[^.]+$/,''));await api('tupload',fd,1)}
  $('#files').value='';say('Yükleme tamam');lt()});
 let SV=[];const ls=()=>go(async()=>{SV=await api('slist');$('#sl').innerHTML=SV.map(x=>`<tr><td>${esc(x.name)} <span class="mute">${esc(x.note)}</span></td><td>${esc(x.addr)}</td><td>${x.monitor}</td><td><button data-ed="${x.id}">Düzenle</button> <button data-sd="${x.id}">Sil</button></td></tr>`).join('')});
 $('#sl').onclick=e=>{const d=e.target.dataset;if(d.ed){const x=SV.find(v=>v.id==d.ed);$('#sid').value=x.id;$('#sn').value=x.name;$('#so').value=x.note;$('#sa').value=x.addr;$('#sm').value=x.monitor;$('#sp').value=x.pos}
  if(d.sd&&confirm('Silinsin mi?'))go(async()=>{await api('sdelete',{id:d.sd});ls()})};
 $('#ss').onclick=()=>go(async()=>{await api('ssave',{id:$('#sid').value,name:$('#sn').value,note:$('#so').value,addr:$('#sa').value,monitor:$('#sm').value,pos:$('#sp').value});
  ['sid','sn','so','sa','sm','sp'].forEach(i=>$('#'+i).value='');say('Kaydedildi');ls()});
 const lg=()=>go(async()=>{const g=await api('gget');$('#g1').value=g.mc_addr;$('#g2').value=g.mc_monitor;$('#g3').value=g.radio_title;$('#g4').value=g.radio_text;$('#g5').value=g.links});
 $('#gs').onclick=()=>go(async()=>{await api('gset',{mc_addr:$('#g1').value,mc_monitor:$('#g2').value,radio_title:$('#g3').value,radio_text:$('#g4').value,links:$('#g5').value});say('Ayarlar kaydedildi')});
 const lu=()=>go(async()=>{const r=await api('ulist');$('#ul').innerHTML=r.map(x=>`<tr><td>${esc(x.name)}</td><td><select data-r="${x.id}">${['dj','editor','admin'].map(o=>`<option${o===x.role?' selected':''}>${o}</option>`).join('')}</select></td><td><button data-p="${x.id}">Şifre</button> <button data-d="${x.id}">Sil</button></td></tr>`).join('')});
 $('#ul').onchange=e=>{if(e.target.dataset.r)go(async()=>{await api('urole',{id:e.target.dataset.r,role:e.target.value});say('Rol güncellendi')}).then(lu)};
 $('#ul').onclick=e=>{const d=e.target.dataset;if(d.d&&confirm('Kullanıcı silinsin mi?'))go(async()=>{await api('udel',{id:d.d});lu()});
  if(d.p){const p=prompt('Yeni şifre (en az 10 karakter)');if(p)go(async()=>{await api('upass',{id:d.p,pass:p});say('Şifre değişti')})}};
 $('#ua').onclick=()=>go(async()=>{await api('uadd',{name:$('#un').value,pass:$('#up2').value,role:$('#ur').value});$('#un').value=$('#up2').value='';say('Kullanıcı eklendi');lu()});
 $('#pw').onclick=()=>{const o=prompt('Eski şifre');if(!o)return;const n=prompt('Yeni şifre (en az 10 karakter)');if(n)go(async()=>{await api('passchange',{old:o,new:n});say('Şifren değişti')})};
 $('#lo').onclick=()=>go(async()=>{await api('logout',{});location.reload()});
 show(tabs[0][0]);
}
</script></div></body></html>
