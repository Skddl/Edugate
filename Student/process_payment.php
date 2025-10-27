<?php
session_start();
include '../db/connection.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $billing_id = intval($_POST['billing_id']);
    $amount = floatval($_POST['amount']);
    $payment_method = $_POST['payment_method'] ?? '';
    $reference_number = $_POST['reference_number'] ?? null;
    $remarks = $_POST['remarks'] ?? null;
    $payment_status = 'Pending'; // cashier must verify first
    $processed_by = $_SESSION['user_id'] ?? null;
    $proof_of_payment = null;

    // === 🧾 1️⃣ Fetch billing payment mode ===
    $modeResult = $conn->prepare("SELECT payment_mode FROM billings WHERE id = ?");
    $modeResult->bind_param("i", $billing_id);
    $modeResult->execute();
    $modeData = $modeResult->get_result()->fetch_assoc();
    $billingMode = $modeData['payment_mode'] ?? 'Cash';
    $modeResult->close();

    // === 📎 2️⃣ Handle proof upload ===
    if (!empty($_FILES['proof_of_payment']['name'])) {
        $uploadDir = '../uploads/proof/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileName = time() . '_' . basename($_FILES['proof_of_payment']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['proof_of_payment']['tmp_name'], $targetFile)) {
            $proof_of_payment = $fileName;
        }
    }

    // === 💳 3️⃣ Generate unique payment code ===
    $payment_code = 'PAY-' . strtoupper(substr(uniqid('', true), -8));

    // === 💾 4️⃣ Insert pending payment record ===
    $stmt = $conn->prepare("
        INSERT INTO payments 
            (billing_id, payment_code, amount, payment_mode, reference_number, proof_of_payment, remarks, payment_status, processed_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "isdsssssi",
        $billing_id,
        $payment_code,
        $amount,
        $billingMode,   // ✅ Auto-copy from billings table
        $reference_number,
        $proof_of_payment,
        $remarks,
        $payment_status,
        $processed_by
    );

    if (!$stmt->execute()) {
        echo json_encode(["success" => false, "message" => "❌ Failed to record payment."]);
        exit;
    }
    $stmt->close();

    // === 🕓 5️⃣ Do not update billing yet (await cashier verification) ===
    // No automatic amount_paid/balance update here — that’s done later when verified.

    // === ✅ 6️⃣ Response (use SweetAlert or Bootstrap alert in JS) ===
    echo json_encode([
        "success" => true,
        "message" => "💾 Payment submitted successfully! Awaiting verification.",
        "payment_code" => $payment_code
    ]);
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid request."]);
?>
