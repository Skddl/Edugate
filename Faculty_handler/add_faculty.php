<?php
include '../db/connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_name = $_POST['teacher_name'] ?? '';

    if (empty($teacher_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Teacher name required']);
        exit;
    }

    // Insert faculty
    $stmt = $conn->prepare("INSERT INTO faculty (teacher_name) VALUES (?)");
    $stmt->bind_param("s", $teacher_name);
    $stmt->execute();
    $faculty_id = $stmt->insert_id;
    $stmt->close();

    // Insert assignments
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

    echo json_encode(['status' => 'success', 'message' => 'Faculty added successfully']);
}
?>
