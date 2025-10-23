<?php
include '../db/connection.php';
header('Content-Type: application/json');
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $enrollment_id = intval($_POST['enrollment_id']);
    $status = trim($_POST['status']);
    $allowed_status = ['For Assessment', 'Assessed', 'Paid', 'Enrolled'];

    if ($enrollment_id > 0 && in_array($status, $allowed_status)) {

        // Update enrollment status
        $updateStmt = $conn->prepare("UPDATE enrollment SET status = ? WHERE id = ?");
        $updateStmt->bind_param("si", $status, $enrollment_id);

        if ($updateStmt->execute()) {

    // ✅ Get pre_reg_id from enrollment
    $userStmt = $conn->prepare("SELECT pre_reg_id FROM enrollment WHERE id = ?");
    $userStmt->bind_param("i", $enrollment_id);
    $userStmt->execute();
    $userResult = $userStmt->get_result();

    if ($userResult && $userRow = $userResult->fetch_assoc()) {

        // ✅ Get actual user_id from users table using pre_reg_id
        $pre_reg_id = $userRow['pre_reg_id'];
        $userStmt2 = $conn->prepare("SELECT id FROM users WHERE pre_reg_id = ?");
        $userStmt2->bind_param("i", $pre_reg_id);
        $userStmt2->execute();
        $userResult2 = $userStmt2->get_result();

        if ($userResult2 && $row2 = $userResult2->fetch_assoc()) {
            $user_id = $row2['id']; // Correct user_id for notifications

            // ✅ Notification message per status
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

            // ✅ Insert enrollment notification
            $notifStmt = $conn->prepare("
                INSERT INTO notifications (user_id, message, status, type, created_at)
                VALUES (?, ?, 'Unread', 'enrollment', NOW())
            ");
            $notifStmt->bind_param("is", $user_id, $notif_msg);

            if (!$notifStmt->execute()) {
                error_log("Failed to insert enrollment notification: " . $notifStmt->error);
            }

            $notifStmt->close();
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
