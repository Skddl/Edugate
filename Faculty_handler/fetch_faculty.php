<?php
include '../db/connection.php';
header('Content-Type: application/json');

$sql = "SELECT f.id, f.teacher_name, fa.subject, fa.grade_level, fa.section 
        FROM faculty f
        LEFT JOIN faculty_assignments fa ON f.id = fa.faculty_id
        ORDER BY f.id DESC";
$result = $conn->query($sql);

$faculty = [];
while ($row = $result->fetch_assoc()) {
    $fid = $row['id'];
    if (!isset($faculty[$fid])) {
        $faculty[$fid] = [
            'id' => $fid,
            'teacher_name' => $row['teacher_name'],
            'assignments' => []
        ];
    }
    if ($row['subject']) {
        $faculty[$fid]['assignments'][] = [
            'subject' => $row['subject'],
            'grade_level' => $row['grade_level'],
            'section' => $row['section']
        ];
    }
}

echo json_encode(array_values($faculty));
?>
