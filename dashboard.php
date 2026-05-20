<?php
require_once __DIR__ . '/app.php';
require_login();

$rows = [];
$dbError = '';
try {
    $rows = fetch_evidence_rows(8);
    $total = evidence_count();
    $verified = verified_evidence_total($rows);
    $tampered = 0;
    foreach ($rows as $row) {
        if (evidence_status($row)['label'] === 'Tampered') {
            $tampered++;
        }
    }
} catch (Throwable $error) {
    $total = 0;
    $verified = 0;
    $tampered = 0;
    $dbError = $error->getMessage();
    write_custody_log('DASHBOARD_LOAD', 'ERROR', ['message' => $dbError]);
}

$logLines = latest_custody_lines(5);
render_header('Dashboard', 'dashboard');
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Custody console</p>
        <h1>Evidence overview</h1>
        <p class="muted">Live integrity status from the evidence database and the working vault.</p>
    </div>
    <div class="page-actions">
        <a class="button button-primary" href="upload.php">Upload evidence</a>
        <a class="button button-secondary" href="download.php">Open repository</a>
    </div>
</section>

<?php if ($dbError) { echo flash_message('error', 'Database unavailable: ' . $dbError); } ?>

<section class="stats-grid" aria-label="Evidence statistics">
    <div class="stat-card">
        <span>Total evidence</span>
        <strong><?php echo e($total); ?></strong>
    </div>
    <div class="stat-card">
        <span>Verified sample</span>
        <strong><?php echo e($verified); ?></strong>
    </div>
    <div class="stat-card">
        <span>Tamper alerts</span>
        <strong><?php echo e($tampered); ?></strong>
    </div>
    <div class="stat-card">
        <span>Audit entries</span>
        <strong><?php echo e(count(latest_custody_lines(5000))); ?></strong>
    </div>
</section>

<section class="content-card">
    <div class="content-card-header">
        <h2>Recent evidence</h2>
        <a class="button button-secondary" href="download.php">View all</a>
    </div>
    <table class="data-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Filename</th>
            <th>Integrity</th>
            <th>SHA-512</th>
            <th>Stored at</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$rows) { ?>
            <tr><td colspan="5">No evidence records available.</td></tr>
        <?php } ?>
        <?php foreach ($rows as $row) {
            $status = evidence_status($row);
            ?>
            <tr>
                <td>#<?php echo e($row['id'] ?? ''); ?></td>
                <td><?php echo e($row['filename'] ?? 'Unknown file'); ?></td>
                <td><span class="badge <?php echo e($status['class']); ?>"><?php echo e($status['label']); ?></span></td>
                <td><span class="hash"><?php echo e($row['hash'] ?? $row['sha512_hash'] ?? ''); ?></span></td>
                <td><?php echo e($row['uploaded_at'] ?? 'Recorded'); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</section>

<section class="content-card">
    <div class="content-card-header">
        <h2>Latest custody events</h2>
        <a class="button button-secondary" href="audit.php">Open log</a>
    </div>
    <div class="content-card-body">
        <pre class="log-view"><?php echo e(implode(PHP_EOL, $logLines) ?: 'No custody events have been logged yet.'); ?></pre>
    </div>
</section>
<?php render_footer(); ?>
