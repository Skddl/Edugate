<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
include '../db/connection.php';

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
if ($action === 'adjustPayment') {
    $id = intval($_POST['id']);
    $amount = floatval($_POST['amount']);
    $mode = $_POST['mode'] ?? 'add'; // "add" or "subtract"

    $billing = $conn->query("SELECT total_amount, amount_paid, user_id FROM billings WHERE id = $id")->fetch_assoc();
    if (!$billing) exit(json_encode(["success" => false, "message" => "Billing not found."]));

    $newPaid = ($mode === 'add')
        ? $billing['amount_paid'] + $amount
        : max(0, $billing['amount_paid'] - $amount);

    $newBalance = max(0, $billing['total_amount'] - $newPaid);
    $newStatus = ($newPaid >= $billing['total_amount'])
        ? 'Paid'
        : (($newPaid > 0) ? 'Partial' : 'Pending');

    $stmt = $conn->prepare("UPDATE billings SET amount_paid=?, balance=?, billing_status=? WHERE id=?");
    $stmt->bind_param("ddsi", $newPaid, $newBalance, $newStatus, $id);
    $ok = $stmt->execute();

    if ($ok) {
        // 📨 Notify student
        $msg = "Your billing was adjusted by the finance office. Current status: $newStatus.";
        $notif = $conn->prepare("INSERT INTO notifications (user_id, message, type, status, created_at) VALUES (?, ?, 'billing', 'Unread', NOW())");
        $notif->bind_param("is", $billing['user_id'], $msg);
        $notif->execute();

        echo json_encode([
            "success" => true,
            "message" => "Billing adjusted successfully.",
            "new_paid" => $newPaid,
            "new_balance" => $newBalance,
            "new_status" => $newStatus
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to adjust billing."]);
    }
    exit;
}

/* ============================================================
 ❌ DELETE BILLING
============================================================ */
if ($action === 'deleteBilling') {
    $id = intval($_POST['id']);
    $conn->query("DELETE FROM payments WHERE billing_id = $id");
    $conn->query("DELETE FROM payment_schedule WHERE billing_id = $id");
    $conn->query("DELETE FROM billings WHERE id = $id");
    echo json_encode(["success" => true, "message" => "Billing deleted successfully."]);
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid action."]);
?>
