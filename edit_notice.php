<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
include 'db.php';
include 'notice_attachment_helpers.php';

$error = "";
$success = "";

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);
$notice = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM notices WHERE id = $id"));

if (!$notice) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $is_important = isset($_POST['is_important']) ? 1 : 0;
    $expiry_date = $_POST['expiry_date'] != '' ? "'" . $_POST['expiry_date'] . "'" : "NULL";
    $attachmentUpload = uploadNoticeAttachment($_FILES['attachment'] ?? null);
    $removeAttachment = isset($_POST['remove_attachment']);

    if ($title == "" || $message == "") {
        $error = "Title and message cannot be empty.";
    } elseif (!$attachmentUpload['ok']) {
        $error = $attachmentUpload['error'];
    } else {
        $oldAttachmentPath = $notice['attachment_path'] ?? '';
        $attachmentPath = $removeAttachment ? "NULL" : (!empty($notice['attachment_path']) ? "'" . mysqli_real_escape_string($conn, $notice['attachment_path']) . "'" : "NULL");
        $attachmentName = $removeAttachment ? "NULL" : (!empty($notice['attachment_name']) ? "'" . mysqli_real_escape_string($conn, $notice['attachment_name']) . "'" : "NULL");
        $attachmentType = $removeAttachment ? "NULL" : (!empty($notice['attachment_type']) ? "'" . mysqli_real_escape_string($conn, $notice['attachment_type']) . "'" : "NULL");
        $attachmentSize = $removeAttachment ? "NULL" : (!empty($notice['attachment_size']) ? (int) $notice['attachment_size'] : "NULL");

        if ($attachmentUpload['has_attachment']) {
            $attachmentPath = "'" . mysqli_real_escape_string($conn, $attachmentUpload['attachment_path']) . "'";
            $attachmentName = "'" . mysqli_real_escape_string($conn, $attachmentUpload['attachment_name']) . "'";
            $attachmentType = "'" . mysqli_real_escape_string($conn, $attachmentUpload['attachment_type']) . "'";
            $attachmentSize = (int) $attachmentUpload['attachment_size'];
        }

        $query = "UPDATE notices SET title='$title', message='$message', category='$category', is_important=$is_important, expiry_date=$expiry_date,
                  attachment_path=$attachmentPath, attachment_name=$attachmentName, attachment_type=$attachmentType, attachment_size=$attachmentSize
                  WHERE id=$id";

        if (mysqli_query($conn, $query)) {
            if (($removeAttachment || $attachmentUpload['has_attachment']) && !empty($oldAttachmentPath)) {
                deleteNoticeAttachmentFile($oldAttachmentPath);
            }

            $success = "Notice updated successfully!";
            $notice = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM notices WHERE id = $id"));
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
    <title>Edit Notice</title>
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
    </div>
</nav>
<div class="container">
    <div class="uni-header">
        <h3>Daffodil International University</h3>
        <p>Department of Software Engineering</p>
    </div>
    <h1>Edit Notice</h1>

    <?php if ($error): ?>
        <p class="msg error"><?php echo $error; ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="msg success"><?php echo $success; ?></p>
    <?php endif; ?>

    <form class="notice-form" method="POST" enctype="multipart/form-data">
        <label>Title</label>
        <input type="text" name="title" maxlength="255" value="<?php echo htmlspecialchars($notice['title']); ?>" required>
        <small class="char-count"><?php echo strlen($notice['title']); ?> / 255</small>

        <label>Message</label>
        <textarea name="message" maxlength="1000" required><?php echo htmlspecialchars($notice['message']); ?></textarea>
        <small class="char-count"><?php echo strlen($notice['message']); ?> / 1000</small>

        <label>Category</label>
        <select name="category">
            <option value="general" <?php echo $notice['category'] == 'general' ? 'selected' : ''; ?>>General</option>
            <option value="exam" <?php echo $notice['category'] == 'exam' ? 'selected' : ''; ?>>Exam</option>
            <option value="event" <?php echo $notice['category'] == 'event' ? 'selected' : ''; ?>>Event</option>
            <option value="result" <?php echo $notice['category'] == 'result' ? 'selected' : ''; ?>>Result</option>
        </select>

        <label>Expiry Date (optional)</label>
        <input type="date" name="expiry_date" value="<?php echo $notice['expiry_date']; ?>">

        <label>Attachment (optional, max 10 MB)</label>
        <input type="file" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt,.zip">
        <?php if (!empty($notice['attachment_name'])): ?>
            <small class="char-count attachment-help">
                Current file:
                <a href="download_attachment.php?id=<?php echo $notice['id']; ?>"><?php echo htmlspecialchars($notice['attachment_name']); ?></a>
                <?php if (!empty($notice['attachment_size'])): ?>
                    (<?php echo normalizeAttachmentSizeLabel((int) $notice['attachment_size']); ?>)
                <?php endif; ?>
            </small>
            <div class="checkbox-group">
                <input type="checkbox" name="remove_attachment" id="remove_attachment">
                <label for="remove_attachment">Remove current attachment</label>
            </div>
        <?php endif; ?>

        <div class="checkbox-group">
            <input type="checkbox" name="is_important" id="is_important" <?php echo $notice['is_important'] ? 'checked' : ''; ?>>
            <label for="is_important">Mark as Important</label>
        </div>

        <button type="submit" class="btn">Update Notice</button>
        <a href="index.php" class="btn btn-secondary">Back to Board</a>
    </form>
</div>

<script src="js/main.js"></script>
</body>
</html>
