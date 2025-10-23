<?php
session_start();
include '../db/connection.php';
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

//
// ---------------- NEW DOCUMENT REQUEST (Student submits) ----------------
//
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === "submit_request") {

    if (!isset($_SESSION['user_id'])) {
        echo "❌ Unauthorized request.";
        exit;
    }

    $user_id = intval($_SESSION['user_id']);
    $document_type = trim($_POST['document_type'] ?? "");
    $grade_level   = trim($_POST['grade_level'] ?? "");
    $student_reason = isset($_POST['remarks']) && trim($_POST['remarks']) !== "" 
                        ? trim($_POST['remarks']) 
                        : null;

    $code = "REQ-" . date("Y") . "-" . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    $status = "Pending";

    $sql = "INSERT INTO document_requests 
            (user_id, document_type, grade_level, student_reason, status, request_code, date_requested) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssss", $user_id, $document_type, $grade_level, $student_reason, $status, $code);

    if ($stmt->execute()) {
        echo "✅ Document request submitted successfully! Tracking ID: $code";
    } else {
        echo "❌ Error submitting request. " . $conn->error;
    }
    exit;
}

//
// ---------------- UPDATE STATUS (Admin updates) ----------------
//
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $request_id = intval($_POST['request_id']);
    $new_status = trim($_POST['new_status']);
    $admin_remarks = isset($_POST['remarks']) && trim($_POST['remarks']) !== "" 
                        ? trim($_POST['remarks']) 
                        : null;

    $sql_info = "SELECT user_id, request_code FROM document_requests WHERE id = ?";
    $stmt_info = $conn->prepare($sql_info);
    $stmt_info->bind_param("i", $request_id);
    $stmt_info->execute();
    $result_info = $stmt_info->get_result();
    $request = $result_info->fetch_assoc();

    if ($request) {
        $user_id = $request['user_id'];
        $request_code = $request['request_code'];

        if ($admin_remarks !== null) {
            $sql = "UPDATE document_requests SET status = ?, admin_remarks = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $new_status, $admin_remarks, $request_id);
        } else {
            $sql = "UPDATE document_requests SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $new_status, $request_id);
        }

        if ($stmt->execute()) {
            $message = "Your document request #$request_code is now '$new_status'.";
            if ($admin_remarks !== null) {
                $message .= " Remarks: $admin_remarks";
            }

            $sql_notif = "INSERT INTO notifications (user_id, message) VALUES (?, ?)";
            $stmt_notif = $conn->prepare($sql_notif);
            $stmt_notif->bind_param("is", $user_id, $message);
            $stmt_notif->execute();

            echo "✅ Status updated successfully!";
            exit;
        } else {
            echo "❌ Failed to update request.";
            exit;
        }
    } else {
        echo "❌ Request not found.";
        exit;
    }
}
?>