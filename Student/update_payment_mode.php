<?php
header('Content-Type: application/json');
session_start();
include __DIR__ . '/../db/connection.php';
include __DIR__ . '/billings_function.php';

// Validate request
if (!isset($_POST['billing_id'], $_POST['payment_mode'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$billing_id = intval($_POST['billing_id']);
$new_mode = trim($_POST['payment_mode']);

// Get existing billing
$stmt = $conn->prepare("SELECT * FROM billings WHERE id = ?");
$stmt->bind_param("i", $billing_id);
$stmt->execute();
$billing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$billing) {
    echo json_encode(['error' => 'Billing record not found.']);
    exit;
}

// Check if save button requested lock
$lock_mode = isset($_POST['lock_mode']) && $_POST['lock_mode'] == '1' ? 1 : 0;

// Prevent double locking
if ($lock_mode && !empty($billing['payment_mode_locked'])) {
    echo json_encode(['error' => 'Payment mode is already locked.']);
    exit;
}

// Validate payment mode
$valid_modes = ['Cash','Quarterly','Monthly'];
if (!in_array($new_mode, $valid_modes)) $new_mode = 'Cash';

// Update billing
if ($lock_mode == 1) {
    $updateStmt = $conn->prepare("UPDATE billings SET payment_mode = ?, payment_mode_locked = 1 WHERE id = ?");
    $updateStmt->bind_param("si", $new_mode, $billing_id);
} else {
    $updateStmt = $conn->prepare("UPDATE billings SET payment_mode = ? WHERE id = ?");
    $updateStmt->bind_param("si", $new_mode, $billing_id);
}
$updateStmt->execute();
$updateStmt->close();

// Fetch fee structure
$feeStmt = $conn->prepare("SELECT * FROM fee_structure WHERE grade_level = ? AND payment_mode = ?");
$feeStmt->bind_param("ss", $billing['grade_level'], $new_mode);
$feeStmt->execute();
$fee = $feeStmt->get_result()->fetch_assoc();
$feeStmt->close();

// Update totals
if ($fee) {
    $updateTotal = $conn->prepare("UPDATE billings SET total_amount = ?, downpayment = ?, book_fee = ? WHERE id = ?");
    $updateTotal->bind_param(
        "dddi",
        $fee['total_amount'],
        $fee['downpayment'],
        $fee['book_fee'],
        $billing_id
    );
    $updateTotal->execute();
    $updateTotal->close();
}

// Regenerate schedule only if not locked
if (empty($billing['payment_mode_locked'])) {
    $conn->query("DELETE FROM payment_schedule WHERE billing_id = $billing_id");
    generatePaymentSchedule($conn, $billing_id, $billing['grade_level'], $new_mode);
}

// Re-fetch updated billing & schedule
$billing = $conn->query("SELECT * FROM billings WHERE id = $billing_id")->fetch_assoc();
$schedules = getPaymentSchedule($conn, $billing_id);

// Build schedule HTML
ob_start(); ?>
<div id="paymentScheduleSection" class="card my-4 shadow-sm border-0 rounded-4">
  <div class="card-header bg-info text-white fw-bold rounded-top-4">
    <i class="bi bi-calendar2-range me-2"></i>
    Payment Schedule (<span id="currentPaymentMode"><?= htmlspecialchars($billing['payment_mode']) ?></span>)
  </div>
  <div class="card-body table-responsive">
    <table class="table table-bordered align-middle mb-0">
      <thead class="table-light">
        <tr class="text-center">
          <th>#</th><th>Description</th><th>Due Date</th><th>Amount Due</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($schedules)): ?>
          <?php foreach ($schedules as $i => $s): ?>
            <tr class="text-center">
              <td><?= $i + 1 ?></td>
              <td><?= htmlspecialchars($s['description']) ?></td>
              <td><?= date('M d, Y', strtotime($s['due_date'])) ?></td>
              <td>₱<?= number_format($s['amount_due'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="4" class="text-center text-muted">No schedule available.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$schedule_html = ob_get_clean();

// Return JSON
echo json_encode([
  'success' => true,
  'payment_mode' => $billing['payment_mode'],
  'total_amount' => (float)$billing['total_amount'],
  'downpayment' => (float)$billing['downpayment'],
  'book_fee' => (float)$billing['book_fee'],
  'balance' => (float)$billing['balance'],
  'amount_paid' => (float)$billing['amount_paid'],
  'billing_status' => $billing['billing_status'],
  'schedule_html' => $schedule_html,
  'locked' => (bool)$billing['payment_mode_locked']
]);

exit;
