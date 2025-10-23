<?php
session_start();
include '../db/connection.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = intval($_SESSION['user_id']);

$data = json_decode(file_get_contents('php://input'), true);
$notif_id = $data['id'] ?? null;

if ($notif_id) {
    // Case-insensitive trim match
    $sql = "UPDATE notifications SET status = 'Read' WHERE id = ? AND user_id = ? AND TRIM(LOWER(status)) = 'unread'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();

    $success = $stmt->affected_rows > 0; // returns true if a row was updated
    echo json_encode(['success' => $success]);
    $stmt->close();
} else {
    echo json_encode(['error' => 'No notification id provided']);
}

$conn->close();
?>
