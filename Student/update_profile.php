<?php
session_start();
header('Content-Type: application/json');  // ✅ tell browser this is JSON
include '../db/connection.php';


if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$user_id = intval($_SESSION['user_id']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_contact   = $_POST['guardian_contact'] ?? '';
    $new_email     = $_POST['guardian_email'] ?? '';
    $current_pass  = $_POST['current_password'] ?? '';
    $new_pass      = $_POST['new_password'] ?? '';
    $confirm_pass  = $_POST['confirm_password'] ?? '';

    // ✅ Update contact & email
    $sql_update_pre = "UPDATE pre_registration 
                       INNER JOIN users ON pre_registration.id = users.pre_reg_id
                       SET pre_registration.guardian_contact = ?, 
                           pre_registration.guardian_email = ?
                       WHERE users.id = ?";
    $stmt_update_pre = $conn->prepare($sql_update_pre);
    $stmt_update_pre->bind_param("ssi", $new_contact, $new_email, $user_id);
    $stmt_update_pre->execute();

    // ✅ Password update
    if (!empty($new_pass) || !empty($confirm_pass)) {
        if ($new_pass !== $confirm_pass) {
            echo json_encode(["status" => "error", "message" => "❌ New password and confirm password do not match."]);
            exit;
        }

        // Check current password
        $sql_check = "SELECT password FROM users WHERE id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $res = $stmt_check->get_result()->fetch_assoc();

        if (!$res || !password_verify($current_pass, $res['password'])) {
            echo json_encode(["status" => "error", "message" => "❌ Current password is incorrect."]);
            exit;
        }

        // Save new password
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $sql_update_user = "UPDATE users SET password = ? WHERE id = ?";
        $stmt_update_user = $conn->prepare($sql_update_user);
        $stmt_update_user->bind_param("si", $hashed_pass, $user_id);
        $stmt_update_user->execute();
    }

    echo json_encode(["status" => "success", "message" => "✅ Profile updated successfully!"]);
    exit;
}