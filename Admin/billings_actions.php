<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
include '../db/connection.php';
require_once __DIR__ . '/../vendor/autoload.php';

  // ✅ Import PHPMailer classes from the namespace
  use PHPMailer\PHPMailer\PHPMailer;
  use PHPMailer\PHPMailer\Exception;
  
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) {
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit;
}

$action = $_POST['action'];

/* ============================================================
 🧾 LOAD BILLINGS (for Admin table)
============================================================ */
if ($action === 'loadBillings') {
    $status = $conn->real_escape_string($_POST['status'] ?? '');
    $search = $conn->real_escape_string($_POST['search'] ?? '');

    $query = "
        SELECT b.*, u.name 
        FROM billings b 
        JOIN users u ON b.user_id = u.id 
        WHERE 1
    ";
    if ($status) $query .= " AND b.billing_status = '$status'";
    if ($search) $query .= " AND u.name LIKE '%$search%'";
    $query .= " ORDER BY b.created_at DESC";

    $result = $conn->query($query);
    if (!$result || $result->num_rows === 0) {
        echo "<tr><td colspan='10' class='text-center text-muted py-4'>No billing records found.</td></tr>";
        exit;
    }

    $i = 1;
    while ($row = $result->fetch_assoc()) {
        $badgeClass = match ($row['billing_status']) {
            'Paid' => 'success',
            'Partial' => 'warning text-dark',
            'Overdue' => 'danger',
            default => 'secondary'
        };

        echo "
        <tr class='text-center'>
            <td>{$i}</td>
            <td>{$row['billing_code']}</td>
            <td>{$row['name']}</td>
            <td>{$row['grade_level']}</td>
            <td>{$row['payment_mode']}</td>
            <td>₱" . number_format($row['total_amount'], 2) . "</td>
            <td>₱" . number_format($row['amount_paid'], 2) . "</td>
            <td>₱" . number_format($row['balance'], 2) . "</td>
            <td><span class='badge bg-{$badgeClass}'>{$row['billing_status']}</span></td>
            <td>
                <div class='d-flex justify-content-center gap-1'>
                    <button class='btn btn-sm btn-success' onclick='payBilling({$row['id']})' title='Mark as Fully Paid'><i class='bi bi-check2-circle'></i></button>
                    <button class='btn btn-sm btn-warning text-dark' onclick='adjustBilling({$row['id']})' title='Adjust / Partial Payment'><i class='bi bi-calculator'></i></button>
                    <button class='btn btn-sm btn-secondary text-dark' onclick='cancelBilling({$row['id']})' title='Cancel Billing'><i class='bi bi-x-circle'></i></button>
                    <button class='btn btn-sm btn-danger' onclick='deleteBilling({$row['id']})' title='Delete Billing'><i class='bi bi-trash'></i></button>
                </div>
            </td>
        </tr>";
        $i++;
    }
    exit;
}

/* ============================================================
 💵 FULL STATUS UPDATE (Paid / Cancelled)
============================================================ */
if ($action === 'updateStatus') {
    $id = intval($_POST['id']);
    $status = $_POST['status'] ?? '';

    $billing = $conn->query("SELECT total_amount, user_id FROM billings WHERE id = $id")->fetch_assoc();
    if (!$billing) exit(json_encode(["success" => false, "message" => "Billing not found."]));

    $newPaid = ($status === 'Cancelled') ? 0 : $billing['total_amount'];
    $newBalance = $billing['total_amount'] - $newPaid;

    $stmt = $conn->prepare("UPDATE billings SET billing_status=?, amount_paid=?, balance=? WHERE id=?");
    $stmt->bind_param("sddi", $status, $newPaid, $newBalance, $id);
    $ok = $stmt->execute();

    if ($ok) {
        // 📨 Notify student
        $msg = match ($status) {
            'Paid' => '✅ Your payment has been confirmed. Thank you!',
            'Cancelled' => '⚠️ Your billing has been cancelled by the finance office.',
            default => "Your billing status was updated to $status."
        };
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message, type, status, created_at) VALUES (?, ?, 'billing', 'Unread', NOW())");
        $notif->bind_param("is", $billing['user_id'], $msg);
        $notif->execute();

        echo json_encode(["success" => true, "message" => "Billing updated and student notified."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update billing."]);
    }
    exit;
}

/* ============================================================
 🧮 ADJUST / PARTIAL PAYMENT CALCULATOR
============================================================ */
// 💸 Adjust payment (Add/Subtract)
if ($action === 'adjustPayment') {
    $id = intval($_POST['id']);
    $type = $_POST['type'];
    $amount = floatval($_POST['amount']);

    $billing = $conn->query("SELECT * FROM billings WHERE id = $id")->fetch_assoc();
    if (!$billing) {
        echo json_encode(["success" => false, "message" => "Billing not found."]);
        exit;
    }

    $newPaid = $billing['amount_paid'];
    if ($type === 'add') {
        $newPaid += $amount;
    } elseif ($type === 'subtract') {
        $newPaid = max(0, $newPaid - $amount);
    }

    $balance = max(0, $billing['total_amount'] - $newPaid);
    $status = ($balance <= 0) ? 'Paid' : 'Partial';

    $conn->query("UPDATE billings SET amount_paid = $newPaid, balance = $balance, billing_status = '$status' WHERE id = $id");

    echo json_encode([
        "success" => true,
        "message" => ucfirst($type) . " ₱" . number_format($amount, 2) . " successfully. Balance updated!"
    ]);
    exit;
}

// 💾 Update Payment Record
if ($action === 'updatePayment') {
  $pid = intval($_POST['payment_id']);
  $amount = floatval($_POST['amount']);
  $date = $_POST['payment_date'];

  // ✅ Update the payment record
  $stmt = $conn->prepare("UPDATE payments SET amount = ?, payment_date = ? WHERE id = ?");
  $stmt->bind_param("dsi", $amount, $date, $pid);
  if ($stmt->execute()) {
    // ✅ Recalculate billing totals
    $billingId = $conn->query("SELECT billing_id FROM payments WHERE id = $pid")->fetch_assoc()['billing_id'];
    $sum = $conn->query("SELECT SUM(amount) AS totalPaid FROM payments WHERE billing_id = $billingId")->fetch_assoc()['totalPaid'];
    $conn->query("UPDATE billings SET amount_paid = $sum, balance = total_amount - $sum WHERE id = $billingId");

    echo json_encode(["success" => true, "message" => "Payment updated successfully!"]);
  } else {
    echo json_encode(["success" => false, "message" => "Failed to update payment."]);
  }
  exit;
}


/* ============================================================
 🧾 GENERATE RECEIPT (PDF via mPDF) — with Payment History
    Keeps payment_id for FK + displays payment_code only
============================================================ */
if ($action === 'printReceipt') {
  try {
    require_once __DIR__ . '/../vendor/autoload.php';
    $id = intval($_POST['billing_id']);

    // ===== 🎯 Fetch billing + user info =====
    $query = "
      SELECT 
        b.*, 
        u.name AS student_name, 
        b.grade_level
      FROM billings b
      JOIN users u ON b.user_id = u.id
      WHERE b.id = $id
    ";
    $billing = $conn->query($query)->fetch_assoc();

    if (!$billing) {
      echo json_encode(["success" => false, "message" => "Billing not found."]);
      exit;
    }

    // ===== 💰 Fetch payment history =====
    $paymentHistory = [];
    $payQuery = $conn->query("
      SELECT id, payment_code, payment_date, amount 
      FROM payments 
      WHERE billing_id = $id 
      ORDER BY payment_date ASC
    ");

    while ($row = $payQuery->fetch_assoc()) {
      $paymentHistory[] = $row;
    }

    // ===== 🧾 Latest payment (for linking) =====
    $latestPayment = end($paymentHistory);
    if (!$latestPayment) {
      echo json_encode(["success" => false, "message" => "Cannot generate receipt — no payments found for this billing."]);
      exit;
    }

    $payment_id = $latestPayment['id'];
    $payment_code = $latestPayment['payment_code'];
    $paymentDate = date('F d, Y', strtotime($latestPayment['payment_date']));

    // ===== 🖼️ Logo path =====
    $logoPath = __DIR__ . '/../images/school_logo.png';
    if (!file_exists($logoPath)) {
      echo json_encode(["success" => false, "message" => "Logo not found at $logoPath"]);
      exit;
    }

    // ===== 🧾 Auto-generate unique receipt code =====
    $receipt_code = 'REC-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));

    // ===== 📄 File path setup =====
    $pdfPath = __DIR__ . '/../uploads/receipts/';
    if (!is_dir($pdfPath)) mkdir($pdfPath, 0777, true);
    $fileName = 'Receipt_' . $receipt_code . '.pdf';
    $fullPath = $pdfPath . $fileName;

    // ===== 🧾 Receipt Template Function =====
    $receiptTemplate = function($copyLabel, $receipt_code, $logoPath, $billing, $paymentDate, $paymentHistory, $payment_code) {
      // 🧾 Build payment history table
      $rows = '';
      foreach ($paymentHistory as $p) {
        $rows .= "
          <tr>
            <td>{$p['payment_code']}</td>
            <td>" . date('M d, Y', strtotime($p['payment_date'])) . "</td>
            <td align='right'>₱" . number_format($p['amount'], 2) . "</td>
          </tr>";
      }

      return "
      <div style='border:1px solid #999; padding:6px 10px; font-family:Arial, sans-serif; font-size:9.2px; line-height:1.3;'>
        <table width='100%' style='margin-bottom:4px;'>
          <tr>
            <td width='18%' align='center'>
              <img src=\"$logoPath\" width='55' height='55' style='object-fit:contain;'>
            </td>
            <td width='82%' style='text-align:left; padding-left:6px;'>
              <h2 style='margin:0; font-size:12px;'>MADRE GUIDITTA MARTELLI SCHOOL</h2>
              <p style='margin:2px 0; font-size:9px;'>
                Brgy. Lalaan II, Silang, Cavite 4118<br>
                Contact No.: (046) 6868-259 • Email: phhs_mgms@yahoo.com
              </p>
              <small style='font-style:italic; font-size:8px;'>\"Parochial Handmaids of the Holy Spirit\"</small>
            </td>
          </tr>
        </table>

        <hr style='margin:3px 0; border-top:1px solid #aaa;'>
        <h3 style='margin:0; text-decoration:underline; font-size:10.5px; text-align:center;'>OFFICIAL RECEIPT</h3>

        <table width='100%' style='margin-top:3px; font-size:9px;'>
          <tr>
            <td><strong>Receipt No.:</strong> {$receipt_code}</td>
            <td align='right'><strong>Date:</strong> {$paymentDate}</td>
          </tr>
          <tr>
            <td><strong>Billing Code:</strong> {$billing['billing_code']}</td>
            <td align='right'><strong>Payment Code:</strong> {$payment_code}</td>
          </tr>
          <tr><td colspan='2'><strong>Student Name:</strong> {$billing['student_name']}</td></tr>
          <tr><td><strong>Grade Level:</strong> {$billing['grade_level']}</td></tr>
          <tr><td colspan='2'><strong>Payment Mode:</strong> {$billing['payment_mode']}</td></tr>
        </table>

        <div style='border:1px solid #ccc; padding:4px; margin:4px 0; background:#f9f9f9;'>
          <p style='margin:0; text-align:justify;'>
            <strong>RECEIVED FROM:</strong> {$billing['student_name']}, the amount of 
            <strong>₱" . number_format($billing['amount_paid'], 2) . "</strong>
            as payment for school fees of <strong>{$billing['grade_level']}</strong> under 
            <strong>{$billing['payment_mode']}</strong> mode.
          </p>
        </div>

        <table width='100%' cellspacing='0' cellpadding='3' style='font-size:9px; border-collapse:collapse; border:1px solid #ccc;'>
          <tr style='background:#f2f2f2;'>
            <td><strong>Description</strong></td>
            <td align='right'><strong>Amount (₱)</strong></td>
          </tr>
          <tr>
            <td>School Fees</td>
            <td align='right'>" . number_format($billing['amount_paid'], 2) . "</td>
          </tr>
          <tr style='border-top:1px solid #999;'>
            <td><strong>Total Amount</strong></td>
            <td align='right'><strong>" . number_format($billing['total_amount'], 2) . "</strong></td>
          </tr>
          <tr>
            <td><strong>Balance</strong></td>
            <td align='right'><strong>" . number_format($billing['balance'], 2) . "</strong></td>
          </tr>
          <tr>
            <td><strong>Status</strong></td>
            <td align='right'><strong>{$billing['billing_status']}</strong></td>
          </tr>
        </table>

        <p style='margin-top:4px; font-size:8.8px; font-weight:bold;'>Payment History:</p>
        <table width='100%' cellspacing='0' cellpadding='3' style='font-size:8.3px; border-collapse:collapse; border:1px solid #bbb;'>
          <tr style='background:#f2f2f2;'>
            <td><strong>Payment Code</strong></td>
            <td><strong>Date</strong></td>
            <td align='right'><strong>Amount (₱)</strong></td>
          </tr>
          {$rows}
        </table>

        <table width='100%' style='font-size:8.5px; margin-top:6px;'>
          <tr>
            <td align='center' width='50%'>
              <hr style='border-top:1px solid #000; width:80%; margin-bottom:2px;'>
              Cashier's Signature
            </td>
            <td align='center' width='50%'>
              <hr style='border-top:1px solid #000; width:80%; margin-bottom:2px;'>
              Student / Guardian Signature
            </td>
          </tr>
        </table>

        <p style='margin-top:5px; font-size:8px; text-align:center;'>
          <i>This is a computer-generated receipt and does not require a signature.</i><br>
          <strong>{$copyLabel}</strong>
        </p>
      </div>";
    };

    // ===== ✨ Generate Both Copies (A5 Pages) =====
    $mpdf = new \Mpdf\Mpdf([
      'format' => 'A5',
      'orientation' => 'P',
      'margin_top' => 6,
      'margin_bottom' => 6,
      'margin_left' => 8,
      'margin_right' => 8,
      'tempDir' => __DIR__ . '/../tmp'
    ]);

    // PAGE 1 - SCHOOL COPY
    $mpdf->SetWatermarkText('SCHOOL COPY', 0.08);
    $mpdf->showWatermarkText = true;
    $mpdf->WriteHTML($receiptTemplate('SCHOOL COPY', $receipt_code, $logoPath, $billing, $paymentDate, $paymentHistory, $payment_code));

    // PAGE 2 - STUDENT COPY
    $mpdf->AddPage();
    $mpdf->SetWatermarkText('STUDENT COPY', 0.08);
    $mpdf->WriteHTML($receiptTemplate('STUDENT COPY', $receipt_code, $logoPath, $billing, $paymentDate, $paymentHistory, $payment_code));

    // ===== 🧾 Save PDF =====
    $mpdf->Output($fullPath, \Mpdf\Output\Destination::FILE);

    // ===== 💾 Save record in receipts table =====
    $stmt = $conn->prepare("
      INSERT INTO receipts (billing_id, payment_id, payment_code, receipt_code, file_name, total_amount, created_at)
      VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iisssd", $id, $payment_id, $payment_code, $receipt_code, $fileName, $billing['total_amount']);
    $stmt->execute();
    $stmt->close();

    // ===== ✅ Return to JS =====
    echo json_encode([
      "success" => true,
      "message" => "Receipt generated successfully with payment history and saved in database.",
      "file_url" => '../uploads/receipts/' . $fileName,
      "receipt_code" => $receipt_code
    ]);
    exit;

  } catch (Throwable $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit;
  }
}

/* ============================================================
 📤 SEND RECEIPT (via Email + Notification)
============================================================ */
if ($action === 'sendReceipt') {

  $billing_id = intval($_POST['billing_id']);

  // 🧾 Get latest receipt for that billing
  $receipt = $conn->query("
    SELECT r.*, u.email, u.name, b.user_id
    FROM receipts r
    JOIN billings b ON r.billing_id = b.id
    JOIN users u ON b.user_id = u.id
    WHERE r.billing_id = $billing_id
    ORDER BY r.created_at DESC
    LIMIT 1
  ")->fetch_assoc();

  if (!$receipt) {
    echo json_encode(["success" => false, "message" => "No receipt found for this billing."]);
    exit;
  }

  $email = $receipt['email'];
  $studentName = $receipt['name'];
  $filePath = __DIR__ . '/../uploads/receipts/' . $receipt['file_name'];

  if (!file_exists($filePath)) {
    echo json_encode(["success" => false, "message" => "Receipt file not found."]);
    exit;
  }

  // ===== 📩 Send Email with Attachment =====
  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'adrian.jhelooo@gmail.com'; // change this
    $mail->Password = 'ehko brhw zqjx fvjt'; // Gmail app password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('adrian.jhelooo@gmail.com', 'Madre Guiditta Martelli School');
    $mail->addAddress($email, $studentName);
    $mail->addAttachment($filePath);

    $mail->isHTML(true);
    $mail->Subject = 'Your Official Receipt from MGMS';
    $mail->Body = "
      <p>Dear {$studentName},</p>
      <p>Attached is your official receipt for your recent payment. Please keep it for your records.</p>
      <p>Thank you!<br><strong>Madre Guiditta Martelli School</strong></p>
    ";

    $mail->send();

    // ===== 🔔 Insert Notification =====
    $notifMsg = "Your official receipt ({$receipt['receipt_code']}) has been emailed to you.";
    $stmt = $conn->prepare("
      INSERT INTO notifications (user_id, message, type, status, created_at)
      VALUES (?, ?, 'receipt', 'Unread', NOW())
    ");
    if ($stmt) {
      $stmt->bind_param("is", $receipt['user_id'], $notifMsg);
      if (!$stmt->execute()) {
        // return partial success + DB error for debugging
        echo json_encode([
          "success" => true,
          "message" => "Receipt emailed but notification failed: " . $stmt->error
        ]);
        $stmt->close();
        exit;
      }
      $stmt->close();
    } else {
      echo json_encode([
        "success" => true,
        "message" => "Receipt emailed but notification prepare failed: " . $conn->error
      ]);
      exit;
    }

    echo json_encode(["success" => true, "message" => "Receipt successfully sent via email and notification."]);

  } catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Email failed: " . $mail->ErrorInfo]);
  }
  exit;
}


?>