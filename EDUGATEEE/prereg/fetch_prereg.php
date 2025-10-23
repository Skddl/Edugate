<?php
include("../db.php");

$status = isset($_GET['status']) ? $_GET['status'] : 'pending';

// validate allowed values
$allowed = ['pending','approved','denied'];
if (!in_array($status, $allowed)) {
  $status = 'pending';
}

$query = "SELECT * FROM pre_registration WHERE status = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $status);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    echo '<div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="table-primary">
                <tr>
                  <th>ID</th>
                  <th>Full Name</th>
                  <th>Email</th>
                  <th>Grade Level</th>
                  <th>Date Submitted</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>';
    while($row = $result->fetch_assoc()){
        echo '<tr>
                <td>'.htmlspecialchars($row['id']).'</td>
                <td>'.htmlspecialchars($row['first_name']." ".$row['last_name']).'</td>
                <td>'.htmlspecialchars($row['guardian_email']).'</td>
                <td>'.htmlspecialchars($row['grade_level']).'</td>
                <td>'.date("F j, Y", strtotime($row['created_at'])).'</td>
                <td>';

        // Action buttons only if pending
        if ($status === "pending") {
            echo '<button class="btn btn-info btn-sm view-btn" data-id="'.$row['id'].'">View</button>
                  <button class="btn btn-success btn-sm approve-btn" data-id="'.$row['id'].'">Approve</button>
                  <button class="btn btn-danger btn-sm deny-btn" data-id="'.$row['id'].'">Deny</button>';
        } else {
            echo '<button class="btn btn-info btn-sm view-btn" data-id="'.$row['id'].'">View</button>';
        }

        echo '  <button class="btn btn-sm btn-outline-danger delete-btn" data-id="'.$row['id'].'">
                    <i class="bi bi-trash"></i> Delete
                </button>
              </td>
            </tr>';
    }
    echo '</tbody></table></div>';
} else {
    echo '<p class="text-center text-muted">No pre-registrations found.</p>';
}
?>
