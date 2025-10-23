<?php
include '../db/connection.php';
include 'billings_function.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo "❌ Session expired. Please log in again.";
    exit;
}

$billing_id = $_POST['billing_id'] ?? null;
$schedule_id = $_POST['schedule_id'] ?? null;
$amount = $_POST['amount'] ?? 0;
$payment_method = $_POST['payment_method'] ?? '';
$reference_number = $_POST['reference_number'] ?? '';
$remarks = $_POST['remarks'] ?? '';

if (!$billing_id || !$amount || !$payment_method) {
    echo "❌ Missing required payment details.";
    exit;
}

// ✅ Handle proof of payment upload
$proof_filename = null;
if (!empty($_FILES['proof_of_payment']['name'])) {
    $upload_dir = '../uploads/payments/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    $proof_filename = time() . '_' . basename($_FILES['proof_of_payment']['name']);
    $target_path = $upload_dir . $proof_filename;

    if (!move_uploaded_file($_FILES['proof_of_payment']['tmp_name'], $target_path)) {
        echo "❌ Failed to upload proof of payment.";
        exit;
    }
}

// ✅ Generate payment code
$payment_code = 'PAY-' . strtoupper(uniqid());

// ✅ Insert into payments table
$sql = "INSERT INTO payments (billing_id, schedule_id, payment_code, amount, payment_method, reference_number, proof_of_payment, remarks, payment_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iisdssss", $billing_id, $schedule_id, $payment_code, $amount, $payment_method, $reference_number, $proof_filename, $remarks);

if ($stmt->execute()) {
    // ✅ Update schedule's amount_paid
    if ($schedule_id) {
        $sql_update = "UPDATE payment_schedules 
                       SET amount_paid = amount_paid + ?, 
                           status = CASE 
                               WHEN amount_paid + ? >= amount_due THEN 'Paid'
                               ELSE 'Partial' END 
                       WHERE id = ?";
        $stmt2 = $conn->prepare($sql_update);
        $stmt2->bind_param("ddi", $amount, $amount, $schedule_id);
        $stmt2->execute();
    }

    // ✅ Update billing status
    updateBillingStatus($conn, $billing_id);

    // ✅ Add notification for admin
    $sql_notif = "INSERT INTO notifications (user_id, message, type, status)
                  VALUES (?, 'New payment submitted. Awaiting confirmation.', 'payment', 'Unread')";
    $stmt_notif = $conn->prepare($sql_notif);
    $stmt_notif->bind_param("i", $user_id);
    $stmt_notif->execute();

    echo "✅ Payment submitted successfully! Please wait for confirmation.";
} else {
    echo "❌ Database error: " . $conn->error;
}
?>
