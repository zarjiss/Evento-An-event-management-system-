<?php
require_once 'config/helpers.php';
header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit();
}

$stmt = mysqli_prepare($conn, "INSERT IGNORE INTO newsletter_subscriber (email) VALUES (?)");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
if (mysqli_stmt_affected_rows($stmt) > 0) {
    echo json_encode(['ok' => true, 'message' => 'Subscribed! You will receive UIU event alerts.']);
} else {
    echo json_encode(['ok' => true, 'message' => 'You are already subscribed to Evento updates!']);
}
