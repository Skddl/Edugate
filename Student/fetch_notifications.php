<?php
include '../db/connection.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$type = $_GET['type'] ?? ''; // 'document' or 'enrollment'

header('Content-Type: application/json');

if ($user_id <= 0) {
    echo json_encode(['notifications' => [], 'unread_count' => 0]);
    exit;
}

// Fetch all notifications for dropdown
if ($type) {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? AND type = ? ORDER BY created_at DESC");
    $stmt->bind_param("is", $user_id, $type);
} else {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
$unread_count = 0;

while ($row = $result->fetch_assoc()) {
    if ($row['status'] === 'Unread') $unread_count++;
    $notifications[] = $row;
}

echo json_encode(['notifications' => $notifications, 'unread_count' => $unread_count]);

$stmt->close();
$conn->close();
?>
