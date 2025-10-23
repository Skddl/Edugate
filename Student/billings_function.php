<?php
include '../db/connection.php';

// ✅ Fetch the student's billing record (latest)
function getStudentBilling($conn, $user_id) {
    $sql = "SELECT * FROM billings WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getDynamicPaymentSchedule($conn, $grade_level, $payment_mode) {
    $stmt = $conn->prepare("SELECT * FROM fee_structure WHERE grade_level=? AND payment_mode=?");
    $stmt->bind_param("ss", $grade_level, $payment_mode);
    $stmt->execute();
    $fee = $stmt->get_result()->fetch_assoc();

    if (!$fee) return [];

    $schedules = [];
    $today = new DateTime();
    $baseDate = new DateTime('2025-08-15'); // school year start date adjust as needed

    if ($payment_mode === 'Cash') {
        $schedules[] = [
            'description' => 'Full Payment',
            'due_date' => $today->format('Y-m-d'),
            'amount_due' => $fee['total_amount']
        ];
    } elseif ($payment_mode === 'Quarterly') {
        for ($i = 1; $i <= 4; $i++) {
            $due = clone $baseDate;
            $due->modify('+' . (($i - 1) * 2) . ' months');
            $schedules[] = [
                'description' => "{$i}st Quarter",
                'due_date' => $due->format('Y-m-d'),
                'amount_due' => $fee['installment_amount']
            ];
        }
    } elseif ($payment_mode === 'Monthly') {
        for ($i = 1; $i <= 7; $i++) {
            $due = clone $baseDate;
            $due->modify('+' . ($i - 1) . ' months');
            $schedules[] = [
                'description' => "Month {$i}",
                'due_date' => $due->format('Y-m-d'),
                'amount_due' => $fee['installment_amount']
            ];
        }
    }

    return $schedules;
}

// fetch from DB for student
function getPaymentSchedule($conn, $billing_id) {
    $stmt = $conn->prepare("SELECT * FROM payment_schedule WHERE billing_id=? ORDER BY due_date ASC");
    $stmt->bind_param("i", $billing_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// generate & insert schedule rows into DB
function generatePaymentSchedule($conn, $billing_id, $grade_level, $payment_mode) {
    $schedules = getDynamicPaymentSchedule($conn, $grade_level, $payment_mode);
    if (empty($schedules)) return;

    $insert = $conn->prepare("INSERT INTO payment_schedule (billing_id, description, due_date, amount_due) VALUES (?,?,?,?)");
    foreach ($schedules as $sched) {
        $insert->bind_param("issd", $billing_id, $sched['description'], $sched['due_date'], $sched['amount_due']);
        $insert->execute();
    }
}
?>
