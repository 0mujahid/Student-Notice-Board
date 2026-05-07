<?php
$host = "127.0.0.1";
$user = "root";
$password = "";
$database = "noticeboard";

if (!isset($conn) || !($conn instanceof mysqli)) {
    $conn = mysqli_connect($host, $user, $password, $database);
}

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (!function_exists('ensureNoticeAttachmentColumns')) {
    function ensureNoticeAttachmentColumns($conn) {
        $columns = [
            'attachment_path' => "ALTER TABLE notices ADD COLUMN attachment_path VARCHAR(255) NULL AFTER expiry_date",
            'attachment_name' => "ALTER TABLE notices ADD COLUMN attachment_name VARCHAR(255) NULL AFTER attachment_path",
            'attachment_type' => "ALTER TABLE notices ADD COLUMN attachment_type VARCHAR(100) NULL AFTER attachment_name",
            'attachment_size' => "ALTER TABLE notices ADD COLUMN attachment_size INT UNSIGNED NULL AFTER attachment_type",
        ];

        foreach ($columns as $column => $statement) {
            $escapedColumn = mysqli_real_escape_string($conn, $column);
            $result = mysqli_query($conn, "SHOW COLUMNS FROM notices LIKE '$escapedColumn'");

            if ($result && mysqli_num_rows($result) === 0) {
                mysqli_query($conn, $statement);
            }
        }
    }
}

if (!defined('NOTICEBOARD_ATTACHMENT_COLUMNS_READY')) {
    ensureNoticeAttachmentColumns($conn);
    define('NOTICEBOARD_ATTACHMENT_COLUMNS_READY', true);
}
?>
