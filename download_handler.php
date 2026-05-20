<?php
require_once __DIR__ . '/config.php';

$conn = db_connection('forensics');

$id = (int) $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM evidence WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    http_response_code(404);
    die('Evidence not found');
}

$fileTest = $row['filepath'];
$fileReal = "C:/real/" . basename($row['filename']);
$storedHash = $row['hash'];

// First hash check
$currentHash = hash_file("sha512", $fileTest);

if($storedHash === $currentHash) {
    // Serve file for download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.basename($fileTest).'"');
    header('Content-Length: ' . filesize($fileTest));
    readfile($fileTest);
    exit;
} else {
    // Replace test file with real copy
    copy($fileReal, $fileTest);

    // Recheck hash
    $recheckHash = hash_file("sha512", $fileTest);

    if($storedHash === $recheckHash) {
        // Serve restored file
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($fileTest).'"');
        header('Content-Length: ' . filesize($fileTest));
        readfile($fileTest);
        exit;
    } else {
        echo "<h2 style='color:red;'>Data Compromised ❌</h2>";
    }
}
?>
