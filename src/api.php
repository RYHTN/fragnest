<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
try {
  if (($_GET['a'] ?? '') === 'playlist') {
    $o = [];
    foreach (db()->query('SELECT file,title,duration FROM tracks ORDER BY id') as $r)
      $o[] = ['file' => $r['file'], 'title' => $r['title'], 'duration' => (float)$r['duration']];
    echo json_encode($o, JSON_UNESCAPED_UNICODE);
  } else echo json_encode(site_config(), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) { http_response_code(500); echo '[]'; }
