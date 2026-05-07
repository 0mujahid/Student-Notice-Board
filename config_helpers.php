<?php
function getConfigFilePath() {
    return __DIR__ . '/config.php';
}

function getDefaultAppConfig() {
    return [
        'GROQ_API_KEY' => '',
        'APP_BASE_URL' => '',
        'SMTP_HOST' => 'smtp.gmail.com',
        'SMTP_PORT' => '587',
        'SMTP_SECURE' => 'tls',
        'SMTP_USERNAME' => '',
        'SMTP_PASSWORD' => '',
        'SMTP_FROM_EMAIL' => '',
        'SMTP_FROM_NAME' => 'Student Noticeboard',
    ];
}

function loadAppConfig() {
    $config = getDefaultAppConfig();
    $configPath = getConfigFilePath();

    if (file_exists($configPath)) {
        require $configPath;

        foreach (array_keys($config) as $key) {
            if (defined($key)) {
                $config[$key] = (string) constant($key);
            }
        }

        if ($config['SMTP_USERNAME'] === '' && defined('GMAIL_ADDRESS')) {
            $config['SMTP_USERNAME'] = (string) GMAIL_ADDRESS;
        }

        if ($config['SMTP_FROM_EMAIL'] === '' && defined('GMAIL_ADDRESS')) {
            $config['SMTP_FROM_EMAIL'] = (string) GMAIL_ADDRESS;
        }

        if ($config['SMTP_PASSWORD'] === '' && defined('GMAIL_APP_PASSWORD')) {
            $config['SMTP_PASSWORD'] = (string) GMAIL_APP_PASSWORD;
        }
    }

    return $config;
}

function saveAppConfig(array $values) {
    $config = array_merge(getDefaultAppConfig(), $values);
    $content = "<?php\n";

    foreach ($config as $key => $value) {
        $content .= "if (!defined(" . var_export($key, true) . ")) define(" . var_export($key, true) . ", " . var_export($value, true) . ");\n";
    }

    $content .= "?>\n";

    return file_put_contents(getConfigFilePath(), $content) !== false;
}

function maskSecret($value) {
    if ($value === '') {
        return 'Not set';
    }

    if (strlen($value) <= 4) {
        return str_repeat('*', strlen($value));
    }

    return str_repeat('*', max(0, strlen($value) - 4)) . substr($value, -4);
}
?>
