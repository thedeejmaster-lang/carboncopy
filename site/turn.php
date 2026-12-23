<?php
// Hands a short-lived pass for the Cloudflare relay to people in a live CarbonCopy room. The real key never leaves the server.
if (isset($_SERVER['HTTP_ORIGIN']) && parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) !== explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]) { http_response_code(403); exit; }
header('Content-Type: application/json'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
const MONTH_LIMIT_GB = 800;
function reply($s){ echo '{"web":' . (is_file(dirname(__DIR__) . '/carboncopy-web-relay-on') ? 1 : 0) . ',' . substr($s, 1); exit; }
function none(){ reply('{"iceServers":[]}'); }
$r = $_GET['r'] ?? ''; if (!preg_match('/^([A-Z2-9]{4}|[A-Z2-9]{20})$/', $r)) none();
$base = dirname(__DIR__) . '/carboncopy-signal'; if (!is_dir($base)) $base = sys_get_temp_dir() . '/carboncopy-signal';
if (!is_file("$base/$r") || filemtime("$base/$r") < time() - 7200) none();
$use = dirname(__DIR__) . "/carboncopy-relay-usage-" . date('Y-m');
function add($f, $b){ $h = @fopen($f, 'c+'); if (!$h) return; flock($h, LOCK_EX); $n = (float)stream_get_contents($h) + $b; ftruncate($h, 0); rewind($h); fwrite($h, sprintf('%.0f', $n)); fclose($h); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $b = (float)($_GET['b'] ?? 0); if ($b > 0 && $b < 2e11) add($use, $b); echo '{}'; exit; }
if ((float)@file_get_contents($use) > MONTH_LIMIT_GB * 1e9) none();
$c = "$base/turn-room-$r"; if (is_file($c) && filemtime($c) > time() - 3600) reply((string)file_get_contents($c));
$t = (string)@file_get_contents(dirname(__DIR__) . '/carboncopy-relay-key.php');
$ids = preg_match_all('/(?<![a-zA-Z0-9])[a-f0-9]{32}(?![a-zA-Z0-9])/', $t, $m) ? $m[0] : [];
$sec = preg_match_all('/(?<![a-zA-Z0-9])[a-f0-9]{64}(?![a-zA-Z0-9])/', $t, $m) ? $m[0] : [];
if (!$sec) $sec = preg_match_all('/(?<![a-zA-Z0-9_-])[a-zA-Z0-9_-]{40,}(?![a-zA-Z0-9_-])/', $t, $m) ? $m[0] : [];
if (!$ids || !$sec) { header('X-Relay: key file has ' . count($ids) . ' id, ' . count($sec) . ' secret'); none(); }
$k = ['id' => end($ids), 'secret' => end($sec)];
$x = curl_init('https://rtc.live.cloudflare.com/v1/turn/keys/' . $k['id'] . '/credentials/generate-ice-servers');
curl_setopt_array($x, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '{"ttl":21600}', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . trim($k['secret']), 'Content-Type: application/json']]);
$j = json_decode((string)curl_exec($x), true); if (empty($j['iceServers'])) { header('X-Relay: cloudflare said ' . curl_getinfo($x, CURLINFO_HTTP_CODE)); none(); }
$out = []; foreach ($j['iceServers'] as $s) { if (empty($s['username'])) continue; $u = array_values(array_filter((array)$s['urls'], fn($v) => preg_match('/^turn:[^:]+:3478\?transport=udp$|^turns:[^:]+:443\?transport=tcp$/', $v))); if ($u) $out[] = ['urls' => $u, 'username' => $s['username'], 'credential' => $s['credential']]; }
add($use, 20e6); $o = json_encode(['iceServers' => $out]); file_put_contents($c, $o); @chmod($c, 0600); reply($o);
