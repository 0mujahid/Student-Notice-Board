<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/send_notification.php';
require_once __DIR__ . '/config_helpers.php';

$config = loadAppConfig();
$success = '';
$error = '';
$recipient = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipient = trim($_POST['recipient_email'] ?? '');

    if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid recipient email address.';
    } else {
        $subject = 'Student Noticeboard test email';
        $body = "Hello,\n\nThis is a test email from the Student Noticeboard.\n\nIf you received this message, your notification settings are working.\n\nDaffodil International University\nDepartment of Software Engineering";
        $result = sendEmailToRecipient($recipient, $subject, $body);

        if ($result['ok']) {
            $success = 'Test email sent successfully to ' . $recipient . '.';
        } else {
            $error = $result['error'];
        }
    }
}

$isEmailConfigured =
    $config['SMTP_HOST'] !== '' &&
    $config['SMTP_PORT'] !== '' &&
    $config['SMTP_USERNAME'] !== '' &&
    $config['SMTP_PASSWORD'] !== '' &&
    $config['SMTP_FROM_EMAIL'] !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Email</title>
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
        <a href="about.php">About</a>
        <span style="color:white;">Hi, <?php echo htmlspecialchars($_SESSION['user']); ?></span>
        <a href="logout.php" style="color:white;">Logout</a>
        <button onclick="toggleDarkMode()" id="darkModeBtn" class="dark-btn">Dark Mode</button>
    </div>
</nav>

<div class="container">
    <div class="uni-header">
        <h3>Daffodil International University</h3>
        <p>Department of Software Engineering</p>
    </div>
    <h1>Test Email</h1>

    <?php if (!$isEmailConfigured): ?>
        <p class="msg error">Email is not configured yet. Save your SMTP sender details on Email Setup first.</p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="msg error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="msg success"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>

    <form class="notice-form" method="POST">
        <label>Recipient Email</label>
        <input
            type="email"
            name="recipient_email"
            placeholder="student@example.com"
            value="<?php echo htmlspecialchars($recipient); ?>"
            required
        >

        <button type="submit" class="btn">Send Test Email</button>
        <a href="email_settings.php" class="btn btn-secondary">Back to Email Setup</a>
    </form>
</div>

<script src="js/main.js"></script>
</body>
</html>
