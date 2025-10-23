<?php
include '../db/connection.php';
include 'billings_function.php';

header('Content-Type: application/json');

$billing_id = $_POST['billing_id'] ?? null;
$payment_mode = $_POST['payment_mode'] ?? null;

if (!$billing_id || !$payment_mode) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

// Fetch the billing record
$stmt = $conn->prepare("SELECT * FROM billings WHERE id=?");
$stmt->bind_param("i", $billing_id);
$stmt->execute();
$billing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$billing) {
    echo json_encode(['error' => 'Billing not found']);
    exit;
}

// Generate dynamic schedule using your function
$scheduleRows = getDynamicPaymentSchedule($conn, $billing['grade_level'], $payment_mode);

ob_start();
?>
<div id="paymentScheduleSection" class="card my-4 shadow-sm border-0 rounded-4">
  <div class="card-header bg-info text-white fw-bold rounded-top-4">
    <i class="bi bi-calendar2-range me-2"></i>Payment Schedule (<?= htmlspecialchars($payment_mode) ?>)
  </div>
  <div class="card-body table-responsive">
    <table class="table table-bordered align-middle mb-0">
      <thead class="table-light">
        <tr class="text-center">
          <th>#</th><th>Description</th><th>Due Date</th><th>Amount Due</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($scheduleRows)): ?>
          <?php foreach ($scheduleRows as $i => $sched): ?>
            <tr class="text-center">
              <td><?= $i+1 ?></td>
              <td><?= htmlspecialchars($sched['description']) ?></td>
              <td><?= date('M d, Y', strtotime($sched['due_date'])) ?></td>
              <td>₱<?= number_format($sched['amount_due'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" class="text-center text-muted">No schedule found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$schedule_html = ob_get_clean();
echo json_encode(['schedule_html' => $schedule_html]);
