<?php
// CarbonCopy meeting point. It only passes connection details between two browsers. Files never come here.
if (isset($_SERVER['HTTP_ORIGIN']) && parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) !== explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]) { http_response_code(403); exit; }
header('Content-Type: application/json'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
function bad($c){ http_response_code($c); echo '{"error":1}'; exit; }
$r = $_GET['r'] ?? ''; $who = $_GET['w'] ?? '';
if (!preg_match('/^([A-Z2-9]{4}|[A-Z2-9]{20})$/', $r) || !in_array($who, ['s','r'], true)) bad(400);
$dir = dirname(__DIR__) . '/carboncopy-signal';
if (!is_dir($dir) && !@mkdir($dir, 0700)) { $dir = sys_get_temp_dir() . '/carboncopy-signal'; if (!is_dir($dir)) @mkdir($dir, 0700); }
$f = "$dir/$r"; $now = time();
if (random_int(0, 15) === 0) foreach (glob("$dir/*") ?: [] as $x) { if (is_dir($x)) { if (@filemtime($x) < $now - 900) { array_map('unlink', glob("$x/*") ?: []); @rmdir($x); } } elseif (@filemtime($x) < $now - 7200) @unlink($x); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $b = file_get_contents('php://input', false, null, 0, 200001);
  if (strlen($b) > 200000 || json_decode($b) === null) bad(400);
  if (isset($_GET['new'])) { if ($who !== 's') bad(400);
    $ip = "$dir/ip-" . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''); $n = (@filemtime($ip) > $now - 3600) ? (int)@file_get_contents($ip) : 0;
    if ($n > 120) bad(429); if ($n) { $t = filemtime($ip); file_put_contents($ip, $n + 1); touch($ip, $t); } else file_put_contents($ip, '1');
    $h = @fopen($f, 'x'); if (!$h) bad(409); fclose($h); }
  elseif (isset($_GET['open'])) { // a saved connection opens its own long, unguessable room
    if (strlen($r) !== 20) bad(400); if (is_file($f) && (filemtime($f) < $now - 7200 || filesize($f) > 500000)) file_put_contents($f, '', LOCK_EX);
    file_put_contents($f, $who . json_encode(json_decode($b)) . "\n", FILE_APPEND | LOCK_EX); echo '{"n":' . count(file($f)) . '}'; exit; }
  elseif (!is_file($f)) bad(404);
  if (filesize($f) > 20000000) bad(413);
  file_put_contents($f, $who . json_encode(json_decode($b)) . "\n", FILE_APPEND | LOCK_EX); echo '{"ok":1}'; exit;
}
if (!is_file($f) || filemtime($f) < $now - 7200) { // slow down anyone hunting for open rooms
  $m = "$dir/miss-" . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''); $n = (@filemtime($m) > $now - 600) ? (int)@file_get_contents($m) : 0; file_put_contents($m, $n + 1); if ($n > 40) { usleep(300000); bad(429); } bad(404); }
$after = max(0, (int)($_GET['a'] ?? 0)); $out = []; $i = 0;
foreach (file($f, FILE_IGNORE_NEW_LINES) as $l) { $i++; if ($i > $after && $l !== '' && $l[0] !== $who) $out[] = substr($l, 1); }
echo '{"n":' . $i . ',"m":[' . implode(',', $out) . ']}';
