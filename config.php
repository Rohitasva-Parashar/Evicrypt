<?php

function env_value($key, $default = '')
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function db_connection($defaultDatabase)
{
    $conn = new mysqli(
        env_value('DB_HOST', 'localhost'),
        env_value('DB_USER', 'root'),
        env_value('DB_PASSWORD', ''),
        env_value('DB_DATABASE', $defaultDatabase)
    );

    if ($conn->connect_error) {
        http_response_code(500);
        die('Database connection failed');
    }

    return $conn;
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
