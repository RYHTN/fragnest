<?php
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
$host = getenv('MC_HOST') ?: '192.168.1.60'; $port = (int)(getenv('MC_PORT') ?: 25565);
$dir = __DIR__ . '/../fragdata'; if (!is_dir($dir)) @mkdir($dir, 0750, true);
$cache = $dir . '/mc-cache.json';
if (is_file($cache) && time() - filemtime($cache) < 15) { readfile($cache); exit; }
function vi(int $n): string { $o = ''; do { $b = $n & 0x7F; $n >>= 7; $o .= chr($b | ($n ? 0x80 : 0)); } while ($n); return $o; }
function rv($s): int { $r = 0; for ($i = 0; $i < 5; $i++) { $c = fread($s, 1); if ($c === '' || $c === false) throw new Exception('eof'); $b = ord($c); $r |= ($b & 0x7F) << (7 * $i); if (!($b & 0x80)) break; } return $r; }
$res = ['online' => false, 'time' => time()];
try {
  $s = @stream_socket_client("tcp://$host:$port", $en, $es, 3); if (!$s) throw new Exception('conn');
  stream_set_timeout($s, 3);
  $d = "\x00" . vi(765) . vi(strlen($host)) . $host . pack('n', $port) . vi(1);
  fwrite($s, vi(strlen($d)) . $d . "\x01\x00");
  rv($s); rv($s); $n = rv($s); $buf = '';
  while (strlen($buf) < $n) { $c = fread($s, $n - strlen($buf)); if ($c === '' || $c === false) break; $buf .= $c; }
  fclose($s); $j = json_decode($buf, true); $p = $j['players'] ?? [];
  $res = ['online' => true, 'time' => time(), 'version' => $j['version']['name'] ?? null,
          'players' => ['online' => $p['online'] ?? 0, 'max' => $p['max'] ?? 0, 'list' => array_column($p['sample'] ?? [], 'name')]];
} catch (Throwable $e) {}
@file_put_contents($cache, json_encode($res)); echo json_encode($res);
