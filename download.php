<?php
require_once __DIR__ . '/config.php';

$conn = db_connection('forensics');
$result = $conn->query("SELECT * FROM evidence");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Download Evidence</title>
</head>
<body>
<h1>Available Evidence</h1>
<table border="1" cellpadding="10">
    <tr>
        <th>Filename</th>
        <th>Uploaded At</th>
        <th>Action</th>
    </tr>
    <?php while($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><?php echo $row['filename']; ?></td>
            <td><?php echo $row['uploaded_at']; ?></td>
            <td>
                <a href="download_handler.php?id=<?php echo $row['id']; ?>">Download</a>
            </td>
        </tr>
    <?php } ?>
</table>
</body>
</html>
