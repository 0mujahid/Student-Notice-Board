<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
include 'db.php';
include 'send_notification.php';
include 'notice_attachment_helpers.php';

$error = "";
$success = "";
$notificationMessage = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $is_important = isset($_POST['is_important']) ? 1 : 0;
    $expiry_date = $_POST['expiry_date'] != '' ? "'" . $_POST['expiry_date'] . "'" : "NULL";
    $attachmentUpload = uploadNoticeAttachment($_FILES['attachment'] ?? null);

    if ($title == "" || $message == "") {
        $error = "Title and message cannot be empty.";
    } elseif (!$attachmentUpload['ok']) {
        $error = $attachmentUpload['error'];
    } else {
        $attachmentPath = $attachmentUpload['has_attachment'] ? "'" . mysqli_real_escape_string($conn, $attachmentUpload['attachment_path']) . "'" : "NULL";
        $attachmentName = $attachmentUpload['has_attachment'] ? "'" . mysqli_real_escape_string($conn, $attachmentUpload['attachment_name']) . "'" : "NULL";
        $attachmentType = $attachmentUpload['has_attachment'] ? "'" . mysqli_real_escape_string($conn, $attachmentUpload['attachment_type']) . "'" : "NULL";
        $attachmentSize = $attachmentUpload['has_attachment'] ? (int) $attachmentUpload['attachment_size'] : "NULL";

        $query = "INSERT INTO notices (title, message, category, is_important, expiry_date, attachment_path, attachment_name, attachment_type, attachment_size)
                  VALUES ('$title', '$message', '$category', $is_important, $expiry_date, $attachmentPath, $attachmentName, $attachmentType, $attachmentSize)";
        
        if (mysqli_query($conn, $query)) {
            $noticeId = mysqli_insert_id($conn);
            $success = "Notice posted successfully!";
            $notificationResult = sendNotificationEmails($title, $message, $category, $noticeId, $attachmentUpload['has_attachment'] ? $attachmentUpload : null);

            if ($notificationResult['status'] === 'not_configured') {
                $notificationMessage = "Notice posted, but email notifications are not configured yet. Open Email Setup and save your SMTP settings.";
            } elseif ($notificationResult['status'] === 'no_subscribers') {
                $notificationMessage = "Notice posted. No students are registered for email notifications yet.";
            } elseif ($notificationResult['status'] === 'query_failed') {
                $notificationMessage = "Notice posted, but the app could not load registered email addresses.";
            } elseif ($notificationResult['failed'] > 0) {
                $notificationMessage = "Notice posted. Email sent to {$notificationResult['sent']} subscriber(s), and {$notificationResult['failed']} delivery attempt(s) failed.";

                if (!empty($notificationResult['errors'])) {
                    $notificationMessage .= " " . $notificationResult['errors'][0];
                }
            } else {
                $notificationMessage = "Notice posted and email sent to {$notificationResult['sent']} subscriber(s).";
            }
        } else {
            if ($attachmentUpload['has_attachment']) {
                deleteNoticeAttachmentFile($attachmentUpload['attachment_path']);
            }
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Notice</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar">
    <a href="index.php" class="nav-brand">Student Noticeboard</a>
<div class="nav-links">
    <a href="index.php">Home</a>
    <a href="post_notice.php">Post Notice</a>
    <a href="email_settings.php">Email Setup</a>
    <a href="test_email.php">Test Email</a>
    <a href="contact.php">Contact</a>
    <a href="about.php">About</a>
    <span style="color:white;">Hi, <?php echo $_SESSION['user']; ?></span>
    <a href="logout.php" style="color:white;">Logout</a>
    <button onclick="toggleDarkMode()" id="darkModeBtn" class="dark-btn">Dark Mode</button>
</div>
</nav>

<div class="container">
    <div class="uni-header">
        <h3>Daffodil International University</h3>
        <p>Department of Software Engineering</p>
    </div>
    <h1>Post a Notice</h1>

    <?php if ($error): ?>
        <p class="msg error"><?php echo $error; ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="msg success"><?php echo $success; ?></p>
    <?php endif; ?>

    <?php if ($notificationMessage): ?>
        <p class="msg success"><?php echo $notificationMessage; ?></p>
    <?php endif; ?>

    <form class="notice-form" method="POST" enctype="multipart/form-data">
        <label>Title</label>
        <input type="text" name="title" maxlength="255" placeholder="Enter notice title" required>
        <small class="char-count">0 / 255</small>

        <label>Message</label>
        <textarea name="message" maxlength="1000" placeholder="Enter notice message" required></textarea>
        <small class="char-count">0 / 1000</small>

        <label>Category</label>
        <select name="category">
            <option value="general">General</option>
            <option value="exam">Exam</option>
            <option value="event">Event</option>
            <option value="result">Result</option>
        </select>

        <label>Expiry Date (optional)</label>
        <input type="date" name="expiry_date">

        <label>Attachment (optional, max 10 MB)</label>
        <input type="file" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt,.zip">
        <small class="char-count attachment-help">Students will receive a download link for this file in the email notification.</small>

        <div class="checkbox-group">
            <input type="checkbox" name="is_important" id="is_important">
            <label for="is_important">Mark as Important</label>
        </div>

        <button type="submit" class="btn">Post Notice</button>
        <a href="index.php" class="btn btn-secondary">Back to Board</a>
    </form>
</div>

<script src="js/main.js"></script>
</body>
</html>
