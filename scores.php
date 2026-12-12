<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');

$dir  = __DIR__ . '/data';
$file = $dir . '/scores.json';
$keep = 3;

function out($code, $data) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function load($file) {
    if (!is_file($file)) return ['scores' => [], 'recent' => []];
    $d = json_decode((string) file_get_contents($file), true);
    if (!is_array($d)) $d = [];
    return ['scores' => isset($d['scores']) && is_array($d['scores']) ? $d['scores'] : [], 'recent' => isset($d['recent']) && is_array($d['recent']) ? $d['recent'] : []];
}

function top($scores, $keep) {
    usort($scores, function ($a, $b) { return $b['score'] - $a['score'] ?: $a['at'] - $b['at']; });
    return array_slice($scores, 0, $keep);
}

function publicList($scores) {
    return array_map(function ($s) { return ['name' => $s['name'], 'score' => $s['score']]; }, $scores);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $d = load($file);
    out(200, ['ok' => true, 'scores' => publicList(top($d['scores'], $keep))]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false]);

$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) out(400, ['ok' => false, 'message' => 'Bad request.']);

$name = isset($in['name']) ? (string) $in['name'] : '';
$name = preg_replace('/[\p{C}<>]/u', '', $name);
$name = trim(preg_replace('/\s+/u', ' ', $name));
if (function_exists('mb_substr')) $name = mb_substr($name, 0, 16, 'UTF-8'); else $name = substr($name, 0, 16);
$score = isset($in['score']) ? (int) $in['score'] : 0;
$secs  = isset($in['seconds']) ? (float) $in['seconds'] : 0;

if ($name === '') out(400, ['ok' => false, 'message' => 'Please enter a name.']);
if ($score < 1 || $score > 100000 || $secs < 1 || $score > $secs * 8 + 10) out(400, ['ok' => false, 'message' => 'That score could not be saved.']);

if (!is_dir($dir) && !@mkdir($dir, 0755, true)) out(500, ['ok' => false, 'message' => 'Scores are unavailable right now.']);
if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
$fh = @fopen($file, 'c+');
if (!$fh) out(500, ['ok' => false, 'message' => 'Scores are unavailable right now.']);
flock($fh, LOCK_EX);
$raw = stream_get_contents($fh);
$d = json_decode($raw ?: '', true);
if (!is_array($d)) $d = [];
$scores = isset($d['scores']) && is_array($d['scores']) ? $d['scores'] : [];
$recent = isset($d['recent']) && is_array($d['recent']) ? $d['recent'] : [];

$now = time();
$ip  = hash('sha256', (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . __FILE__);
foreach ($recent as $k => $t) if ($now - $t > 60) unset($recent[$k]);
if (isset($recent[$ip]) && $now - $recent[$ip] < 10) {
    flock($fh, LOCK_UN); fclose($fh);
    out(429, ['ok' => false, 'message' => 'Please wait a moment before saving again.']);
}
$recent[$ip] = $now;

$scores[] = ['name' => $name, 'score' => $score, 'at' => $now];
$scores = top($scores, $keep);

ftruncate($fh, 0);
rewind($fh);
fwrite($fh, json_encode(['scores' => $scores, 'recent' => $recent]));
fflush($fh);
flock($fh, LOCK_UN);
fclose($fh);

out(200, ['ok' => true, 'scores' => publicList($scores)]);
