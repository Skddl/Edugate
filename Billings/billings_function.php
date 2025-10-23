<?php
// db/billing_functions.php
include '../db/connection.php';

// ✅ Fetch student billing info
function getStudentBilling($conn, $user_id) {
    $sql = "SELECT * FROM billings WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ✅ Fetch payment schedule for a billing
function getPaymentSchedule($conn, $billing_id) {
    $sql = "SELECT * FROM payment_schedules WHERE billing_id = ? ORDER BY due_date ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $billing_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// ✅ Get total payments made
function getPayments($conn, $billing_id) {
    $sql = "SELECT * FROM payments WHERE billing_id = ? ORDER BY payment_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $billing_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// ✅ Update billing status based on payments
function updateBillingStatus($conn, $billing_id) {
    $sql = "SELECT SUM(amount) AS total_paid FROM payments WHERE billing_id = ? AND payment_status = 'Confirmed'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $billing_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $total_paid = $row['total_paid'] ?? 0;

    $sql_billing = "SELECT total_amount, discount FROM billings WHERE id = ?";
    $stmt_billing = $conn->prepare($sql_billing);
    $stmt_billing->bind_param("i", $billing_id);
    $stmt_billing->execute();
    $billing = $stmt_billing->get_result()->fetch_assoc();

    $total_due = $billing['total_amount'] - $billing['discount'];

    $new_status = ($total_paid >= $total_due) ? 'Paid' : (($total_paid > 0) ? 'Partial' : 'Pending');

    $sql_update = "UPDATE billings SET amount_paid = ?, billing_status = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("dsi", $total_paid, $new_status, $billing_id);
    $stmt_update->execute();
}
?>
