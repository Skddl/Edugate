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
              <i class=\"bi bi-eye\"></i>
            </button>
            <button class='btn btn-sm btn-warning text-dark' title='Adjust Payment' onclick='adjustBilling({$row['id']})'>
              <i class=\"bi bi-calculator\"></i>
            </button>
            <button class='btn btn-sm btn-success' title='Mark as Paid' onclick='payBilling({$row['id']})'>
              <i class=\"bi bi-check2-circle\"></i>
            </button>
            <button class='btn btn-sm btn-danger' title='Delete Billing' onclick='deleteBilling({$row['id']})'>
              <i class=\"bi bi-trash\"></i>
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
  ORDER BY p.payment_date DESC");

  if ($payments->num_rows > 0) {
      echo "
      <h6 class='fw-bold mt-3'>Payment History</h6>
      <table class='table table-sm table-bordered'>
        <thead class='table-light'>
          <tr><th>#</th><th>Amount</th><th>Mode</th><th>Proof</th><th>Date</th></tr>
        </thead><tbody>";
      $i = 1;
      
      while ($p = $payments->fetch_assoc()) {
  // Safe access: check if 'proof_of_payment' or 'proof' exists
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
        </tr>";
  $i++;
}

      echo "</tbody></table>";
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
