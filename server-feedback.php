<?php
// Query / correction form handler for conferences.orthoyantra.com
// POST: saves a message (stored outside the public folder).
// GET with the private key: returns recent messages as JSON, for the daily review.
$STORE = dirname(__DIR__) . '/conferences_queries.json';
$KEY   = 'REPLACE_WITH_PRIVATE_KEY';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

function read_store($file) {
  $d = @json_decode(@file_get_contents($file), true);
  return is_array($d) ? $d : array();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_GET['key']) || !hash_equals($KEY, (string)$_GET['key'])) {
    http_response_code(403); echo '{"error":"forbidden"}'; exit;
  }
  $days = isset($_GET['days']) ? max(1, min(400, (int)$_GET['days'])) : 2;
  $cut = time() - $days * 86400;
  $out = array();
  foreach (read_store($STORE) as $e) {
    if (isset($e['t']) && $e['t'] >= $cut) { unset($e['h']); $out[] = $e; }
  }
  echo json_encode(array('count' => count($out), 'days' => $days, 'items' => $out),
                   JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"ok":false}'; exit; }

// Honeypot: bots fill the hidden "website" field
if (!empty($_POST['website'])) { echo '{"ok":true}'; exit; }

$msg = trim((string)(isset($_POST['message']) ? $_POST['message'] : ''));
$len = function_exists('mb_strlen') ? mb_strlen($msg) : strlen($msg);
if ($len < 5 || $len > 3000) {
  http_response_code(400);
  echo '{"ok":false,"error":"Please write between 5 and 3000 characters."}'; exit;
}
$cut = function ($s, $n) { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); };
$name  = $cut(trim((string)(isset($_POST['name']) ? $_POST['name'] : '')), 100);
$email = $cut(trim((string)(isset($_POST['email']) ? $_POST['email'] : '')), 150);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $email = ''; }
$types = array('correction', 'new', 'question', 'other');
$type  = (isset($_POST['type']) && in_array($_POST['type'], $types, true)) ? $_POST['type'] : 'other';

// Light rate limit: at most 5 messages per sender per hour (sender stored only as a short hash)
$h = substr(hash('sha256', (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . $KEY), 0, 16);

$fp = @fopen($STORE, 'c+');
if (!$fp) { http_response_code(500); echo '{"ok":false,"error":"Could not save your message. Please try again later."}'; exit; }
flock($fp, LOCK_EX);
$data = json_decode(stream_get_contents($fp), true);
if (!is_array($data)) { $data = array(); }
$recent = 0;
foreach ($data as $e) { if (isset($e['h'], $e['t']) && $e['h'] === $h && $e['t'] > time() - 3600) { $recent++; } }
if ($recent >= 5) {
  flock($fp, LOCK_UN); fclose($fp);
  http_response_code(429); echo '{"ok":false,"error":"Too many messages. Please try again later."}'; exit;
}
$data[] = array('t' => time(), 'date' => gmdate('c'), 'type' => $type,
                'name' => $name, 'email' => $email, 'message' => $msg, 'h' => $h);
if (count($data) > 2000) { $data = array_slice($data, -2000); }
ftruncate($fp, 0); rewind($fp);
fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE)); fflush($fp);
flock($fp, LOCK_UN); fclose($fp);
echo '{"ok":true}';
