<?php
require_once __DIR__ . '/config.php';

$conn = db_connection('evicrypt');

$email = $_POST['email'];
$department = $_POST['department'];
$id_proof = $_POST['id_proof'];
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users (email, department, id_proof, password_hash) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $email, $department, $id_proof, $password);

if ($stmt->execute()) {
    echo "Signup successful";
} else {
    echo "Error: " . $stmt->error;
}
?>
