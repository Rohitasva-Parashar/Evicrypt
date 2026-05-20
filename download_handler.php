<?php
require_once __DIR__ . '/app.php';
require_login();

function download_error_page($message)
{
    render_header('Download Error', 'repository');
    echo '<section class="page-header"><div><p class="eyebrow">Download blocked</p><h1>Evidence unavailable</h1><p class="muted">' . e($message) . '</p></div></section>';
    echo '<a class="button button-secondary" href="download.php">Back to repository</a>';
    render_footer();
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    write_custody_log('DOWNLOAD', 'FAILED', ['reason' => 'invalid_id']);
    download_error_page('Invalid evidence ID.');
}

try {
    $conn = evidence_db_connection();
    $stmt = $conn->prepare('SELECT * FROM evidence WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        write_custody_log('DOWNLOAD', 'FAILED', ['evidence_id' => $id, 'reason' => 'not_found']);
        download_error_page('Evidence record not found.');
    }

    $filePath = (string) ($row['filepath'] ?? '');
    $filename = (string) ($row['filename'] ?? basename($filePath));
    $downloadName = (string) ($row['original_filename'] ?? $filename);
    $storedHash = (string) ($row['hash'] ?? $row['sha512_hash'] ?? '');
    $backupFile = evidence_backup_dir() . DIRECTORY_SEPARATOR . basename($filePath ?: $filename);

    if ($filePath === '' || $storedHash === '') {
        write_custody_log('DOWNLOAD', 'FAILED', ['evidence_id' => $id, 'reason' => 'incomplete_record']);
        download_error_page('Evidence record is missing path or hash data.');
    }

    if (!is_file($filePath) && is_file($backupFile)) {
        if (!is_dir(dirname($filePath))) {
            mkdir(dirname($filePath), 0775, true);
        }
        copy($backupFile, $filePath);
        write_custody_log('RESTORE_WORKING_COPY', 'SUCCESS', ['evidence_id' => $id, 'source' => $backupFile, 'target' => $filePath]);
    }

    if (!is_file($filePath)) {
        write_custody_log('DOWNLOAD', 'FAILED', ['evidence_id' => $id, 'reason' => 'working_copy_missing']);
        download_error_page('Working copy is missing and backup restoration is unavailable.');
    }

    $currentHash = hash_file('sha512', $filePath);
    if (!hash_equals($storedHash, $currentHash)) {
        write_custody_log('TAMPER_DETECTED', 'ALERT', [
            'evidence_id' => $id,
            'filename' => $filename,
            'stored_hash' => $storedHash,
            'current_hash' => $currentHash,
        ]);

        if (is_file($backupFile)) {
            if (!is_dir(dirname($filePath))) {
                mkdir(dirname($filePath), 0775, true);
            }
            copy($backupFile, $filePath);
            $restoredHash = hash_file('sha512', $filePath);

            if (hash_equals($storedHash, $restoredHash)) {
                write_custody_log('RESTORE_FROM_BACKUP', 'SUCCESS', [
                    'evidence_id' => $id,
                    'filename' => $filename,
                    'restored_hash' => $restoredHash,
                ]);
            } else {
                write_custody_log('RESTORE_FROM_BACKUP', 'FAILED', [
                    'evidence_id' => $id,
                    'filename' => $filename,
                    'restored_hash' => $restoredHash,
                ]);
                download_error_page('Tamper detected. Backup restoration failed integrity verification.');
            }
        } else {
            write_custody_log('RESTORE_FROM_BACKUP', 'FAILED', ['evidence_id' => $id, 'reason' => 'backup_missing']);
            download_error_page('Tamper detected and backup copy is missing.');
        }
    }

    write_custody_log('DOWNLOAD', 'VERIFIED', [
        'evidence_id' => $id,
        'filename' => $downloadName,
        'hash' => $storedHash,
    ]);

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
    header('Content-Length: ' . filesize($filePath));
    header('X-Content-Type-Options: nosniff');
    readfile($filePath);
    exit;
} catch (Throwable $error) {
    write_custody_log('DOWNLOAD', 'ERROR', ['evidence_id' => $id, 'message' => $error->getMessage()]);
    download_error_page($error->getMessage());
}
