<?php
/**
 * Passerelle sécurisée de diffusion des médias persistants (hors dossier Git/déploiement).
 * Sert les fichiers depuis ../rmcbtp_uploads/ (avec repli sur uploads/).
 */
require_once __DIR__ . '/config/db.php';

$fileParam = trim((string)($_GET['f'] ?? ''));
if ($fileParam === '' || strpos($fileParam, "\0") !== false) {
    http_response_code(400);
    exit;
}

// Normalisation et protection anti-traversée de répertoire
$fileParam = str_replace('\\', '/', $fileParam);
$fileParam = ltrim($fileParam, '/');
if (strpos($fileParam, '..') !== false || !preg_match('#^(visuals|projects|services|media|articles)/[a-zA-Z0-9._-]+$#', $fileParam)) {
    http_response_code(403);
    exit;
}

$diskPath = resolveMediaDiskPath('media.php?f=' . $fileParam);
if (!$diskPath || !is_file($diskPath)) {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($diskPath, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    'gif'  => 'image/gif',
    'svg'  => 'image/svg+xml',
    'mp4'  => 'video/mp4',
    'webm' => 'video/webm',
    'mov'  => 'video/quicktime',
];

if (!isset($mimeMap[$ext])) {
    http_response_code(403);
    exit;
}

$mtime = filemtime($diskPath);
$size = filesize($diskPath);
$etag = '"' . md5($fileParam . '|' . $mtime . '|' . $size) . '"';

header('Content-Type: ' . $mimeMap[$ext]);
header('Content-Length: ' . $size);
header('Cache-Control: public, max-age=2592000');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('ETag: ' . $etag);

if (
    (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) ||
    (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $mtime)
) {
    http_response_code(304);
    exit;
}

readfile($diskPath);
exit;
