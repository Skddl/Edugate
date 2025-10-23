<?php
include '../db/connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $faculty_id = intval($_POST['faculty_id']);
    $teacher_name = $_POST['teacher_name'] ?? '';

    if (empty($teacher_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Teacher name required']);
        exit;
    }

    // Update faculty name
    $stmt = $conn->prepare("UPDATE faculty SET teacher_name=? WHERE id=?");
    $stmt->bind_param("si", $teacher_name, $faculty_id);
    $stmt->execute();
    $stmt->close();

    // Clear old assignments
    $stmt = $conn->prepare("DELETE FROM faculty_assignments WHERE faculty_id=?");
    $stmt->bind_param("i", $faculty_id);
    $stmt->execute();
    $stmt->close();

    // Insert new assignments
    if (!empty($_POST['subject'])) {
        $subjects = $_POST['subject'];
        $grades = $_POST['grade_level'];
        $sections = $_POST['section'];

        $stmt = $conn->prepare("INSERT INTO faculty_assignments (faculty_id, subject, grade_level, section) VALUES (?, ?, ?, ?)");
        for ($i = 0; $i < count($subjects); $i++) {
            $stmt->bind_param("isis", $faculty_id, $subjects[$i], $grades[$i], $sections[$i]);
            $stmt->execute();
        }
        $stmt->close();
    }

    echo json_encode(['status' => 'success', 'message' => 'Faculty updated successfully']);
}
?>
