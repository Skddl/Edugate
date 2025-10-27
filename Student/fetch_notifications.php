<?php
include '../db/connection.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$type = $_GET['type'] ?? ''; // 'document', 'enrollment', 'receipt'

header('Content-Type: application/json');

if ($user_id <= 0) {
    echo json_encode(['notifications' => [], 'unread_count' => 0]);
    exit;
}

if ($type === 'enrollment') {

    // enrollment + receipt together
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ?
        AND (type = 'enrollment' OR type = 'receipt')
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $user_id);

} else if ($type === 'receipt') {

    // receipt only
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND type = 'receipt'
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $user_id);

} else if ($type === 'document') {

    // documents only
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND type = 'document'
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $user_id);

} else {
    // fallback — ALL notifications
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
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

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $unread_count
]);

$stmt->close();
$conn->close();
?>