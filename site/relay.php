<?php
// CarbonCopy backup route. Holds encrypted pieces for a moment while they pass between two browsers. It cannot read them.
if (isset($_SERVER['HTTP_ORIGIN']) && parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) !== explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]) { http_response_code(403); exit; }
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Content-Type: application/octet-stream');
// Off unless the site owner puts a file named carboncopy-web-relay-on next to the public folder. Many web hosts do not allow relaying.
if (!is_file(dirname(__DIR__) . '/carboncopy-web-relay-on')) { http_response_code(410); exit; }
function out($c){ http_response_code($c); exit; }
$r = $_GET['r'] ?? ''; $w = $_GET['w'] ?? ''; $ep = $_GET['e'] ?? ''; $n = (int)($_GET['n'] ?? -1);
if (!preg_match('/^([A-Z2-9]{4}|[A-Z2-9]{20})$/', $r) || !in_array($w, ['s','r'], true) || !preg_match('/^\d{10,16}$/', $ep) || $n < 0) out(400);
$base = dirname(__DIR__) . '/carboncopy-signal'; if (!is_dir($base)) $base = sys_get_temp_dir() . '/carboncopy-signal';
$room = "$base/$r"; if (!is_file($room) || filemtime($room) < time() - 7200) out(404);
$dir = "$base/relay-$r"; if (!is_dir($dir)) @mkdir($dir, 0700);
if (random_int(0, 60) === 0) foreach (glob("$base/relay-*") ?: [] as $d) if (@filemtime($d) < time() - 900) { array_map('unlink', glob("$d/*") ?: []); @rmdir($d); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 3000000) out(413);
  $low = (int)@file_get_contents("$dir/$ep-$w.low"); if ($n < $low) { echo 'ok'; exit; } if ($n > $low + 40) out(429);
  if (disk_free_space($base) < 2e9) out(507);
  $t = "$dir/t-" . bin2hex(random_bytes(6)); $i = fopen('php://input', 'rb'); $o = fopen($t, 'wb'); $c = stream_copy_to_stream($i, $o, 3000001); fclose($o);
  if ($c !== (int)($_SERVER['CONTENT_LENGTH'] ?? $c) || $c > 3000000) { @unlink($t); out(400); }
  rename($t, "$dir/$ep-$w-$n"); if (filemtime($room) < time() - 60) touch($room); http_response_code(200); echo 'ok'; exit;
}
$from = $w === 's' ? 'r' : 's'; $f = "$dir/$ep-$from-$n";
// everything below "a" has arrived, so drop it
$a = (int)($_GET['a'] ?? 0); $lf = "$dir/$ep-$from.low"; $h = @fopen($lf, 'c+');
if ($h && flock($h, LOCK_EX)) { $low = (int)stream_get_contents($h); if ($a > $low && $a < $low + 5000) { for ($k = $low; $k < $a; $k++) @unlink("$dir/$ep-$from-$k"); ftruncate($h, 0); rewind($h); fwrite($h, (string)$a); } flock($h, LOCK_UN); fclose($h); }
$end = microtime(true) + 10;
while (!is_file($f)) { if (microtime(true) > $end || connection_aborted()) out(204); usleep(15000); clearstatcache(true, $f); }
header('Content-Length: ' . filesize($f)); readfile($f);
