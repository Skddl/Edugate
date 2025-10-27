<?php
include '../db/connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = $_POST['action'];

  // 🧾 Load all billings for admin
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
      echo "<div class='text-center text-muted py-5'>No billing records found.</div>";
      exit;
    }

    echo "
    <table class='table table-bordered table-hover align-middle mb-0'>
      <thead class='table-light text-center'>
        <tr>
          <th>#</th>
          <th>Billing Code</th>
          <th>Student</th>
          <th>Total</th>
          <th>Paid</th>
          <th>Balance</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
    ";
    $i = 1;
    while ($row = $result->fetch_assoc()) {
      $badge = match ($row['billing_status']) {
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
        <td>₱" . number_format($row['total_amount'], 2) . "</td>
        <td>₱" . number_format($row['amount_paid'], 2) . "</td>
        <td>₱" . number_format($row['balance'], 2) . "</td>
        <td><span class='badge bg-{$badge}'>{$row['billing_status']}</span></td>
        <td>
  
       <div class='d-flex justify-content-center gap-1'>
    <button class='btn btn-sm btn-info' title='View Details' onclick='viewBillingDetails({$row['id']})'>
      <i class='bi bi-eye'></i>
    </button>
    <button class='btn btn-sm btn-warning text-dark' title='Adjust Payment' onclick='adjustBilling({$row['id']})'>
      <i class='bi bi-calculator'></i>
    </button>
    <button class='btn btn-sm btn-success' title='Mark as Paid' onclick='payBilling({$row['id']})'>
      <i class='bi bi-check2-circle'></i>
    </button>
    <button class='btn btn-sm btn-primary' title='Print / Generate Receipt' onclick='printReceipt({$row['id']})'>
      <i class='bi bi-printer'></i>
    </button>
    <button class='btn btn-sm btn-secondary' title='Send Receipt to Student' onclick='sendReceipt({$row['id']})'>
      <i class='bi bi-send'></i>
    </button>
</div>
</td>

      </tr>";
      $i++;
    }
    echo "</tbody></table>";
    exit;
  }

// 📄 View billing details
if ($action === 'viewBilling') {
  $id = intval($_POST['id']);
  $b = $conn->query("
    SELECT b.*, u.name 
    FROM billings b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.id = $id
  ")->fetch_assoc();

  if (!$b) {
    echo "<p class='text-danger'>Billing not found.</p>";
    exit;
  }

  echo "
  <div class='mb-3'>
    <h5 class='fw-bold text-primary'>{$b['name']}</h5>
    <p><strong>Billing Code:</strong> {$b['billing_code']}</p>
    <p><strong>Status:</strong> {$b['billing_status']}</p>
    <p><strong>Total Amount:</strong> ₱" . number_format($b['total_amount'], 2) . "</p>
    <p><strong>Amount Paid:</strong> ₱" . number_format($b['amount_paid'], 2) . "</p>
    <p><strong>Remaining Balance:</strong> ₱" . number_format($b['balance'], 2) . "</p>
  </div>";

  // Show payment history
  $payments = $conn->query("
    SELECT 
      p.*, 
      COALESCE(p.payment_mode, b.payment_mode) AS effective_mode 
    FROM payments p
    JOIN billings b ON p.billing_id = b.id
    WHERE p.billing_id = $id 
    ORDER BY p.payment_date DESC
  ");

  if ($payments->num_rows > 0) {
    echo "
    <h6 class='fw-bold mt-3'>Payment History</h6>
    <table class='table table-sm table-bordered align-middle'>
      <thead class='table-light'>
        <tr>
          <th>#</th>
          <th>Amount</th>
          <th>Mode</th>
          <th>Proof</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead><tbody>";
    $i = 1;

    while ($p = $payments->fetch_assoc()) {
      $proofFile = $p['proof_of_payment'] ?? ($p['proof'] ?? null);
      $proof = $proofFile
        ? "<a href='../uploads/proof/" . htmlspecialchars($proofFile) . "' target='_blank' class='btn btn-outline-primary btn-sm'>
             <i class='bi bi-eye'></i> View
           </a>"
        : "<span class='text-muted'>No Proof</span>";

      echo "<tr>
        <td>{$i}</td>
        <td>₱" . number_format($p['amount'], 2) . "</td>
        <td>" . htmlspecialchars($p['effective_mode']) . "</td>
        <td>{$proof}</td>
        <td>" . htmlspecialchars($p['payment_date']) . "</td>
        <td>
          <button class='btn btn-warning btn-sm editPaymentBtn' 
            data-id='{$p['id']}' 
            data-amount='{$p['amount']}' 
            data-date='{$p['payment_date']}'>
            <i class='bi bi-pencil-square'></i> Edit
          </button>
        </td>
      </tr>";
      $i++;
    }

    echo "</tbody></table>";

    // Modal template for editing payment
    echo "
    <div class='modal fade' id='editPaymentModal' tabindex='-1' aria-hidden='true'>
      <div class='modal-dialog modal-dialog-centered'>
        <div class='modal-content shadow-sm border-0'>
          <div class='modal-header bg-primary text-white'>
            <h5 class='modal-title mb-0'><i class='bi bi-pencil-square me-2'></i>Edit Payment</h5>
            <button type='button' class='btn-close btn-close-white' data-bs-dismiss='modal' aria-label='Close'></button>
          </div>

          <div class='modal-body'>
            <input type='hidden' id='editPaymentId'>

            <div class='row g-3'>
              <div class='col-12'>
                <label class='form-label small text-muted'>Edit the payment amount and date below.</label>
              </div>

              <div class='col-md-6'>
                <label class='form-label'>Amount (₱)</label>
                <div class='input-group'>
                  <span class='input-group-text'>₱</span>
                  <input type='number' step='0.01' id='editPaymentAmount' class='form-control form-control-lg' placeholder='0.00' required>
                </div>
                <div class='form-text'>Use numbers only. Up to two decimal places.</div>
              </div>

              <div class='col-md-6'>
                <label class='form-label'>Payment Date</label>
                <input type='date' id='editPaymentDate' class='form-control form-control-lg' required>
              </div>
            </div>
          </div>

          <div class='modal-footer'>
            <button type='button' class='btn btn-outline-secondary' data-bs-dismiss='modal'>Cancel</button>
            <button type='button' class='btn btn-success d-flex align-items-center' id='savePaymentChangesBtn'>
              <span class='me-2'>Save Changes</span>
              <span class='spinner-border spinner-border-sm d-none' id='savePaymentSpinner' role='status' aria-hidden='true'></span>
            </button>
          </div>
        </div>
      </div>
    </div>";
  } else {
    echo "<p class='text-muted'>No payment records found.</p>";
  }
  exit;
}



  // 🧮 Fetch billing info for adjustment modal
  if ($action === 'getBillingInfo') {
    $id = intval($_POST['id']);
    $b = $conn->query("SELECT id, total_amount, amount_paid, balance FROM billings WHERE id = $id")->fetch_assoc();

    if (!$b) {
      echo json_encode(["success" => false, "message" => "Billing not found."]);
      exit;
    }

    $b['success'] = true;
    echo json_encode($b);
    exit;
  }
}
?>
