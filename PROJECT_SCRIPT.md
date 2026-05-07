# Student Noticeboard Project Script

## 1. Project Introduction Script

Assalamu Alaikum / Good morning everyone.

Today I am presenting our project, **Student Noticeboard**. This is a web-based application developed for **Daffodil International University, Department of Software Engineering**. The main goal of this project is to make notice management easier for teachers and more accessible for students.

In the traditional system, students may miss important notices because they are shared in limited places or only for a short time. Our system solves that problem by providing a centralized online noticeboard where notices can be posted, viewed, searched, filtered, and managed from one place.

This project is built using **PHP, MySQL, JavaScript, HTML, CSS, and PHPMailer**. It supports teacher login, notice posting, email notification delivery, file attachments, AI-based notice assistance, and student email registration.

---

## 2. Main Objectives

The main objectives of this project are:

1. To create a centralized online noticeboard for university notices.
2. To allow teachers/admins to post, edit, and delete notices securely.
3. To allow students to quickly search and read notices.
4. To send notice notifications by email to subscribed students.
5. To support notice attachments like PDF, DOCX, images, and ZIP files.
6. To provide an AI assistant that answers questions based on posted notices.

---

## 3. Core Features of the Project

### 3.1 Public Features for Students

1. View all published notices from the home page.
2. Search notices by keyword.
3. Filter notices by category such as General, Exam, Event, and Result.
4. Sort notices by newest or oldest.
5. Download notice attachments.
6. Register email to receive future notifications.
7. Ask the AI assistant questions about available notices.
8. Use dark mode for a better viewing experience.
9. Copy and print notice content from the notice card.
10. Send a message through the contact form.

### 3.2 Admin / Teacher Features

1. Login using username and password.
2. Post a new notice with title, message, category, importance flag, expiry date, and attachment.
3. Edit any existing notice.
4. Delete notices.
5. Configure SMTP email settings.
6. Save a Groq API key for richer AI responses.
7. Send a test email to verify SMTP configuration.
8. Automatically send email notifications when a new notice is posted.

---

## 4. File-by-File Project Flow

### `index.php`

This is the main homepage of the system.

It performs the following tasks:

1. Starts the session.
2. Connects to the database.
3. Reads search, category, and sorting options from the URL.
4. Loads notice records from the `notices` table.
5. Displays all notices in card format.
6. Shows attachment links, notice metadata, and action buttons.
7. Displays the AI assistant chatbox.
8. Shows admin-only menu options if a teacher is logged in.

### `login.php`

This page is used for teacher login.

Flow:

1. Starts a session.
2. Prevents logged-in users from opening the login page again.
3. Reads username and password from the login form.
4. Hashes the password with `MD5`.
5. Checks the `users` table for a matching user.
6. If matched, stores the username and role in the session.
7. Redirects the teacher to the homepage.

### `logout.php`

This page destroys the login session and logs the teacher out.

### `post_notice.php`

This page allows an authenticated teacher to post a new notice.

Flow:

1. Checks whether a teacher is logged in.
2. Reads title, message, category, important flag, and expiry date from the form.
3. Processes the attachment using the attachment helper.
4. Inserts the notice into the `notices` table.
5. Calls the notification module to send email notifications.
6. Shows success, error, or email delivery status.

### `edit_notice.php`

This page allows editing an existing notice.

Flow:

1. Checks login.
2. Reads the notice ID from the URL.
3. Loads the existing notice from the database.
4. Updates the notice text, category, importance, expiry date, and attachment if changed.
5. Removes old attachment files if necessary.

### `delete_notice.php`

This page deletes a notice.

Flow:

1. Checks login.
2. Reads the notice ID.
3. Loads attachment path from the database.
4. Deletes the notice row.
5. Deletes the attachment file if it exists.
6. Redirects back to the homepage.

### `register_email.php`

This page allows students to register their email addresses.

Flow:

1. Reads the submitted email.
2. Checks whether it already exists in the `student_emails` table.
3. If not, inserts the email into the table.
4. Displays success or duplicate message.

### `email_settings.php`

This page is for admin configuration.

It stores:

1. Groq API key.
2. Public app base URL.
3. SMTP host.
4. SMTP port.
5. Encryption type.
6. SMTP username.
7. SMTP password.
8. Sender email.
9. Sender name.

It validates configuration and writes all settings into `config.php`.

### `test_email.php`

This page sends a sample email to verify that SMTP is configured correctly.

### `send_notification.php`

This is the core email module.

It:

1. Loads SMTP settings.
2. Creates a PHPMailer instance.
3. Builds email content in HTML and plain text.
4. Loads all student emails from the database.
5. Sends the notice to every registered student.
6. Tracks total sent, failed, and errors.

### `ai_chat.php`

This file powers the AI assistant.

It:

1. Receives a question from the chatbox.
2. Loads all notices from the database.
3. If a Groq API key exists, sends the prompt to Groq.
4. If no Groq API key exists, it uses local keyword matching on the notices.
5. Returns the response as JSON to the frontend chatbox.

### `contact.php`

This page collects contact messages and stores them in the `contacts` table.

### `download_attachment.php`

This page securely downloads a notice attachment by notice ID.

### `notice_attachment_helpers.php`

This helper file manages upload, validation, storage, path building, file size display, and file deletion for notice attachments.

### `config_helpers.php`

This helper file manages loading, saving, masking, and default values of application configuration.

### `db.php`

This file creates the MySQL database connection and ensures attachment-related columns exist in the `notices` table.

### `js/main.js`

This file handles:

1. Character counters for form fields.
2. Dark mode.
3. Copy notice.
4. Print notice.
5. Open and close AI chat.
6. Send AI messages using `fetch`.

---

## 5. Custom Functions Description

### 5.1 Functions in `db.php`

#### `ensureNoticeAttachmentColumns($conn)`

This function checks whether the `notices` table already has attachment-related columns. If any required column is missing, it automatically adds that column using `ALTER TABLE`.

The columns it ensures are:

1. `attachment_path`
2. `attachment_name`
3. `attachment_type`
4. `attachment_size`

This makes the system more flexible because it can update the schema automatically when attachment support is added.

---

### 5.2 Functions in `config_helpers.php`

#### `getConfigFilePath()`

Returns the file path of `config.php`.

#### `getDefaultAppConfig()`

Returns the default configuration array for:

1. Groq API key
2. App base URL
3. SMTP host
4. SMTP port
5. SMTP security
6. SMTP username
7. SMTP password
8. Sender email
9. Sender name

#### `loadAppConfig()`

Loads values from `config.php`, merges them with the default configuration, and returns the final app configuration array.

#### `saveAppConfig(array $values)`

Writes configuration values into `config.php`.

#### `maskSecret($value)`

Hides most characters of a saved secret when showing it on the settings page.

---

### 5.3 Functions in `notice_attachment_helpers.php`

#### `getNoticeAttachmentDirectory()`

Returns the folder path where notice attachments are stored.

#### `ensureNoticeAttachmentDirectoryExists()`

Creates the upload folder if it does not already exist.

#### `getAllowedNoticeAttachmentExtensions()`

Returns the list of allowed file extensions:

PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG, TXT, ZIP.

#### `getMaxNoticeAttachmentSize()`

Returns the maximum allowed file size, which is 10 MB.

#### `normalizeAttachmentSizeLabel($bytes)`

Converts raw byte size into a readable format like KB or MB.

#### `buildAttachmentPublicUrl($noticeId)`

Builds a public download URL for a notice attachment so it can be included in email notifications.

#### `getAbsoluteNoticeAttachmentPath($relativePath)`

Converts a relative attachment path into an absolute server path.

#### `uploadNoticeAttachment($file)`

Validates the uploaded file, checks type and size, creates a safe filename, and moves the file into the upload folder.

#### `deleteNoticeAttachmentFile($relativePath)`

Deletes an attachment file from the server.

---

### 5.4 Functions in `send_notification.php`

#### `loadMailSettings()`

Reads SMTP settings from app configuration and normalizes Gmail-related TLS and SSL rules.

#### `isEmailConfigured()`

Checks whether all required SMTP values are present.

#### `createConfiguredMailer()`

Creates and returns a configured PHPMailer object.

#### `normalizeNoticeText($text)`

Normalizes line breaks in notice text before using it in email output.

#### `buildNoticeEmailHtml($title, $category, $message, $attachment = null, $noticeId = null)`

Builds the HTML email body for a notice.

#### `buildNoticeEmailText($title, $category, $message, $attachment = null, $noticeId = null)`

Builds the plain-text version of the same email.

#### `sendEmailToRecipient($recipientEmail, $subject, $body, $htmlBody = null, $attachment = null)`

Sends an email to one recipient and returns success or failure information.

#### `sendNotificationEmails($title, $message, $category, $noticeId = null, $attachment = null)`

Loads all registered student emails and sends the notice email to each one. It also returns delivery statistics such as total sent and total failed.

---

### 5.5 Functions in `ai_chat.php`

#### `respondJson($reply)`

Sends a JSON response back to the browser.

#### `normalizeForMatch($text)`

Normalizes text into lowercase and removes special characters so matching becomes easier.

#### `extractKeywords($question)`

Removes stop words and extracts useful keywords from the student question.

#### `containsDateLikeText($text)`

Checks whether a line contains date-like text.

#### `splitIntoSegments($text)`

Splits notice content into smaller lines or sentence segments.

#### `summarizeNotice(array $notice, array $keywords, $preferDates = false)`

Creates a short answer from the most relevant parts of a notice.

#### `buildLocalReply($question, array $noticeRows)`

Builds a local response without using the Groq API by ranking notices based on the question.

#### `askGroq($apiKey, $prompt)`

Sends the final prompt to the Groq API and returns the AI response.

---

### 5.6 Functions in `js/main.js`

#### `toggleDarkMode()`

Switches between dark mode and light mode and stores the selected theme in local storage.

#### `copyNotice(title, message)`

Copies notice text into the clipboard.

#### `printNotice(title, message)`

Opens a print window for a notice.

#### `toggleChat()`

Opens or closes the AI chat body.

#### `sendMessage()`

Sends a student question to `ai_chat.php` using `fetch` and shows the returned answer in the chatbox.

---

## 6. Database Connection Description

The database connection is handled in the `db.php` file.

### Connection Variables

The project uses these variables:

1. `$host = "127.0.0.1";`
2. `$user = "root";`
3. `$password = "";`
4. `$database = "noticeboard";`

### Connection Process

The code uses:

```php
$conn = mysqli_connect($host, $user, $password, $database);
```

If the connection fails, the project stops execution and shows:

```php
die("Connection failed: " . mysqli_connect_error());
```

### Why `db.php` is Important

Every page that needs database access includes this file. So instead of writing connection code again and again, the developer only uses:

```php
include 'db.php';
```

This improves code reuse and keeps the project organized.

### Additional Responsibility of `db.php`

Besides connecting to MySQL, `db.php` also checks whether the `notices` table has the required attachment columns. If not, it creates them automatically.

---

## 7. Database Tables Used in This Project

Based on the codebase, the main tables are:

### 7.1 `users`

Used for teacher/admin login.

Expected fields:

1. `id`
2. `username`
3. `password`
4. `role`

### 7.2 `notices`

Stores all posted notices.

Expected fields:

1. `id`
2. `title`
3. `message`
4. `category`
5. `is_important`
6. `created_at`
7. `expiry_date`
8. `attachment_path`
9. `attachment_name`
10. `attachment_type`
11. `attachment_size`

### 7.3 `student_emails`

Stores student subscription emails.

Expected fields:

1. `id`
2. `email`

### 7.4 `contacts`

Stores contact form submissions.

Expected fields:

1. `id`
2. `name`
3. `email`
4. `message`

---

## 8. Short Viva / Presentation Script

You can speak like this during presentation:

“Our project name is Student Noticeboard. It is a PHP and MySQL based web application developed for Daffodil International University. The main purpose of this system is to publish and manage notices digitally so that students can access them from anywhere.

In this project, teachers can log in and post notices with category, expiry date, importance marking, and file attachments. Students can search notices, filter by category, sort by time, and register their email to receive automatic notifications whenever a new notice is published.

We also implemented SMTP email configuration using PHPMailer. This allows the admin to send test emails and automatically notify all subscribed students when a new notice is posted.

Another important feature is the AI assistant. Students can ask questions like ‘What is the final exam date?’ and the assistant answers based on the posted notices. If a Groq API key is configured, the system uses AI. Otherwise, it still works using local notice matching.

The database connection is handled from a single `db.php` file using `mysqli_connect`, and all pages include this file whenever database access is needed. The main tables of the project are `users`, `notices`, `student_emails`, and `contacts`.

So overall, our project reduces communication gaps between teachers and students and makes notice management faster, easier, and more organized.”

---

## 9. Conclusion

This project demonstrates a complete notice management workflow with:

1. Authentication
2. CRUD operations
3. Search and filter
4. Attachments
5. Email notifications
6. AI assistance
7. Contact collection
8. Simple user-friendly interface

It is a practical academic web application and can be extended further with stronger security, student login, role-based permissions, and better analytics in the future.
