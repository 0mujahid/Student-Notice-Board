<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config_helpers.php';

$config = loadAppConfig();
$success = isset($_GET['saved']) ? 'Email settings saved successfully.' : '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groqApiKey = trim($_POST['groq_api_key'] ?? '');
    $appBaseUrl = trim($_POST['app_base_url'] ?? '');
    $smtpHost = trim($_POST['smtp_host'] ?? '');
    $smtpPort = trim($_POST['smtp_port'] ?? '');
    $smtpSecure = trim($_POST['smtp_secure'] ?? 'tls');
    $smtpUsername = trim($_POST['smtp_username'] ?? '');
    $smtpPassword = preg_replace('/\s+/', '', trim($_POST['smtp_password'] ?? ''));
    $smtpFromEmail = trim($_POST['smtp_from_email'] ?? '');
    $smtpFromName = trim($_POST['smtp_from_name'] ?? '');

    $newConfig = $config;
    $newConfig['GROQ_API_KEY'] = $groqApiKey;
    $newConfig['APP_BASE_URL'] = $appBaseUrl;
    $newConfig['SMTP_HOST'] = $smtpHost;
    $newConfig['SMTP_PORT'] = $smtpPort;
    $newConfig['SMTP_SECURE'] = $smtpSecure;
    $newConfig['SMTP_USERNAME'] = $smtpUsername;
    $newConfig['SMTP_FROM_EMAIL'] = $smtpFromEmail;
    $newConfig['SMTP_FROM_NAME'] = $smtpFromName !== '' ? $smtpFromName : 'Student Noticeboard';

    if ($smtpPassword !== '') {
        $newConfig['SMTP_PASSWORD'] = $smtpPassword;
    } elseif (isset($_POST['clear_smtp_password'])) {
        $newConfig['SMTP_PASSWORD'] = '';
    }

    $hasPartialSmtp =
        ($newConfig['SMTP_HOST'] !== '') ||
        ($newConfig['SMTP_PORT'] !== '') ||
        ($newConfig['SMTP_USERNAME'] !== '') ||
        ($newConfig['SMTP_PASSWORD'] !== '') ||
        ($newConfig['SMTP_FROM_EMAIL'] !== '');

    if ($hasPartialSmtp && (
        $newConfig['SMTP_HOST'] === '' ||
        $newConfig['SMTP_PORT'] === '' ||
        $newConfig['SMTP_USERNAME'] === '' ||
        $newConfig['SMTP_PASSWORD'] === '' ||
        $newConfig['SMTP_FROM_EMAIL'] === ''
    )) {
        $error = 'Fill in host, port, username, password, and from email, or clear them all.';
    } elseif ($newConfig['SMTP_FROM_EMAIL'] !== '' && !filter_var($newConfig['SMTP_FROM_EMAIL'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid sender email address.';
    } elseif ($newConfig['SMTP_USERNAME'] !== '' && !filter_var($newConfig['SMTP_USERNAME'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid SMTP username email address.';
    } elseif ($newConfig['APP_BASE_URL'] !== '' && !filter_var($newConfig['APP_BASE_URL'], FILTER_VALIDATE_URL)) {
        $error = 'Public Site URL must be a valid full URL like http://192.168.0.10/Notice%20Board or https://example.com.';
    } elseif ($newConfig['SMTP_PORT'] !== '' && (!ctype_digit((string) $newConfig['SMTP_PORT']) || (int) $newConfig['SMTP_PORT'] <= 0)) {
        $error = 'SMTP port must be a positive number.';
    } elseif (!in_array($newConfig['SMTP_SECURE'], ['tls', 'ssl', 'none'], true)) {
        $error = 'Select a valid encryption option.';
    } elseif (
        in_array(strtolower($newConfig['SMTP_HOST']), ['smtp.gmail.com', 'smtp.googlemail.com'], true) &&
        $newConfig['SMTP_PASSWORD'] !== '' &&
        (ctype_digit($newConfig['SMTP_PASSWORD']) || strlen($newConfig['SMTP_PASSWORD']) !== 16)
    ) {
        $error = 'For Gmail or Google Workspace, enter a real 16-character Google App Password. Do not use your student ID or normal account password.';
    } elseif (!saveAppConfig($newConfig)) {
        $error = 'Could not save config.php. Check file permissions and try again.';
    } else {
        header('Location: email_settings.php?saved=1');
        exit;
    }
}

$config = loadAppConfig();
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
    <title>Email Settings</title>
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
    <h1>Email Settings</h1>
    <p style="text-align:center; color:#666; margin-bottom:20px;">
        Save your SMTP sender settings once, then use Test Email to verify delivery before posting notices.
    </p>
    <p style="text-align:center; color:#666; margin-bottom:20px;">
        If students open emails on another device, set Public Site URL to your reachable LAN or public URL so attachment downloads work there too.
    </p>
    <p style="text-align:center; color:#666; margin-bottom:20px;">
        If you use Gmail or Google Workspace, use <code>smtp.gmail.com</code>, port <code>587</code>, <code>TLS</code>, and a Google App Password.
    </p>

    <?php if ($error): ?>
        <p class="msg error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="msg success"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>

    <p class="msg <?php echo $isEmailConfigured ? 'success' : 'error'; ?>">
        <?php echo $isEmailConfigured ? 'Email notifications are configured.' : 'Email notifications are not configured yet.'; ?>
    </p>

    <form class="notice-form" method="POST">
        <label>SMTP Host</label>
        <input
            type="text"
            name="smtp_host"
            placeholder="smtp.gmail.com"
            value="<?php echo htmlspecialchars($config['SMTP_HOST']); ?>"
        >

        <label>Public Site URL (optional)</label>
        <input
            type="text"
            name="app_base_url"
            placeholder="http://192.168.0.10/Notice%20Board"
            value="<?php echo htmlspecialchars($config['APP_BASE_URL']); ?>"
        >

        <label>SMTP Port</label>
        <input
            type="text"
            name="smtp_port"
            placeholder="587"
            value="<?php echo htmlspecialchars($config['SMTP_PORT']); ?>"
        >

        <label>Encryption</label>
        <select name="smtp_secure">
            <option value="tls" <?php echo $config['SMTP_SECURE'] === 'tls' ? 'selected' : ''; ?>>TLS / STARTTLS</option>
            <option value="ssl" <?php echo $config['SMTP_SECURE'] === 'ssl' ? 'selected' : ''; ?>>SSL</option>
            <option value="none" <?php echo $config['SMTP_SECURE'] === 'none' ? 'selected' : ''; ?>>None</option>
        </select>

        <label>SMTP Username</label>
        <input
            type="email"
            name="smtp_username"
            placeholder="your-email@example.com"
            value="<?php echo htmlspecialchars($config['SMTP_USERNAME']); ?>"
        >

        <label>SMTP Password / App Password</label>
        <input
            type="password"
            name="smtp_password"
            placeholder="Enter a new SMTP password"
        >
        <small class="char-count">Current value: <?php echo htmlspecialchars(maskSecret($config['SMTP_PASSWORD'])); ?></small>

        <div class="checkbox-group">
            <input type="checkbox" name="clear_smtp_password" id="clear_smtp_password">
            <label for="clear_smtp_password">Clear saved SMTP password</label>
        </div>

        <label>From Email</label>
        <input
            type="email"
            name="smtp_from_email"
            placeholder="your-email@example.com"
            value="<?php echo htmlspecialchars($config['SMTP_FROM_EMAIL']); ?>"
        >

        <label>From Name</label>
        <input
            type="text"
            name="smtp_from_name"
            placeholder="Student Noticeboard"
            value="<?php echo htmlspecialchars($config['SMTP_FROM_NAME']); ?>"
        >

        <label>GROQ API Key (optional)</label>
        <input
            type="text"
            name="groq_api_key"
            placeholder="Optional: keep AI chat working too"
            value="<?php echo htmlspecialchars($config['GROQ_API_KEY']); ?>"
        >

        <button type="submit" class="btn">Save Settings</button>
        <a href="test_email.php" class="btn btn-secondary">Go to Test Email</a>
    </form>
</div>

<script src="js/main.js"></script>
</body>
</html>
