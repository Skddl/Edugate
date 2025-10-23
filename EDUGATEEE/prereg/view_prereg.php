<?php
include("../db.php");

if (!isset($_GET['id'])) {
    exit('Invalid ID');
}

$id = intval($_GET['id']);
$query = "SELECT * FROM pre_registration WHERE id=$id";
$result = $conn->query($query);

if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();

    echo '<p><strong>Student Type:</strong> ' . htmlspecialchars($row['student_type']) . '</p>';
    echo '<p><strong>Full Name:</strong> ' . htmlspecialchars(trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'])) . '</p>';
    echo '<p><strong>Birthdate:</strong> ' . htmlspecialchars($row['birthdate']) . '</p>';
    echo '<p><strong>Birthplace:</strong> ' . htmlspecialchars($row['birthplace']) . '</p>';
    echo '<p><strong>Sex:</strong> ' . htmlspecialchars($row['sex']) . '</p>';
    echo '<p><strong>Age:</strong> ' . htmlspecialchars($row['age']) . '</p>';
    echo '<p><strong>Religion:</strong> ' . htmlspecialchars($row['religion']) . '</p>';
    echo '<p><strong>Nationality:</strong> ' . htmlspecialchars($row['nationality']) . '</p>';
    echo '<p><strong>Address:</strong> ' . htmlspecialchars($row['address']) . '</p>';
    echo '<p><strong>Father:</strong> ' . htmlspecialchars($row['father_name']) . ' (' . htmlspecialchars($row['father_occupation']) . ')</p>';
    echo '<p><strong>Mother:</strong> ' . htmlspecialchars($row['mother_name']) . ' (' . htmlspecialchars($row['mother_occupation']) . ')</p>';
    echo '<p><strong>Guardian:</strong> ' . htmlspecialchars($row['guardian_name']) . ' (' . htmlspecialchars($row['guardian_contact']) . ', ' . htmlspecialchars($row['guardian_email']) . ')</p>';
    echo '<p><strong>Enrolled For:</strong> ' . htmlspecialchars($row['enrolled_for']) . '</p>';
    echo '<p><strong>Grade Level:</strong> ' . htmlspecialchars($row['grade_level']) . '</p>';

    echo '<p><strong>Documents Submitted:</strong></p>';

    if (!empty($row['docs_submitted']) && !empty($row['docs_files'])) {
        $docs = explode(",", $row['docs_submitted']);
        $files = explode(",", $row['docs_files']);

        echo '<ul>';
        foreach ($docs as $index => $doc) {
            $doc = trim($doc);
            $file = isset($files[$index]) ? trim($files[$index]) : '';

            if ($doc !== '' && $file !== '') {
                $safeDoc  = htmlspecialchars($doc);
                $safeFile = urlencode($file);

                echo '<li><strong>' . $safeDoc . ':</strong> ';
                echo '<a href="/Thesisbago/EDUGATEEE/prereg/view_file.php?file=' . $safeFile . '" target="_blank">View</a> | ';
                echo '<a href="/Thesisbago/EDUGATEEE/prereg/view_file.php?file=' . $safeFile . '&download=1">Download</a></li>';
            }
        }
        echo '</ul>';
    } else {
        echo '<p class="text-muted">No documents uploaded.</p>';
    }

} else {
    echo '<p class="text-center text-danger">Pre-registration not found.</p>';
}
