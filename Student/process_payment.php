<?php
session_start();
include '../db/connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $billing_id = intval($_POST['billing_id']);
    $amount = floatval($_POST['amount']);
    $payment_method = $_POST['payment_method'] ?? '';
    $reference_number = $_POST['reference_number'] ?? null;
    $remarks = $_POST['remarks'] ?? null;
    $payment_status = 'Pending';
    $processed_by = $_SESSION['user_id'] ?? null;
    $proof_of_payment = null;

    // === 1️⃣ Handle proof upload ===
    if (!empty($_FILES['proof_of_payment']['name'])) {
        $uploadDir = '../uploads/payments/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = time() . '_' . basename($_FILES['proof_of_payment']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['proof_of_payment']['tmp_name'], $targetFile)) {
            $proof_of_payment = $fileName;
        }
    }

    // === 2️⃣ Generate unique payment code ===
    $payment_code = 'PAY-' . strtoupper(substr(uniqid('', true), -8));

    // === 3️⃣ Insert payment record ===
    $stmt = $conn->prepare("INSERT INTO payments 
        (billing_id, payment_code, amount, payment_method, reference_number, proof_of_payment, remarks, payment_status, processed_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "isdsssssi",
        $billing_id,
        $payment_code,
        $amount,
        $payment_method,
        $reference_number,
        $proof_of_payment,
        $remarks,
        $payment_status,
        $processed_by
    );
    if (!$stmt->execute()) {
        echo json_encode(["success" => false, "error" => "Failed to save payment."]);
        exit;
    }
    $payment_id = $stmt->insert_id;
    $stmt->close();

    // === 4️⃣ Distribute payment among unpaid schedules ===
    $remaining = $amount;

    $schedStmt = $conn->prepare("
        SELECT id, amount_due, amount_paid 
        FROM payment_schedule 
        WHERE billing_id = ? AND status != 'Paid' 
        ORDER BY due_date ASC
    ");
    $schedStmt->bind_param("i", $billing_id);
    $schedStmt->execute();
    $schedules = $schedStmt->get_result();

    while ($sched = $schedules->fetch_assoc()) {
        if ($remaining <= 0) break;

        $sched_id = $sched['id'];
        $due = floatval($sched['amount_due']);
        $paid = floatval($sched['amount_paid']);
        $balance = $due - $paid;

        $apply = min($remaining, $balance);
        $remaining -= $apply;
        $new_paid = $paid + $apply;
        $new_status = ($new_paid >= $due) ? 'Paid' : 'Partial';

        // Update schedule
        $updateSched = $conn->prepare("
            UPDATE payment_schedule 
            SET amount_paid = ?, status = ? 
            WHERE id = ?
        ");
        $updateSched->bind_param("dsi", $new_paid, $new_status, $sched_id);
        $updateSched->execute();
        $updateSched->close();

        // link payment to first affected schedule
        if (!isset($linked)) {
            $conn->query("UPDATE payments SET schedule_id = $sched_id WHERE id = $payment_id");
            $linked = true;
        }
    }
    $schedStmt->close();

    // === 5️⃣ Recalculate totals for the billing record ===
    $updateBilling = $conn->prepare("
        UPDATE billings 
        SET 
            amount_paid = (
                SELECT IFNULL(SUM(amount_paid), 0) 
                FROM payment_schedule 
                WHERE billing_id = ?
            ),
            billing_status = CASE
                WHEN (
                    SELECT COUNT(*) 
                    FROM payment_schedule 
                    WHERE billing_id = ? AND status = 'Paid'
                ) = (
                    SELECT COUNT(*) 
                    FROM payment_schedule 
                    WHERE billing_id = ?
                ) THEN 'Paid'
                WHEN (
                    SELECT COUNT(*) 
                    FROM payment_schedule 
                    WHERE billing_id = ? AND status != 'Unpaid'
                ) > 0 THEN 'Partial'
                ELSE 'Pending'
            END
        WHERE id = ?
    ");
    $updateBilling->bind_param("iiiii", $billing_id, $billing_id, $billing_id, $billing_id, $billing_id);
    $updateBilling->execute();
    $updateBilling->close();

    // === 6️⃣ Sync balance field in billings table ===
    $conn->query("
        UPDATE billings 
        SET balance = total_amount - amount_paid
        WHERE id = $billing_id
    ");

    // === 7️⃣ Return success for AJAX ===
    echo json_encode([
        "success" => true,
        "message" => "Payment successfully recorded and billing updated.",
        "payment_code" => $payment_code,
        "remaining_unapplied" => $remaining
    ]);
    exit;
}

echo json_encode(["success" => false, "error" => "Invalid request."]);
