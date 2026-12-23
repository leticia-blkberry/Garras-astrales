<?php
require __DIR__ . '/inc/bootstrap.php';
start_session();
if (!tables_exist() || !current_user()) { http_response_code(403); exit; }
$p = q('SELECT file, mime FROM photos WHERE id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
$path = $p ? uploads_dir() . '/' . basename($p['file']) : '';
if (!$p || !is_file($path) || !isset(GA_PHOTO_TYPES[$p['mime']])) { http_response_code(404); exit; }
session_write_close();
header('Content-Type: ' . $p['mime']);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=86400');
header('Content-Security-Policy: default-src \'none\'');
readfile($path);
