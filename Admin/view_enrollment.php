<?php
include("../db/connection.php");

if (!isset($_GET['id'])) {
    exit('<p class="text-center text-danger">Invalid ID</p>');
}

$id = intval($_GET['id']);

// Fetch the enrollment record
$query = "SELECT * FROM enrollment WHERE id=$id";
$result = $conn->query($query);

if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();

    echo '<p><strong>Student Type:</strong> ' . htmlspecialchars($row['student_type']) . '</p>';
    echo '<p><strong>Full Name:</strong> ' . htmlspecialchars(trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'])) . '</p>';
    echo '<p><strong>Birthdate:</strong> ' . htmlspecialchars($row['birthdate']) . '</p>';
    echo '<p><strong>Address:</strong> ' . htmlspecialchars($row['address']) . '</p>';
    echo '<p><strong>Guardian:</strong> ' . htmlspecialchars($row['guardian_name']) . ' (' . htmlspecialchars($row['guardian_contact']) . ')</p>';
    echo '<p><strong>Enrolled For:</strong> ' . htmlspecialchars($row['grade_level']) . '</p>';

    echo '<p><strong>Documents Submitted:</strong></p>';

    // ✅ Ensure correct mapping between docs_submitted and docs_files
    if (!empty($row['docs_submitted']) && !empty($row['docs_files'])) {
        $docs = array_map('trim', explode(",", $row['docs_submitted']));
        $files = array_map('trim', explode(",", $row['docs_files']));

        echo '<ul class="list-group">';
        foreach ($docs as $index => $doc) {
            $safeDoc = htmlspecialchars($doc);
            $file = isset($files[$index]) ? trim($files[$index]) : '';

            echo '<li class="list-group-item d-flex justify-content-between align-items-center">';
            echo '<span><strong>' . $safeDoc . '</strong></span>';

            if (!empty($file)) {
                // ✅ Build correct URL
                $urlFile = urlencode($file);
                $viewUrl = "/Thesisbago/admin/view_file_enrollment.php?file={$urlFile}";
                $downloadUrl = "/Thesisbago/admin/view_file_enrollment.php?file={$urlFile}&download=1";

                echo '<span>';
                echo '<a href="' . htmlspecialchars($viewUrl) . '" target="_blank" class="btn btn-sm btn-outline-primary me-1">';
                echo '<i class="bi bi-eye"></i> View</a>';
                echo '<a href="' . htmlspecialchars($downloadUrl) . '" class="btn btn-sm btn-outline-success">';
                echo '<i class="bi bi-download"></i> Download</a>';
                echo '</span>';
            } else {
                echo '<span class="text-muted">No file uploaded</span>';
            }

            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="text-muted">No documents uploaded.</p>';
    }

} else {
    echo '<p class="text-center text-danger">Enrollment record not found.</p>';
}
?>
