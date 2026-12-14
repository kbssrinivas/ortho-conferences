<?php
// conferences.orthoyantra.com — serves the latest page from GitHub.
// Source: https://github.com/kbssrinivas/ortho-conferences (index.html)
// Keeps a cached copy (refreshed every 5 minutes) outside the public folder.
// If GitHub is unreachable it serves the last cached copy, and failing that the local fallback.html.

$SRC      = 'https://raw.githubusercontent.com/kbssrinivas/ortho-conferences/main/index.html';
$CACHE    = dirname(__DIR__) . '/conferences_page_cache.html';
$FALLBACK = __DIR__ . '/fallback.html';
$MAX_AGE  = 5 * 60;

function looks_valid($html) {
  return is_string($html) && strlen($html) > 5000
      && stripos($html, '<html') !== false
      && stripos($html, '</html>') !== false
      && strpos($html, 'Orthopaedic Conferences') !== false;
}

function fetch_src($url) {
  if (!function_exists('curl_init')) { return false; }
  $ch = curl_init($url . '?t=' . time());
  curl_setopt_array($ch, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_USERAGENT      => 'conferences.orthoyantra.com',
  ));
  $body = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return ($code === 200) ? $body : false;
}

$html = false; $source = 'cache';
$fresh = file_exists($CACHE) && (time() - filemtime($CACHE) < $MAX_AGE);
if ($fresh) {
  $html = @file_get_contents($CACHE);
}
if (!looks_valid($html)) {
  $remote = fetch_src($SRC);
  if (looks_valid($remote)) {
    $html = $remote; $source = 'github';
    @file_put_contents($CACHE, $remote, LOCK_EX);
  } elseif (file_exists($CACHE)) {
    $html = @file_get_contents($CACHE); $source = 'stale-cache';
    @touch($CACHE); // retry GitHub after another 5 minutes
  }
}
if (!looks_valid($html)) {
  $html = @file_get_contents($FALLBACK); $source = 'fallback';
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Page-Source: ' . $source);
echo $html;
