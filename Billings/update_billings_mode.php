<?php
include '../db/connection.php';
require_once __DIR__ . '/billings_function.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$mode = $_GET['mode'] ?? null;

if (!$user_id || !$mode) exit("Missing parameters.");

$enrollmentResult = $conn->query("SELECT * FROM enrollment WHERE pre_reg_id = '$user_id' LIMIT 1");
$enrollment = $enrollmentResult ? $enrollmentResult->fetch_assoc() : null;

if (!$enrollment) exit("No enrollment record found.");

// Get grade level
$grade = $enrollment['grade_level'] ?? '';

$feeResult = $conn->query("SELECT * FROM fee_structure WHERE grade_level = '$grade' AND payment_mode = '$mode' LIMIT 1");
$fee = $feeResult ? $feeResult->fetch_assoc() : null;

if (!$fee) {
  echo "<div class='alert alert-warning text-center'>No fee structure found for grade level '$grade' and payment mode '$mode'.</div>";
  exit;
}

echo "
<div class='card shadow-sm'>
  <div class='card-body'>
    <h5 class='text-primary fw-bold mb-3'>Updated Billing (Preview)</h5>
    <p><strong>Grade Level:</strong> {$grade}</p>
    <p><strong>Payment Mode:</strong> {$mode}</p>
    <p><strong>Total Amount:</strong> ₱" . number_format($fee['total_amount'], 2) . "</p>
    <p><strong>Downpayment:</strong> ₱" . number_format($fee['downpayment'], 2) . "</p>
    <p><strong>Book Fee:</strong> ₱" . number_format($fee['book_fee'], 2) . "</p>
    <p><strong>Installment:</strong> ₱" . number_format($fee['installment_amount'], 2) . " × {$fee['installment_count']} times</p>
  </div>
</div>
";
?>
