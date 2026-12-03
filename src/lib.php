<?php
const DATA = __DIR__ . '/../fragdata';
function db(): PDO {
  static $p; if ($p) return $p;
  if (!is_dir(DATA)) mkdir(DATA, 0750, true);
  $p = new PDO('sqlite:' . DATA . '/fragnest.db');
  $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $p->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT UNIQUE NOT NULL, hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'dj', created INTEGER);
  CREATE TABLE IF NOT EXISTS tracks(id INTEGER PRIMARY KEY, file TEXT NOT NULL, title TEXT NOT NULL, duration REAL NOT NULL, user_id INTEGER, created INTEGER);
  CREATE TABLE IF NOT EXISTS servers(id INTEGER PRIMARY KEY, name TEXT, note TEXT, addr TEXT, monitor INTEGER, pos INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
  CREATE TABLE IF NOT EXISTS attempts(ip TEXT, t INTEGER);");
  return $p;
}
function setting(string $k, string $d = ''): string {
  $q = db()->prepare('SELECT v FROM settings WHERE k=?'); $q->execute([$k]);
  $v = $q->fetchColumn(); return $v === false ? $d : (string)$v;
}
function put(string $k, string $v): void { db()->prepare('REPLACE INTO settings(k,v) VALUES(?,?)')->execute([$k, $v]); }
function boot(): void {
  if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    session_name('fnadm'); session_start();
  }
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function user(): ?array {
  if (empty($_SESSION['uid'])) return null;
  $q = db()->prepare('SELECT id,name,role FROM users WHERE id=?'); $q->execute([$_SESSION['uid']]);
  return $q->fetch(PDO::FETCH_ASSOC) ?: null;
}
function ip(): string {
  $a = $_SERVER['REMOTE_ADDR'] ?? '0';
  if (preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|127\.)/', $a) && !empty($_SERVER['HTTP_X_FORWARDED_FOR']))
    $a = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
  return $a;
}
function site_config(): array {
  $links = [];
  $raw = setting('links', "Discord | https://discord.gg/\nDurum sayfası | https://status.fragnest.com.tr");
  foreach (preg_split('/\R/', $raw) as $l) {
    if (!str_contains($l, '|')) continue;
    [$a, $b] = array_map('trim', explode('|', $l, 2));
    if ($a !== '' && preg_match('~^https?://~i', $b)) $links[] = ['label' => $a, 'href' => $b];
  }
  $servers = [];
  foreach (db()->query('SELECT * FROM servers ORDER BY pos,id') as $r)
    $servers[] = ['name' => $r['name'], 'note' => $r['note'], 'addr' => $r['addr'], 'monitorId' => (int)$r['monitor']];
  return [
    'statusApi' => setting('status_api', 'https://status.fragnest.com.tr/api/status-page/heartbeat/fragnest'),
    'minecraft' => ['addr' => setting('mc_addr', 'mc.fragnest.com.tr'), 'monitorId' => (int)setting('mc_monitor', '7')],
    'servers' => $servers,
    'radio' => ['title' => setting('radio_title', 'fragnest radyo'),
                'text' => setting('radio_text', 'Gece boyunca çalan yayınımız. Herkes aynı anda aynı şarkıyı duyar.'),
                'base' => '/radio/', 'playlistUrl' => '/api.php?a=playlist'],
    'links' => $links,
  ];
}
function safe_config(): array {
  try { return site_config(); } catch (Throwable $e) {
    return ['statusApi' => '', 'minecraft' => ['addr' => '', 'monitorId' => 0], 'servers' => [],
            'radio' => ['title' => 'radyo', 'text' => '', 'base' => '/radio/', 'playlistUrl' => '/api.php?a=playlist'], 'links' => []];
  }
}
