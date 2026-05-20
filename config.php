<?php

function load_env_file()
{
    $path = __DIR__ . '/.env';
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, "\"'");

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

load_env_file();

function env_value($key, $default = '')
{
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

function db_connection($database)
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(
        env_value('DB_HOST', 'localhost'),
        env_value('DB_USER', 'root'),
        env_value('DB_PASSWORD', ''),
        $database
    );

    $conn->set_charset('utf8mb4');
    return $conn;
}

function auth_db_connection()
{
    return db_connection(env_value('AUTH_DB_DATABASE', env_value('DB_DATABASE', 'evicrypt')));
}

function evidence_db_connection()
{
    return db_connection(env_value('EVIDENCE_DB_DATABASE', 'forensics'));
}

function smtp_config()
{
    return [
        'host' => env_value('SMTP_HOST', 'smtp.gmail.com'),
        'username' => env_value('SMTP_USERNAME'),
        'password' => env_value('SMTP_PASSWORD'),
        'port' => (int) env_value('SMTP_PORT', '587'),
        'from_email' => env_value('SMTP_FROM_EMAIL', env_value('SMTP_USERNAME')),
        'from_name' => env_value('SMTP_FROM_NAME', 'EviCrypt'),
    ];
}

function evidence_test_dir()
{
    return rtrim(env_value('EVIDENCE_TEST_DIR', 'C:/test'), '/\\');
}

function evidence_backup_dir()
{
    return rtrim(env_value('EVIDENCE_BACKUP_DIR', 'C:/real'), '/\\');
}

function custody_log_path()
{
    $path = env_value('CUSTODY_LOG_PATH', __DIR__ . '/logs/chain_of_custody.log');
    if (preg_match('/^[A-Za-z]:[\/\\\\]/', $path) || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
        return $path;
    }

    return __DIR__ . DIRECTORY_SEPARATOR . $path;
}

function app_env()
{
    return env_value('APP_ENV', 'local');
}
