<?php
require_once __DIR__ . '/app.php';
require_login();

$rows = [];
$message = '';

try {
    $rows = fetch_evidence_rows(100);
} catch (Throwable $error) {
    $message = 'Unable to load evidence repository: ' . $error->getMessage();
    write_custody_log('REPOSITORY_LOAD', 'ERROR', ['message' => $error->getMessage()]);
}

render_header('Evidence Repository', 'repository');
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Repository</p>
        <h1>Evidence repository</h1>
        <p class="muted">Each download performs a SHA-512 verification and records the custody action.</p>
    </div>
    <div class="page-actions">
        <a class="button button-primary" href="upload.php">Upload evidence</a>
        <a class="button button-secondary" href="audit.php">Custody log</a>
    </div>
</section>

<?php if ($message) { echo flash_message('error', $message); } ?>

<section class="content-card">
    <table class="data-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Filename</th>
            <th>Integrity</th>
            <th>SHA-512</th>
            <th>Uploaded</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$rows) { ?>
            <tr><td colspan="6">No evidence records available.</td></tr>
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
                <td><a class="button button-secondary" href="download_handler.php?id=<?php echo e($row['id'] ?? ''); ?>">Verify and download</a></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</section>
<?php render_footer(); ?>
