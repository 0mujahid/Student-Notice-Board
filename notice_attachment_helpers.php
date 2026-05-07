<?php
if (!function_exists('getNoticeAttachmentDirectory')) {
    function getNoticeAttachmentDirectory() {
        return __DIR__ . '/uploads/notices';
    }
}

if (!function_exists('ensureNoticeAttachmentDirectoryExists')) {
    function ensureNoticeAttachmentDirectoryExists() {
        $directory = getNoticeAttachmentDirectory();

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        return is_dir($directory);
    }
}

if (!function_exists('getAllowedNoticeAttachmentExtensions')) {
    function getAllowedNoticeAttachmentExtensions() {
        return [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
            'jpg', 'jpeg', 'png', 'txt', 'zip'
        ];
    }
}

if (!function_exists('getMaxNoticeAttachmentSize')) {
    function getMaxNoticeAttachmentSize() {
        return 10 * 1024 * 1024;
    }
}

if (!function_exists('normalizeAttachmentSizeLabel')) {
    function normalizeAttachmentSizeLabel($bytes) {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' bytes';
    }
}

if (!function_exists('buildAttachmentPublicUrl')) {
    function buildAttachmentPublicUrl($noticeId) {
        if (defined('APP_BASE_URL') && APP_BASE_URL !== '') {
            return rtrim(APP_BASE_URL, '/') . '/download_attachment.php?id=' . (int) $noticeId;
        }

        if (empty($_SERVER['HTTP_HOST'])) {
            return null;
        }

        $host = strtolower((string) $_SERVER['HTTP_HOST']);
        $hostWithoutPort = explode(':', $host)[0];

        if (in_array($hostWithoutPort, ['127.0.0.1', 'localhost', '::1'], true)) {
            return null;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $basePath = rtrim($scriptDirectory, '/');

        return $scheme . '://' . $_SERVER['HTTP_HOST'] . ($basePath === '' || $basePath === '.' ? '' : $basePath) . '/download_attachment.php?id=' . (int) $noticeId;
    }
}

if (!function_exists('getAbsoluteNoticeAttachmentPath')) {
    function getAbsoluteNoticeAttachmentPath($relativePath) {
        $relativePath = trim((string) $relativePath);

        if ($relativePath === '') {
            return null;
        }

        $absolutePath = __DIR__ . '/' . ltrim($relativePath, '/');

        return is_file($absolutePath) ? $absolutePath : null;
    }
}

if (!function_exists('uploadNoticeAttachment')) {
    function uploadNoticeAttachment($file) {
        if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [
                'ok' => true,
                'has_attachment' => false,
                'error' => '',
            ];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return [
                'ok' => false,
                'has_attachment' => false,
                'error' => 'File upload failed. Please try again.',
            ];
        }

        if (($file['size'] ?? 0) > getMaxNoticeAttachmentSize()) {
            return [
                'ok' => false,
                'has_attachment' => false,
                'error' => 'Attachment must be 10 MB or smaller.',
            ];
        }

        $originalName = trim((string) ($file['name'] ?? ''));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($originalName === '' || !in_array($extension, getAllowedNoticeAttachmentExtensions(), true)) {
            return [
                'ok' => false,
                'has_attachment' => false,
                'error' => 'Allowed attachment types: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG, TXT, ZIP.',
            ];
        }

        if (!ensureNoticeAttachmentDirectoryExists()) {
            return [
                'ok' => false,
                'has_attachment' => false,
                'error' => 'Could not prepare the upload folder.',
            ];
        }

        $storedName = bin2hex(random_bytes(16)) . '.bin';
        $destination = getNoticeAttachmentDirectory() . '/' . $storedName;
        $mimeType = trim((string) ($file['type'] ?? 'application/octet-stream'));

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return [
                'ok' => false,
                'has_attachment' => false,
                'error' => 'Could not save the uploaded file.',
            ];
        }

        return [
            'ok' => true,
            'has_attachment' => true,
            'error' => '',
            'attachment_path' => 'uploads/notices/' . $storedName,
            'attachment_name' => $originalName,
            'attachment_type' => $mimeType !== '' ? $mimeType : 'application/octet-stream',
            'attachment_size' => (int) ($file['size'] ?? 0),
        ];
    }
}

if (!function_exists('deleteNoticeAttachmentFile')) {
    function deleteNoticeAttachmentFile($relativePath) {
        $relativePath = trim((string) $relativePath);

        if ($relativePath === '') {
            return;
        }

        $absolutePath = __DIR__ . '/' . ltrim($relativePath, '/');

        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }
}
?>
