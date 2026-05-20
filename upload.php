<?php
require_once __DIR__ . '/config.php';

$conn = db_connection('forensics');

$maxSize = 1024 * 1024 * 1024;

if (isset($_FILES['evidence'])) {
    $file = $_FILES['evidence']['tmp_name'];
    $filename = $_FILES['evidence']['name'];
    $filesize = $_FILES['evidence']['size'];

    // Check file size before processing
    if ($filesize > $maxSize) {
        die("<h2 style='color:red;'>Upload failed: File exceeds 10 MB limit ❌</h2>");
    }

    $destTest = "C:/test/" . basename($filename);
    $destReal = "C:/real/" . basename($filename);

    // Save file in both locations
    move_uploaded_file($file, $destTest);
    copy($destTest, $destReal);

    // Compute SHA-512 hash
    $hash = hash_file("sha512", $destTest);

    // Check if hash already exists in DB
    $check = $conn->prepare("SELECT id FROM evidence WHERE hash = ?");
    $check->bind_param("s", $hash);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "<h2 style='color:red;'>File already exists ❌</h2>";
    } else {
        // Store in DB
        $stmt = $conn->prepare("INSERT INTO evidence (filename, filepath, hash) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $filename, $destTest, $hash);
        $stmt->execute();

        echo "<h2>File uploaded successfully ✅</h2>";
        echo "<p>SHA-512 Hash: $hash</p>";
    }
}
?>
