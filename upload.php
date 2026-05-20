<?php
require_once __DIR__ . '/app.php';
require_login();

$message = '';
$messageType = 'info';
$uploadedHash = '';
$uploadedId = '';

function ensure_storage_dir($path)
{
    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }
}

function safe_storage_name($filename)
{
    $name = basename($filename);
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    return date('Ymd_His') . '_' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $caseId = trim($_POST['case_id'] ?? '');
    $custodian = trim($_POST['custodian'] ?? (current_user()['email'] ?? ''));
    $description = trim($_POST['description'] ?? '');
    $maxSize = (int) env_value('MAX_EVIDENCE_BYTES', (string) (1024 * 1024 * 1024));

    try {
        if (!isset($_FILES['evidence']) || $_FILES['evidence']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Select a valid evidence file.');
        }

        $file = $_FILES['evidence'];
        if ($file['size'] > $maxSize) {
            throw new RuntimeException('Upload failed: file exceeds the configured size limit.');
        }

        $testDir = evidence_test_dir();
        $backupDir = evidence_backup_dir();
        ensure_storage_dir($testDir);
        ensure_storage_dir($backupDir);

        $storedName = safe_storage_name($file['name']);
        $destTest = $testDir . DIRECTORY_SEPARATOR . $storedName;
        $destBackup = $backupDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destTest)) {
            throw new RuntimeException('Unable to move uploaded evidence into the working vault.');
        }

        if (!copy($destTest, $destBackup)) {
            throw new RuntimeException('Evidence uploaded, but backup copy could not be created.');
        }

        $hash = hash_file('sha512', $destTest);
        $conn = evidence_db_connection();

        $check = $conn->prepare('SELECT id FROM evidence WHERE hash = ? LIMIT 1');
        $check->bind_param('s', $hash);
        $check->execute();
        $existing = $check->get_result()->fetch_assoc();

        if ($existing) {
            @unlink($destTest);
            @unlink($destBackup);
            write_custody_log('UPLOAD_DUPLICATE', 'REJECTED', [
                'existing_evidence_id' => $existing['id'],
                'filename' => $file['name'],
                'hash' => $hash,
                'case_id' => $caseId,
            ]);
            $message = 'Duplicate evidence rejected. The same SHA-512 hash already exists as evidence #' . $existing['id'] . '.';
            $messageType = 'warning';
        } else {
            $columns = ['filename', 'filepath', 'hash'];
            $params = [$storedName, $destTest, $hash];
            $types = 'sss';

            $optionalColumns = [
                'original_filename' => [$file['name'], 's'],
                'file_size' => [(int) $file['size'], 'i'],
                'mime_type' => [$file['type'] ?? 'application/octet-stream', 's'],
                'case_id' => [$caseId, 's'],
                'custodian' => [$custodian, 's'],
                'description' => [$description, 's'],
                'uploaded_by' => [current_user()['email'] ?? '', 's'],
            ];

            foreach ($optionalColumns as $column => $value) {
                if (table_has_column($conn, 'evidence', $column)) {
                    $columns[] = $column;
                    $params[] = $value[0];
                    $types .= $value[1];
                }
            }

            $columnSql = '`' . implode('`, `', $columns) . '`';
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $conn->prepare("INSERT INTO evidence ($columnSql) VALUES ($placeholders)");
            bind_stmt($stmt, $types, $params);
            $stmt->execute();

            $uploadedId = (string) $conn->insert_id;
            $uploadedHash = $hash;
            write_custody_log('UPLOAD_STORED', 'SUCCESS', [
                'evidence_id' => $uploadedId,
                'filename' => $storedName,
                'original_filename' => $file['name'],
                'hash' => $hash,
                'working_copy' => $destTest,
                'backup_copy' => $destBackup,
                'case_id' => $caseId,
                'custodian' => $custodian,
            ]);

            $message = 'Evidence uploaded, hashed, backed up, and logged as evidence #' . $uploadedId . '.';
            $messageType = 'success';
        }
    } catch (Throwable $error) {
        write_custody_log('UPLOAD', 'ERROR', ['message' => $error->getMessage(), 'case_id' => $caseId ?? '']);
        $message = $error->getMessage();
        $messageType = 'error';
    }
}

render_header('Upload Evidence', 'upload');
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Evidence intake</p>
        <h1>Upload evidence</h1>
        <p class="muted">Files are copied into the working vault, backed up, hashed with SHA-512, and recorded in the custody log.</p>
    </div>
    <div class="page-actions">
        <a class="button button-secondary" href="download.php">Repository</a>
        <a class="button button-secondary" href="audit.php">Custody log</a>
    </div>
</section>

<?php if ($message) { echo flash_message($messageType, $message); } ?>

<?php if ($uploadedHash) { ?>
<section class="content-card">
    <div class="content-card-body">
        <strong>Stored SHA-512</strong>
        <p class="hash"><?php echo e($uploadedHash); ?></p>
        <a class="button button-primary" href="download_handler.php?id=<?php echo e($uploadedId); ?>">Verify and download evidence #<?php echo e($uploadedId); ?></a>
    </div>
</section>
<?php } ?>

<section class="content-card">
    <div class="content-card-header">
        <h2>New evidence record</h2>
    </div>
    <div class="content-card-body">
        <form method="post" enctype="multipart/form-data" action="upload.php">
            <div class="upload-zone">
                <label for="evidence">Evidence file</label>
                <input id="evidence" type="file" name="evidence" required>
                <p class="help-text">Server-side SHA-512 is the official evidence hash. Client previews are informational only.</p>
            </div>

            <label for="case_id">Case ID</label>
            <input id="case_id" type="text" name="case_id" placeholder="CS-2026-001">

            <label for="custodian">Custodian</label>
            <input id="custodian" type="text" name="custodian" value="<?php echo e(current_user()['email'] ?? ''); ?>">

            <label for="description">Evidence notes</label>
            <textarea id="description" name="description" placeholder="Device source, seizure note, examiner remarks"></textarea>

            <div class="form-actions" style="margin-top: 18px;">
                <button class="primary" type="submit">Store evidence</button>
            </div>
        </form>
    </div>
</section>
<?php render_footer(); ?>
