<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT title, file_path FROM resources WHERE id = :id AND moderation_status = 'approved' AND file_path IS NOT NULL");
$stmt->execute([':id' => $id]);
$file = $stmt->fetch();
if (!$file || !preg_match('/^lr_[a-f0-9]{32}\.(pdf|jpg|png|webp)$/', $file['file_path'])) {
    http_response_code(404); exit('File not found.');
}
$baseDir = realpath(__DIR__ . '/assets/uploads/learning');
$path = realpath(__DIR__ . '/assets/uploads/learning/' . $file['file_path']);
if (!$baseDir || !$path || strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404); exit('File not found.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
$allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $allowed, true)) { http_response_code(415); exit('Unsupported file type.'); }
$name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $file['title']) . '.' . pathinfo($path, PATHINFO_EXTENSION);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $name . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;
