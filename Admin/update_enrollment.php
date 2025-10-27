<?php
include '../db/connection.php';
header('Content-Type: application/json');
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $enrollment_id = intval($_POST['enrollment_id']);
    $status = trim($_POST['status']);
    $allowed_status = ['For Assessment', 'Assessed', 'Paid', 'Enrolled'];

    if ($enrollment_id > 0 && in_array($status, $allowed_status)) {

        // ✅ Update enrollment status
        $updateStmt = $conn->prepare("UPDATE enrollment SET status = ? WHERE id = ?");
        $updateStmt->bind_param("si", $status, $enrollment_id);

        if ($updateStmt->execute()) {

            // ✅ Get pre_reg_id
            $userStmt = $conn->prepare("SELECT pre_reg_id, grade_level FROM enrollment WHERE id = ?");
            $userStmt->bind_param("i", $enrollment_id);
            $userStmt->execute();
            $userResult = $userStmt->get_result();

            if ($userResult && $userRow = $userResult->fetch_assoc()) {
                $pre_reg_id = $userRow['pre_reg_id'];
                $grade_level = $userRow['grade_level'];

                // ✅ Get user_id from users
                $userStmt2 = $conn->prepare("SELECT id FROM users WHERE pre_reg_id = ?");
                $userStmt2->bind_param("i", $pre_reg_id);
                $userStmt2->execute();
                $userResult2 = $userStmt2->get_result();

                if ($userResult2 && $row2 = $userResult2->fetch_assoc()) {
                    $user_id = $row2['id'];

                    // ✅ Send notification
                    switch ($status) {
                        case 'For Assessment':
                            $notif_msg = "Your pre-registration has been received. Please wait for assessment.";
                            break;
                        case 'Assessed':
                            $notif_msg = "Your enrollment has been assessed. Please proceed with the payment.";
                            break;
                        case 'Paid':
                            $notif_msg = "Payment received. Please wait while we confirm your enrollment.";
                            break;
                        case 'Enrolled':
                            $notif_msg = "🎉 Congratulations! You are now officially enrolled.";
                            break;
                        default:
                            $notif_msg = "Your enrollment status has been updated to '$status'.";
                    }

                    $notifStmt = $conn->prepare("
                        INSERT INTO notifications (user_id, message, status, type, created_at)
                        VALUES (?, ?, 'Unread', 'enrollment', NOW())
                    ");
                    $notifStmt->bind_param("is", $user_id, $notif_msg);
                    $notifStmt->execute();
                    $notifStmt->close();

                    // ✅ If status is "Assessed", generate billing record
                    if ($status === 'Assessed') {

                      // Check if billing already exists for this enrollment
$checkBilling = $conn->prepare("SELECT id FROM billings WHERE enrollment_id = ?");
$checkBilling->bind_param("i", $enrollment_id);
$checkBilling->execute();
$checkBilling->store_result();

if ($checkBilling->num_rows === 0) {
    $checkBilling->close();

    // Generate a unique billing code (e.g., BILL-2025-XXXX)
    $billing_code = 'BILL-' . date('Y') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));

    // ✅ Default to 'Cash' payment mode
    $payment_mode = 'Cash';
    $school_year = '2025-2026';

    // ✅ Fetch dynamic fee structure based on grade level and payment mode
    $feeQuery = $conn->prepare("
        SELECT total_amount, downpayment, book_fee
        FROM fee_structure
        WHERE grade_level = ? AND payment_mode = ? AND school_year = ?
        LIMIT 1
    ");
    $feeQuery->bind_param("sss", $grade_level, $payment_mode, $school_year);
    $feeQuery->execute();
    $feeResult = $feeQuery->get_result();

    if ($feeResult && $feeData = $feeResult->fetch_assoc()) {
        $total_amount = $feeData['total_amount'];
        $downpayment  = $feeData['downpayment'];
        $book_fee     = $feeData['book_fee'];
    } else {
        // Default fallback (in case fee_structure data is missing)
        $total_amount = 0.00;
        $downpayment  = 0.00;
        $book_fee     = 0.00;
    }

    $feeQuery->close();

    // Other default billing values
    $discount = 0.00;
    $discount_reason = NULL;
    $amount_paid = 0.00;
    $billing_status = 'Pending';

    // ✅ Insert billing record using fetched fee structure
    $billingStmt = $conn->prepare("
        INSERT INTO billings (
            enrollment_id, user_id, billing_code, grade_level, payment_mode,
            total_amount, downpayment, book_fee, discount, discount_reason,
            amount_paid, billing_status, school_year, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $billingStmt->bind_param(
        "iisssddddsdss",
        $enrollment_id,
        $user_id,
        $billing_code,
        $grade_level,
        $payment_mode,
        $total_amount,
        $downpayment,
        $book_fee,
        $discount,
        $discount_reason,
        $amount_paid,
        $billing_status,
        $school_year
    );

    $billingStmt->execute();
    $billingStmt->close();
} else {
    $checkBilling->close();
}

                    }
                }
                $userStmt2->close();
            }
            $userStmt->close();

            echo json_encode([
                "success" => true,
                "message" => "Enrollment updated to $status and notification sent."
            ]);

        } else {
            echo json_encode(["success" => false, "message" => "Database error while updating enrollment."]);
        }

        $updateStmt->close();
    } else {
        echo json_encode(["success" => false, "message" => "Invalid input."]);
    }
}

$conn->close();
?>
