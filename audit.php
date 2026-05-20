<?php
require_once __DIR__ . '/app.php';
require_login();

$lines = array_reverse(latest_custody_lines(300));

render_header('Custody Log', 'audit');
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Text audit trail</p>
        <h1>Chain-of-custody log</h1>
        <p class="muted">Each login, OTP request, upload, hash, backup, tamper alert, restoration, and download is appended to the text log.</p>
    </div>
    <div class="page-actions">
        <a class="button button-primary" href="upload.php">Upload evidence</a>
        <a class="button button-secondary" href="download.php">Repository</a>
    </div>
</section>

<section class="content-card">
    <div class="content-card-header">
        <h2>Latest entries</h2>
        <span class="muted"><?php echo e(custody_log_path()); ?></span>
    </div>
    <div class="content-card-body">
        <pre class="log-view"><?php echo e(implode(PHP_EOL, $lines) ?: 'No custody events have been logged yet.'); ?></pre>
    </div>
</section>
<?php render_footer(); ?>
