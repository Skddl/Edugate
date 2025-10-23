<?php
include '../db/connection.php';

$enrollment_id = $_POST['enrollment_id'] ?? null;
$payment_mode = $_POST['payment_mode'] ?? null;

if (!$enrollment_id || !$payment_mode) {
  echo json_encode(["success" => false, "message" => "Missing parameters."]);
  exit;
}

// Fetch grade level
$stmt = $conn->prepare("SELECT grade_level FROM enrollment WHERE id = ?");
$stmt->bind_param("i", $enrollment_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$grade = $row ? $row['grade_level'] : '';
$stmt->close();

if (!$grade) {
  echo json_encode(["success" => false, "message" => "No grade level found for this enrollment."]);
  exit;
}

$stmt = $conn->prepare("SELECT * FROM fee_structure WHERE grade_level = ? AND payment_mode = ?");
$stmt->bind_param("ss", $grade, $payment_mode);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($data) {
  echo json_encode([
    "success" => true,
    "preview" => "
      <div class='card shadow-sm'>
        <div class='card-body'>
          <h5 class='fw-bold text-primary'>Preview Billing</h5>
          <p><strong>Grade Level:</strong> $grade</p>
          <p><strong>Payment Mode:</strong> $payment_mode</p>
          <p><strong>Total Amount:</strong> ₱" . number_format($data['total_amount'],2) . "</p>
          <p><strong>Downpayment:</strong> ₱" . number_format($data['downpayment'],2) . "</p>
          <p><strong>Book Fee:</strong> ₱" . number_format($data['book_fee'],2) . "</p>
          <button class='btn btn-success w-100 mt-3' id='confirmBillingBtn' data-mode='$payment_mode' data-enroll='$enrollment_id'>
            <i class='bi bi-check2-circle me-2'></i>Confirm and Generate Billing
          </button>
        </div>
      </div>
    "
  ]);
} else {
  echo json_encode(["success" => false, "message" => "No fee structure found for grade level '$grade' and payment mode '$payment_mode'."]);
}
?>
