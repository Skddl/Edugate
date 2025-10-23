<?php
include("../db.php");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

header('Content-Type: application/json');

if(!isset($_POST['action'], $_POST['id'])){
    echo json_encode(['status'=>0,'message'=>'Invalid request']); 
    exit;
}

$action = $_POST['action'];
$id = intval($_POST['id']);

if($action == 'approve'){
    // 1. Get pre_reg record first
    $stmt = $conn->prepare("SELECT guardian_email FROM pre_registration WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $preRes = $stmt->get_result();

    if($preRes && $preRes->num_rows === 1){
        $preRow = $preRes->fetch_assoc();
        $email = $preRow['guardian_email'];

       // Update status
        $stmtUpdate = $conn->prepare("UPDATE pre_registration SET status = 'approved' WHERE id = ?");
        $stmtUpdate->bind_param("i", $id);
        $stmtUpdate->execute();
        $stmtUpdate->close();

        // 2. Now find the user tied to this email
        $stmt2 = $conn->prepare("SELECT username, password, email, name FROM users WHERE email = ?");
        $stmt2->bind_param("s", $email);
        $stmt2->execute();
        $userRes = $stmt2->get_result();

        if($userRes && $userRes->num_rows === 1){
            $row = $userRes->fetch_assoc();
            $username = $row['username'];
            $password = $row['password']; // ⚠️ if hashed, consider sending a temp password
            $name = $row['name'];
            $email = $row['email'];

            // 3. Send Email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'adrian.jhelooo@gmail.com';
                $mail->Password = 'ehko brhw zqjx fvjt'; // Gmail App Password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('adrian.jhelooo@gmail.com', 'School Admin');
                $mail->addAddress($email, $name);

                $mail->isHTML(true);
                $mail->Subject = 'EduGate Registration Approved';
                $mail->Body = "
                    <h3>Hello $name,</h3>
                    <p>Your pre-registration has been <b>approved</b>!</p>
                    <p><b>Login Details:</b></p>
                    <p>Username: <b>$username</b></p>
                    <p>Password: <b>12345</b></p>
                    <br>
                    <p>Please change your password after first login.</p>
                    <p>- EduGate Team</p>
                ";

                if($mail->send()){
                    echo json_encode(["status" => "success", "message" => "Email sent and pre-registration approved."]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Email not sent."]);
                }

            } catch (Exception $e) {
                echo json_encode(["status" => "error", "message" => "Mailer Error: {$mail->ErrorInfo}"]);
            }

        } else {
            echo json_encode(["status" => "error", "message" => "User not found for this pre-registration"]);
        }
        $stmt2->close();

    } else {
        echo json_encode(["status" => "error", "message" => "Pre-registration not found"]);
    }
    $stmt->close();
}

elseif($action == 'deny'){
    // Get guardian email and construct student name from columns that exist
    $stmt = $conn->prepare("
        SELECT guardian_email,
               CONCAT_WS(' ', first_name, middle_name, last_name) AS student_name,
               docs_files
        FROM pre_registration
        WHERE id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $preRes = $stmt->get_result();

    if($preRes && $preRes->num_rows === 1){
        $preRow = $preRes->fetch_assoc();
        $email = $preRow['guardian_email'];
        $studentName = trim($preRow['student_name'] ?: 'Student');
        $docsFilesJson = $preRow['docs_files'] ?? null;

        // Update status
        $stmtUpdate = $conn->prepare("UPDATE pre_registration SET status = 'denied' WHERE id = ?");
        $stmtUpdate->bind_param("i", $id);
        $stmtUpdate->execute();
        $stmtUpdate->close();

        // Send denial email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'adrian.jhelooo@gmail.com';
            $mail->Password = 'ehko brhw zqjx fvjt'; // app password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('adrian.jhelooo@gmail.com', 'School Admin');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'EduGate Pre-Registration Denied';
            $mail->Body = "
                <h3>Dear Parent/Guardian,</h3>
                <p>We regret to inform you that the pre-registration for <b>{$studentName}</b> has been <span style='color:red;'>denied</span>.</p>
                <p>If you believe this was a mistake, please contact the school administration.</p>
                <br>
                <p>- EduGate Team</p>
            ";
            $mail->AltBody = "Dear Parent/Guardian,\nWe regret to inform you that the pre-registration for {$studentName} has been denied.\nIf you believe this was a mistake, please contact the school administration.\n- EduGate Team";

            $mail->send();
            echo json_encode(['status' => 1, 'message' => 'Pre-registration denied and email sent.']);

        } catch (Exception $e) {
            echo json_encode(['status' => 0, 'message' => 'Denied but email failed: ' . $mail->ErrorInfo]);
        }

    } else {
        echo json_encode(['status' => 0, 'message' => 'Pre-registration not found']);
    }
    $stmt->close();
}

elseif ($action == "delete") {
    header('Content-Type: application/json; charset=utf-8');

    if (empty($id)) {
        echo json_encode(['status' => 0, 'message' => 'Missing record ID.']);
        exit;
    }

    // Use correct table name — check if yours is 'pre_registration' or 'pre_registrations'
    $stmt = $conn->prepare("DELETE FROM pre_registration WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['status' => 0, 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['status' => 1, 'message' => "✅ Record ID $id permanently deleted."]);
        } else {
            echo json_encode(['status' => 0, 'message' => "No record found with ID $id."]);
        }
    } else {
        echo json_encode(['status' => 0, 'message' => 'Error deleting record: ' . $stmt->error]);
    }

    $stmt->close();
}



else {
    echo json_encode(['status'=>0,'message'=>'Unknown action']);
    exit;
}
?>


