echo "<pre>";
print_r($_SESSION);
echo "</pre>";


<?php
if (!isset($conn)) {
  include '../db/connection.php';
  session_start();
}

require_once __DIR__ . '/billings_function.php';

// ✅ Get enrollment info for the current user
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
  echo "<div class='alert alert-danger'>No user session found.</div>";
  exit;
}

// Check enrollment (adjust column names if needed)
$enrollmentResult = $conn->query("SELECT * FROM enrollment WHERE pre_reg_id = '$user_id'");

// Get billing if exists
$billing = null;
if ($enrollment) {
  $billing = $conn->query("SELECT * FROM billings WHERE enrollment_id = '{$enrollment['id']}' LIMIT 1")->fetch_assoc();
}
?>

<!-- ===================== 💳 BILLING SECTION ===================== -->
<section id="balance" class="section">
  <div class="container py-4">
    <h3 class="fw-bold mb-4"><i class="bi bi-wallet2 me-2"></i>Billing & Payment</h3>

    <!-- ✅ STEP 1: Choose Payment Mode -->
    <?php if (empty($billing)): ?>
      <div class="card shadow-sm mb-4">
        <div class="card-body">
          <h5 class="fw-bold mb-3">Choose Your Payment Mode</h5>
          <form id="choosePaymentModeForm">
            <input type="hidden" name="enrollment_id" value="<?= htmlspecialchars($enrollment['id']) ?>">
            <div class="mb-3">
              <select class="form-select" name="payment_mode" required>
                <option value="">-- Select Payment Mode --</option>
                <option value="Cash">Cash</option>
                <option value="Quarterly">Quarterly</option>
                <option value="Monthly">Monthly</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-eye me-2"></i>Preview Billing
            </button>
          </form>
        </div>
      </div>

      <!-- Placeholder for billing preview -->
      <div id="billingPreviewContainer"></div>

    <?php else: ?>
      <?php
        $schedules = getPaymentSchedule($conn, $billing['id']);
        $payments = getPayments($conn, $billing['id']);
      ?>
      <!-- ✅ STEP 4: Show Confirmed Billing -->
      <div class="card mb-4 shadow-sm">
        <div class="card-body">
          <h5 class="card-title text-primary fw-bold mb-3">
            Billing Code: <?= htmlspecialchars($billing['billing_code']) ?>
          </h5>
          <p><strong>Grade Level:</strong> <?= htmlspecialchars($billing['grade_level']) ?></p>
          <p><strong>Payment Mode:</strong> <?= htmlspecialchars($billing['payment_mode']) ?></p>
          <p><strong>Total Amount:</strong> ₱<?= number_format($billing['total_amount'], 2) ?></p>
          <p><strong>Amount Paid:</strong> ₱<?= number_format($billing['amount_paid'], 2) ?></p>
          <p><strong>Remaining Balance:</strong> ₱<?= number_format($billing['balance'], 2) ?></p>
        </div>
      </div>

      <?php include 'payment_schedule_table.php'; ?>
    <?php endif; ?>
  </div>

  <!-- ✅ Payment Modal -->
  <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="paymentForm" method="POST" enctype="multipart/form-data" action="../Billings/process_payment.php">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title"><i class="bi bi-credit-card me-2"></i>Submit Payment</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="billing_id" id="modal_billing_id">
            <input type="hidden" name="schedule_id" id="modal_schedule_id">

            <p><strong>Description:</strong> <span id="modal_description"></span></p>
            <p><strong>Amount Due:</strong> ₱<span id="modal_amount"></span></p>

            <div class="mb-3">
              <label class="form-label">Payment Method</label>
              <select class="form-select" name="payment_method" required>
                <option value="">-- Select Method --</option>
                <option value="Cash">Cash</option>
                <option value="GCash">GCash</option>
                <option value="Bank Transfer">Bank Transfer</option>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label">Proof of Payment</label>
              <input type="file" name="proof_of_payment" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-send me-2"></i>Submit Payment
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- JS -->
<script src="../Billings/billings.js"></script>
