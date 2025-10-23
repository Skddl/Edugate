<?php
session_start();
include("db.php");

$basePath = "/Thesisbago"; // Adjust if needed

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? 'student';

    // Admin hardcoded login
    if ($input === "admin" && $password === "admin123") {
        $_SESSION['user_id'] = 0;
        $_SESSION['username'] = "admin";
        $_SESSION['role'] = "admin";
        header("Location: {$basePath}/admin/admin_dashboard.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE (username=? OR email=?) AND role=? LIMIT 1");
    $stmt->bind_param("sss", $input, $input, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            switch ($row['role']) {
                case 'admin':
                    header("Location: {$basePath}/admin/admin_dashboard.php");
                    break;
                case 'student':
                    header("Location: {$basePath}/student/student_dashboard.php");
                    break;
                case 'cashier':
                    header("Location: {$basePath}/cashier/cashier_dashboard.php");
                    break;
                case 'registrar':
                    header("Location: {$basePath}/registrar/registrar_dashboard.php");
                    break;
                default:
                    header("Location: ../index.php?error=unknownrole&modal={$role}");
            }
            exit();
        } else {
            // Invalid password
            header("Location: ../index.php?error=Invalid%20password&modal={$role}");
            exit();
        }
    } else {
        // User not found
        header("Location: ../index.php?error=User%20not%20found&modal={$role}");
        exit();
    }
}
