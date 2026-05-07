<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
include 'db.php';
include 'notice_attachment_helpers.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = mysqli_query($conn, "SELECT attachment_path FROM notices WHERE id = $id LIMIT 1");
    $notice = $result ? mysqli_fetch_assoc($result) : null;
    $query = "DELETE FROM notices WHERE id = $id";

    if (mysqli_query($conn, $query) && !empty($notice['attachment_path'])) {
        deleteNoticeAttachmentFile($notice['attachment_path']);
    }
}

header('Location: index.php');
exit;
?>
