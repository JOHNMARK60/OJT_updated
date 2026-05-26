<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";

require_role('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Image not found.');
}

$db = (new Database())->getConnection();
$stmt = $db->prepare("SELECT student_id_image FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1");
$stmt->execute([':id' => $id]);
$filename = (string)$stmt->fetchColumn();
if ($filename === '') {
    http_response_code(404);
    exit('Image not found.');
}

$baseDir = realpath(__DIR__ . '/../../storage/student_ids');
$path = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . basename($filename)) : false;
if (!$baseDir || !$path || strncmp($path, $baseDir, strlen($baseDir)) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit('Image not found.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $path) : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}

if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
    http_response_code(415);
    exit('Unsupported image type.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($path);
exit();
