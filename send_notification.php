<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config_helpers.php';
require_once __DIR__ . '/notice_attachment_helpers.php';
include __DIR__ . '/db.php';

$configPath = __DIR__ . '/config.php';
if (file_exists($configPath)) {
    require_once $configPath;
}

function loadMailSettings() {
    $config = loadAppConfig();

    $host = trim((string) ($config['SMTP_HOST'] ?? 'smtp.gmail.com'));
    $port = (int) ($config['SMTP_PORT'] ?? 587);
    $secure = strtolower(trim((string) ($config['SMTP_SECURE'] ?? 'tls')));

    // Normalize common Gmail / Google Workspace settings so 587 never gets paired with SSL.
    if ($host === 'smtp.gmail.com') {
        if ($port === 587 && $secure === 'ssl') {
            $secure = 'tls';
        } elseif ($port === 465 && $secure === 'tls') {
            $secure = 'ssl';
        }
    }

    return [
        'host' => $host,
        'port' => $port,
        'secure' => $secure,
        'username' => trim((string) ($config['SMTP_USERNAME'] ?? '')),
        'password' => trim((string) ($config['SMTP_PASSWORD'] ?? '')),
        'from_email' => trim((string) ($config['SMTP_FROM_EMAIL'] ?? '')),
        'from_name' => trim((string) ($config['SMTP_FROM_NAME'] ?? 'Student Noticeboard')),
    ];
}

function isEmailConfigured() {
    $settings = loadMailSettings();

    return
        $settings['host'] !== '' &&
        $settings['port'] > 0 &&
        $settings['username'] !== '' &&
        $settings['password'] !== '' &&
        $settings['from_email'] !== '';
}

function createConfiguredMailer() {
    if (!isEmailConfigured()) {
        throw new Exception('Email notifications are not configured in Email Setup.');
    }

    $settings = loadMailSettings();
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $settings['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $settings['username'];
    $mail->Password = $settings['password'];
    $mail->Port = $settings['port'];
    $mail->CharSet = 'UTF-8';

    if ($settings['secure'] === 'ssl') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($settings['secure'] === 'none') {
        $mail->SMTPSecure = false;
        $mail->SMTPAutoTLS = false;
    } else {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    }

    $mail->setFrom($settings['from_email'], $settings['from_name'] !== '' ? $settings['from_name'] : 'Student Noticeboard');

    return $mail;
}

function normalizeNoticeText($text) {
    $text = preg_replace("/\\\\r\\\\n|\\\\n|\\\\r|\r\n|\r/", "\n", (string) $text);
    return trim($text);
}

function buildNoticeEmailHtml($title, $category, $message, $attachment = null, $noticeId = null) {
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeCategory = htmlspecialchars($category, ENT_QUOTES, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars(normalizeNoticeText($message), ENT_QUOTES, 'UTF-8'));
    $attachmentMarkup = '';

    if (!empty($attachment['attachment_name'])) {
        $attachmentUrl = $noticeId ? buildAttachmentPublicUrl($noticeId) : null;
        $safeAttachmentName = htmlspecialchars($attachment['attachment_name'], ENT_QUOTES, 'UTF-8');
        $safeAttachmentSize = !empty($attachment['attachment_size']) ? htmlspecialchars(normalizeAttachmentSizeLabel((int) $attachment['attachment_size']), ENT_QUOTES, 'UTF-8') : '';

        if ($attachmentUrl) {
            $attachmentMarkup = '<p style="margin-top: 16px;"><strong>Attachment:</strong> <a href="' . htmlspecialchars($attachmentUrl, ENT_QUOTES, 'UTF-8') . '">' . $safeAttachmentName . '</a>'
                . ($safeAttachmentSize !== '' ? ' (' . $safeAttachmentSize . ')' : '')
                . '<br><span style="color:#666;">The file is also attached to this email.</span></p>';
        } else {
            $attachmentMarkup = '<p style="margin-top: 16px;"><strong>Attachment:</strong> ' . $safeAttachmentName
                . ($safeAttachmentSize !== '' ? ' (' . $safeAttachmentSize . ')' : '')
                . '<br><span style="color:#666;">The file is attached to this email for direct download.</span></p>';
        }
    }

    return '
        <div style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
            <p>Hello,</p>
            <p>A new notice has been posted on the Student Noticeboard.</p>
            <p><strong>Title:</strong> ' . $safeTitle . '<br><strong>Category:</strong> ' . $safeCategory . '</p>
            <div style="padding: 16px; background: #f8f9fb; border: 1px solid #dbe2ea; border-radius: 8px; white-space: normal;">
                ' . $safeMessage . '
            </div>
            ' . $attachmentMarkup . '
            <p style="margin-top: 16px;">Visit the noticeboard to read more.</p>
            <p>Daffodil International University<br>Department of Software Engineering</p>
        </div>
    ';
}

function buildNoticeEmailText($title, $category, $message, $attachment = null, $noticeId = null) {
    $normalizedMessage = normalizeNoticeText($message);
    $attachmentBlock = '';

    if (!empty($attachment['attachment_name'])) {
        $attachmentBlock = "\nAttachment: " . $attachment['attachment_name'];

        if (!empty($attachment['attachment_size'])) {
            $attachmentBlock .= ' (' . normalizeAttachmentSizeLabel((int) $attachment['attachment_size']) . ')';
        }

        $attachmentUrl = $noticeId ? buildAttachmentPublicUrl($noticeId) : null;

        if ($attachmentUrl) {
            $attachmentBlock .= "\nDownload: " . $attachmentUrl;
            $attachmentBlock .= "\nThe file is also attached to this email.";
        } else {
            $attachmentBlock .= "\nThe file is attached to this email for direct download.";
        }
    }

    return "Hello,\n\n"
        . "A new notice has been posted on the Student Noticeboard.\n\n"
        . "Title: $title\n"
        . "Category: $category\n\n"
        . $normalizedMessage . $attachmentBlock . "\n\n"
        . "Visit the noticeboard to read more.\n\n"
        . "Daffodil International University\n"
        . "Department of Software Engineering";
}

function sendEmailToRecipient($recipientEmail, $subject, $body, $htmlBody = null, $attachment = null) {
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok' => false,
            'error' => 'Recipient email address is not valid.',
        ];
    }

    try {
        $mail = createConfiguredMailer();
        $mail->addAddress($recipientEmail);
        $mail->Subject = $subject;

        if ($htmlBody !== null) {
            $mail->isHTML(true);
            $mail->Body = $htmlBody;
            $mail->AltBody = $body;
        } else {
            $mail->Body = $body;
        }

        if (!empty($attachment['attachment_path']) && !empty($attachment['attachment_name'])) {
            $absoluteAttachmentPath = getAbsoluteNoticeAttachmentPath($attachment['attachment_path']);

            if ($absoluteAttachmentPath) {
                $mail->addAttachment($absoluteAttachmentPath, $attachment['attachment_name']);
            }
        }

        $mail->send();

        return [
            'ok' => true,
            'error' => '',
        ];
    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
        $settings = loadMailSettings();

        if (
            stripos($errorMessage, 'Could not authenticate') !== false &&
            $settings['host'] === 'smtp.gmail.com'
        ) {
            $errorMessage = 'SMTP authentication failed. For Gmail or Google Workspace, use a real Google App Password in Email Setup, not your normal password or student ID.';
        }

        error_log('Student Noticeboard mail error for ' . $recipientEmail . ': ' . $errorMessage);

        return [
            'ok' => false,
            'error' => 'Failed to send to ' . $recipientEmail . ': ' . $errorMessage,
        ];
    }
}

function sendNotificationEmails($title, $message, $category, $noticeId = null, $attachment = null) {
    global $conn;

    if (!isEmailConfigured()) {
        return [
            'status' => 'not_configured',
            'registered' => 0,
            'sent' => 0,
            'failed' => 0,
            'errors' => ['Email notifications are not configured in Email Setup.'],
        ];
    }

    $result = mysqli_query($conn, "SELECT email FROM student_emails");

    if (!$result) {
        return [
            'status' => 'query_failed',
            'registered' => 0,
            'sent' => 0,
            'failed' => 0,
            'errors' => ['Could not load registered email addresses.'],
        ];
    }

    $registered = mysqli_num_rows($result);

    if ($registered == 0) {
        return [
            'status' => 'no_subscribers',
            'registered' => 0,
            'sent' => 0,
            'failed' => 0,
            'errors' => [],
        ];
    }

    $sent = 0;
    $failed = 0;
    $errors = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $plainTextBody = buildNoticeEmailText($title, $category, $message, $attachment, $noticeId);
        $htmlBody = buildNoticeEmailHtml($title, $category, $message, $attachment, $noticeId);

        $mailResult = sendEmailToRecipient(
            $row['email'],
            'New Notice: ' . $title,
            $plainTextBody,
            $htmlBody,
            $attachment
        );

        if ($mailResult['ok']) {
            $sent++;
        } else {
            $failed++;
            $errors[] = $mailResult['error'];
        }
    }

    return [
        'status' => $failed > 0 ? 'partial_failure' : 'sent',
        'registered' => $registered,
        'sent' => $sent,
        'failed' => $failed,
        'errors' => $errors,
    ];
}
?>
