<?php
include 'db.php';

if (!isset($_GET['id'])) {
    http_response_code(404);
    exit('Attachment not found.');
}

$id = intval($_GET['id']);
$result = mysqli_query($conn, "SELECT attachment_path, attachment_name, attachment_type, attachment_size FROM notices WHERE id = $id LIMIT 1");
$notice = $result ? mysqli_fetch_assoc($result) : null;

if (!$notice || empty($notice['attachment_path']) || empty($notice['attachment_name'])) {
    http_response_code(404);
    exit('Attachment not found.');
}

$absolutePath = __DIR__ . '/' . ltrim($notice['attachment_path'], '/');

if (!is_file($absolutePath)) {
    http_response_code(404);
    exit('Attachment file is missing.');
}

$mimeType = !empty($notice['attachment_type']) ? $notice['attachment_type'] : 'application/octet-stream';
$downloadName = str_replace('"', '', basename($notice['attachment_name']));
$downloadSize = !empty($notice['attachment_size']) ? (int) $notice['attachment_size'] : filesize($absolutePath);

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . $downloadSize);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: public');

readfile($absolutePath);
exit;
?>
