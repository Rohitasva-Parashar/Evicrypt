<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect_to($path)
{
    header('Location: ' . $path);
    exit;
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function require_login()
{
    if (!current_user()) {
        $next = basename($_SERVER['REQUEST_URI'] ?? 'dashboard.php');
        redirect_to('login.php?next=' . urlencode($next));
    }
}

function table_has_column(mysqli $conn, $table, $column)
{
    static $cache = [];
    $key = $table . '.' . $column;

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $conn->prepare(
        'SELECT COUNT(*) AS total
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?'
    );
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $cache[$key] = (int) ($row['total'] ?? 0) > 0;
    return $cache[$key];
}

function bind_stmt(mysqli_stmt $stmt, $types, array &$params)
{
    $refs = [];
    foreach ($params as $key => &$value) {
        $refs[$key] = &$value;
    }

    $stmt->bind_param($types, ...$refs);
}

function client_ip()
{
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

function write_custody_log($action, $status, array $context = [])
{
    $path = custody_log_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $user = current_user();
    $parts = [
        '[' . date('Y-m-d H:i:s') . ']',
        'action=' . sanitize_log_value($action),
        'status=' . sanitize_log_value($status),
        'user=' . sanitize_log_value($user['email'] ?? 'guest'),
        'ip=' . sanitize_log_value(client_ip()),
    ];

    foreach ($context as $key => $value) {
        if (is_array($value)) {
            $value = json_encode($value);
        }
        $parts[] = sanitize_log_value($key) . '=' . sanitize_log_value($value);
    }

    file_put_contents($path, implode(' | ', $parts) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function sanitize_log_value($value)
{
    $value = (string) $value;
    $value = str_replace(["\r", "\n", '|'], [' ', ' ', '/'], $value);
    return trim($value);
}

function fetch_evidence_rows($limit = 50)
{
    $conn = evidence_db_connection();
    $limit = max(1, min((int) $limit, 200));
    $result = $conn->query("SELECT * FROM evidence ORDER BY id DESC LIMIT $limit");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function evidence_count()
{
    $conn = evidence_db_connection();
    $result = $conn->query('SELECT COUNT(*) AS total FROM evidence');
    $row = $result->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

function evidence_status(array $row)
{
    $storedHash = (string) ($row['hash'] ?? $row['sha512_hash'] ?? '');
    $filePath = (string) ($row['filepath'] ?? '');

    if ($storedHash === '') {
        return ['label' => 'No hash', 'class' => 'warning', 'current_hash' => ''];
    }

    if ($filePath === '' || !is_file($filePath)) {
        return ['label' => 'Missing file', 'class' => 'danger', 'current_hash' => ''];
    }

    $currentHash = hash_file('sha512', $filePath);
    if (hash_equals($storedHash, $currentHash)) {
        return ['label' => 'Verified', 'class' => 'success', 'current_hash' => $currentHash];
    }

    return ['label' => 'Tampered', 'class' => 'danger', 'current_hash' => $currentHash];
}

function verified_evidence_total(array $rows)
{
    $count = 0;
    foreach ($rows as $row) {
        if (evidence_status($row)['label'] === 'Verified') {
            $count++;
        }
    }
    return $count;
}

function latest_custody_lines($limit = 60)
{
    $path = custody_log_path();
    if (!is_file($path)) {
        return [];
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_slice($lines ?: [], -1 * max(1, (int) $limit));
}

function render_header($title, $active = '')
{
    $user = current_user();
    $appTitle = $title . ' | EviCrypt';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($appTitle); ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php if ($user) { ?>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php">
            <span class="brand-mark">EC</span>
            <span>EviCrypt</span>
        </a>
        <nav class="side-nav" aria-label="Primary">
            <a class="<?php echo $active === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a>
            <a class="<?php echo $active === 'upload' ? 'active' : ''; ?>" href="upload.php">Upload Evidence</a>
            <a class="<?php echo $active === 'repository' ? 'active' : ''; ?>" href="download.php">Evidence Repository</a>
            <a class="<?php echo $active === 'audit' ? 'active' : ''; ?>" href="audit.php">Custody Log</a>
        </nav>
        <div class="sidebar-user">
            <strong><?php echo e($user['email']); ?></strong>
            <span><?php echo e($user['department'] ?? 'Forensics Unit'); ?></span>
            <a href="logout.php">Sign out</a>
        </div>
    </aside>
    <main class="main-panel">
<?php } else { ?>
<header class="public-nav">
    <a class="brand" href="index.html">
        <span class="brand-mark">EC</span>
        <span>EviCrypt</span>
    </a>
    <nav>
        <a href="login.php">Login</a>
        <a class="button button-primary" href="signup.php">Create account</a>
    </nav>
</header>
<main>
<?php } ?>
    <?php
}

function render_footer()
{
    $user = current_user();
    ?>
    </main>
<?php if ($user) { ?>
</div>
<?php } ?>
</body>
</html>
    <?php
}

function flash_message($type, $message)
{
    return '<div class="notice notice-' . e($type) . '">' . e($message) . '</div>';
}
