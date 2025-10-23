<?php
session_start();
include '../db/connection.php';
include 'billings_function.php';
  

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// Fetch notifications for this student
$notifications = [];
if ($user_id) {
    $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = $result->fetch_all(MYSQLI_ASSOC);
}


// Fetch full_name from DB
$sql = "SELECT name FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$user_full_name = $user['name'];

// Make the welcome message only appear once
if (!isset($_SESSION['welcome_seen_' . $user_id])) {
    $_SESSION['welcome_seen_' . $user_id] = true;  
    $show_welcome = true;  
} else {
    $show_welcome = false;  
}

$user_id = $_SESSION['user_id'] ?? 0;
$billing = getStudentBilling($conn, $user_id);


?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard</title>
  <link rel="stylesheet" href="student_dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

 <!-- Welcome Overlay -->
<?php if ($show_welcome): ?>
  <div id="welcomeOverlay" class="welcome-overlay" data-fullname="<?= htmlspecialchars($user_full_name) ?>">
    <div class="welcome-box">
      <div class="cat-icon">
        <i class="bi bi-emoji-sunglasses"></i> <!-- Cat icon -->
      </div>
      <h1 id="welcomeMessage"></h1>
      <button id="continueBtn" class="btn btn-primary mt-3">Continue</button>
    </div>
  </div>
<?php endif; ?>

<!-- ✅ Header -->
<header class="navbar navbar-expand-lg shadow-sm px-3 sticky-top header-custom">
  <div class="container-fluid d-flex align-items-center justify-content-between">
    
    <!-- Left: Logo + School Name -->
    <a href="#" class="d-flex align-items-center text-decoration-none">
      <img src="../images/school_logo.png" alt="School Logo" width="40" height="40" class="me-2 rounded-circle">
      <span class="fs-5 fw-bold school-name text-white">MADRE GIUDITTA MARTELLI</span>
    </a>

    <!-- Right: Profile + Notifications -->
    <div class="d-flex align-items-center gap-3">

 <!-- Notification Bell -->
<div class="dropdown me-2 d-flex gap-2">
  <!-- 📄 Document Notifications -->
  <div class="dropdown">
    <button class="btn btn-light position-relative" id="docNotifBtn" data-type="document" data-bs-toggle="dropdown" aria-expanded="false">
      <i class="bi bi-file-earmark-text fs-5"></i>
      <span class="badge bg-danger position-absolute top-0 start-100 translate-middle shadow-sm" id="docNotifCount">0</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow p-2" id="docNotifDropdown" style="width: 320px; max-height: 300px; overflow-y: auto; border-radius: 10px;">
      <li class="dropdown-item text-center text-muted">No document notifications</li>
    </ul>
  </div>

  <!-- 🎓 Enrollment Notifications -->
  <div class="dropdown">
    <button class="btn btn-light position-relative" id="enrollNotifBtn" data-type="enrollment" data-bs-toggle="dropdown" aria-expanded="false">
      <i class="bi bi-person-badge fs-5"></i>
      <span class="badge bg-danger position-absolute top-0 start-100 translate-middle shadow-sm" id="enrollNotifCount">0</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow p-2" id="enrollNotifDropdown" style="width: 320px; max-height: 300px; overflow-y: auto; border-radius: 10px;">
      <li class="dropdown-item text-center text-muted">No enrollment notifications</li>
    </ul>
  </div>
</div>






      <!-- Profile Dropdown (Name only) -->
      <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" 
           id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
          <strong><?php echo htmlspecialchars($user_full_name); ?></strong>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="profileDropdown">
          <li><a class="dropdown-item" href="#">Profile</a></li>
          <li><a class="dropdown-item" href="#">Settings</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="../EDUGATEEE/logout.php">Sign out</a></li>
        </ul>
      </div>

    </div>
  </div>
</header>




<!-- ✅ Sidebar -->
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
  <nav>
    <!-- Move toggle button so it acts like a menu item -->
    <button id="toggleBtn" class="toggle-btn">
      <i class="bi bi-list"></i>
    </button>

    <a href="#" data-section="announcement" data-bs-toggle="tooltip" data-bs-placement="right" title="Announcements">
      <i class="bi bi-megaphone"></i> <span>Announcements</span>
    </a>
    <a href="#" data-section="enrollment" data-bs-toggle="tooltip" data-bs-placement="right" title="Enrollment">
      <i class="bi bi-pencil-square"></i> <span>Enrollment</span>
    </a>
    <a href="#" data-section="mysection" data-bs-toggle="tooltip" data-bs-placement="right" title="My Section">
      <i class="bi bi-book"></i> <span>My Section</span>
    </a>
    <a href="#" data-section="documents" data-bs-toggle="tooltip" data-bs-placement="right" title="Request Documents">
      <i class="bi bi-file-earmark-text"></i> <span>Documents</span>
    </a>
    <a href="#" data-section="balance" data-bs-toggle="tooltip" data-bs-placement="right" title="Balance">
      <i class="bi bi-cash-stack"></i> <span>Balance</span>
    </a>
    <a href="#" data-section="profile" data-bs-toggle="tooltip" data-bs-placement="right" title="Profile Settings">
      <i class="bi bi-gear"></i> <span>Profile</span>
    </a>
    <a href="#" data-section="help" data-bs-toggle="tooltip" data-bs-placement="right" title="Help">
      <i class="bi bi-question-circle"></i> <span>Help</span>
    </a>
  </nav>
</aside>


<!-- ✅ Main Content -->
<main class="content" id="mainContent">


<!-- ✅ Breadcrumb -->
<nav aria-label="breadcrumb" class="px-3 py-2 bg-light border-bottom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item">Home</li>
    <li class="breadcrumb-item active" id="breadcrumbCurrent" aria-current="page">Dashboard</li>
  </ol>
</nav>

  <!-- Announcement -->
  <section id="announcement" class="section my-4">
    <div class="card shadow-sm border-0">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-megaphone-fill"></i> Announcements</h5>
      </div>
      <div class="card-body">
        <?php
        $query = "SELECT id, title, content, created_at FROM announcements ORDER BY created_at DESC";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo '<div class="mb-3 p-3 border rounded bg-light">';
                echo '<h6 class="fw-bold text-primary">' . htmlspecialchars($row['title']) . '</h6>';
                echo '<p>' . htmlspecialchars($row['content']) . '</p>';
                echo '<small class="text-muted">Posted on ' . htmlspecialchars($row['created_at']) . '</small>';
                echo '</div>';
            }
        } else {
            echo '<p class="text-muted">No announcements available.</p>';
        }
        ?>
      </div>
    </div>
  </section>

<!-- Enrollment Section -->
<section id="enrollment" class="section my-4">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Enrollment</h5>
    </div>
    <div class="card-body">
      <?php
      // Fetch pre_reg form linked to this student
      $sql_pre = "SELECT pre_registration.* 
                  FROM pre_registration 
                  INNER JOIN users ON pre_registration.id = users.pre_reg_id
                  WHERE users.id = ?";
      $stmt_pre = $conn->prepare($sql_pre);
      $stmt_pre->bind_param("i", $user_id);
      $stmt_pre->execute();
      $result_pre = $stmt_pre->get_result();
      $pre = $result_pre->fetch_assoc();
      ?>

      <?php if ($pre): ?>
        <form id="enrollmentForm"  method="POST" enctype="multipart/form-data">
    <input type="hidden" name="pre_reg_id" value="<?= htmlspecialchars($pre['id']) ?>">

       <!-- Student's Information -->
<fieldset class="mb-3 border p-3 rounded">
  <legend class="float-none w-auto px-2">Student's Information</legend>

  <div class="mb-3">
    <label class="form-label">Student Type *</label>
    <select name="student_type" id="student_type" class="form-select" required readonly>
        <option value="">--Select--</option>
        <option value="New" <?= $pre['student_type'] === 'New' ? 'selected' : '' ?>>New</option>
        <option value="Old" <?= $pre['student_type'] === 'Old' ? 'selected' : '' ?>>Old</option>
    </select>
  </div>

  <div class="mb-3">
    <label class="form-label">Full Name *</label>
    <div class="row g-2">
      <div class="col-md-4">
        <input type="text" name="last_name" placeholder="Family Name" 
               value="<?= htmlspecialchars($pre['last_name']) ?>" class="form-control" required>
      </div>
      <div class="col-md-4">
        <input type="text" name="first_name" placeholder="First Name" 
               value="<?= htmlspecialchars($pre['first_name']) ?>" class="form-control" required>
      </div>
      <div class="col-md-4">
        <input type="text" name="middle_name" placeholder="Middle Name" 
               value="<?= htmlspecialchars($pre['middle_name']) ?>" class="form-control">
      </div>
    </div>
  </div>

  <div class="mb-3">
    <label class="form-label">Birthdate *</label>
    <input type="date" name="birthdate" value="<?= htmlspecialchars($pre['birthdate']) ?>" class="form-control" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Birthplace *</label>
    <input type="text" name="birthplace" value="<?= htmlspecialchars($pre['birthplace']) ?>" class="form-control" required>
  </div>

  <div class="row g-3">
    <div class="col-md-3">
      <label class="form-label">Sex *</label>
      <select name="sex" class="form-select" required>
        <option value="">--Select--</option>
        <option value="Male" <?= $pre['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
        <option value="Female" <?= $pre['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Age *</label>
      <input type="number" name="age" min="1" max="30" value="<?= htmlspecialchars($pre['age']) ?>" class="form-control" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Religion *</label>
      <input type="text" name="religion" value="<?= htmlspecialchars($pre['religion']) ?>" class="form-control" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Nationality *</label>
      <input type="text" name="nationality" value="<?= htmlspecialchars($pre['nationality']) ?>" class="form-control" required>
    </div>
  </div>

  <div class="mb-3 mt-2">
    <label class="form-label">Address *</label>
    <input type="text" name="address" placeholder="Complete Address"
           value="<?= htmlspecialchars($pre['address']) ?>" class="form-control" required>
  </div>
</fieldset>


<!-- Parents Information -->
<fieldset class="mb-3 border p-3 rounded">
  <legend class="float-none w-auto px-2">Parents' Information</legend>

  <div class="row g-2 mb-3">
    <div class="col-md-6">
      <label class="form-label">Father *</label>
      <input type="text" name="father_name" placeholder="Full Name" 
             value="<?= htmlspecialchars($pre['father_name']) ?>" class="form-control" required>
      <input type="text" name="father_occupation" placeholder="Occupation *" 
             value="<?= htmlspecialchars($pre['father_occupation']) ?>" class="form-control mt-2" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Mother *</label>
      <input type="text" name="mother_name" placeholder="Full Name" 
             value="<?= htmlspecialchars($pre['mother_name']) ?>" class="form-control" required>
      <input type="text" name="mother_occupation" placeholder="Occupation *" 
             value="<?= htmlspecialchars($pre['mother_occupation']) ?>" class="form-control mt-2" required>
    </div>
  </div>
</fieldset>


<!-- Guardian Information -->
<fieldset class="mb-3 border p-3 rounded">
  <legend class="float-none w-auto px-2">Guardian Information</legend>

  <input type="text" name="guardian_name" placeholder="Guardian's Name *" 
         value="<?= htmlspecialchars($pre['guardian_name']) ?>" class="form-control mb-2" required>
  
  <input type="text" name="guardian_contact" placeholder="Contact Number *" 
         value="<?= htmlspecialchars($pre['guardian_contact']) ?>" maxlength="11" class="form-control mb-2" required
         pattern="09\d{9}" title="Must be 11 digits starting with 09">

  <input type="email" name="guardian_email" id="guardian_email"
         placeholder="Email Address *" value="<?= htmlspecialchars($pre['guardian_email']) ?>" readonly
         class="form-control mb-2" required
         pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" title="Enter a valid email address">
  <div id="emailError" class="invalid-feedback"></div>
</fieldset>


<!-- Enrollment Information -->
<fieldset class="mb-3 border p-3 rounded">
  <legend class="float-none w-auto px-2">Enrollment Information</legend>

  <div class="mb-3">
    <label class="form-label">Enrolled for *</label>
    <select name="enrolled_for" id="enrolled_for" class="form-select mb-2" required>
      <option value="">--Select--</option>
      <option value="Pre-elem" <?= ($pre['enrolled_for'] ?? '') === 'Pre-elem' ? 'selected' : '' ?>>Pre-Elem</option>
      <option value="Grade" <?= ($pre['enrolled_for'] ?? '') === 'Grade' ? 'selected' : '' ?>>Grade Level</option>
    </select>

    <!-- Dynamic Grade/Level Dropdown -->
    <select name="grade_level" id="grade_level" class="form-select" required>
      <option value="">--Select Level--</option>

      <!-- Pre-elem options (data-group="Pre-elem") -->
      <option value="Pre-Kinder" data-group="Pre-elem" <?= ($pre['grade_level'] ?? '') === 'Pre-Kinder' ? 'selected' : '' ?>>Pre-Kinder</option>
      <option value="Kinder" data-group="Pre-elem" <?= ($pre['grade_level'] ?? '') === 'Kinder' ? 'selected' : '' ?>>Kinder</option>
      
      <!-- Grade level options (data-group="Grade") -->
      <option value="Grade-1" data-group="Grade" <?= ($pre['grade_level'] ?? '') === 'Grade-1' ? 'selected' : '' ?>>Grade 1</option>
      <option value="Grade-2" data-group="Grade" <?= ($pre['grade_level'] ?? '') === 'Grade-2' ? 'selected' : '' ?>>Grade 2</option>
      <option value="Grade-3" data-group="Grade" <?= ($pre['grade_level'] ?? '') === 'Grade-3' ? 'selected' : '' ?>>Grade 3</option>
      <option value="Grade-4" data-group="Grade" <?= ($pre['grade_level'] ?? '') === 'Grade-4' ? 'selected' : '' ?>>Grade 4</option>
      <option value="Grade-5" data-group="Grade" <?= ($pre['grade_level'] ?? '') === 'Grade-5' ? 'selected' : '' ?>>Grade 5</option>
      <option value="Grade-6" data-group="Grade" <?= ($pre['grade_level'] ?? '') === 'Grade-6' ? 'selected' : '' ?>>Grade 6</option>
    </select>
  </div>
</fieldset>



     <!-- Documents Section (UNCHANGED EXCEPT REMOVED GOOD MORAL) -->
<fieldset class="mb-3 border p-3 rounded">
  <legend class="float-none w-auto px-2">Documents Submitted</legend>

  <?php
  $existing_docs = [];
  if (!empty($pre['docs_submitted']) && !empty($pre['docs_files'])) {
      $docs = explode(",", $pre['docs_submitted']);
      $files = explode(",", $pre['docs_files']);
      foreach ($docs as $index => $doc) {
          $doc = trim($doc);
          $file = isset($files[$index]) ? trim($files[$index]) : '';
          if ($doc !== '' && $file !== '') $existing_docs[$doc] = $file;
      }
  }
  ?>

  <?php if (!empty($existing_docs)): ?>
      <ul class="list-group mb-3">
          <?php foreach ($existing_docs as $doc => $file):
              $safeDoc  = htmlspecialchars($doc);
              $safeFile = urlencode($file);
          ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                  <span><strong><?= $safeDoc ?></strong></span>
                  <span>
                      <a href="/Thesisbago/EDUGATEEE/prereg/view_file.php?file=<?= $safeFile ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                          <i class="bi bi-eye"></i> View
                      </a>
                      <a href="/Thesisbago/EDUGATEEE/prereg/view_file.php?file=<?= $safeFile ?>&download=1" class="btn btn-sm btn-outline-success">
                          <i class="bi bi-download"></i> Download
                      </a>
                  </span>
              </li>
          <?php endforeach; ?>
      </ul>
  <?php else: ?>
      <p class="text-muted">⚠️ No documents uploaded yet.</p>
  <?php endif; ?>

  <?php
  // Removed "Good Moral Certificate"
  $all_docs = ["Birth Certificate", "Baptismal Certificate", "Form 138", "Form 137 (if transferee)"];
  foreach ($all_docs as $i => $doc_name):
      $checked = isset($existing_docs[$doc_name]) ? 'checked' : '';
  ?>
      <div class="form-check">
          <input class="form-check-input" type="checkbox" name="docs[]" value="<?= htmlspecialchars($doc_name) ?>" id="doc<?= $i+1 ?>" <?= $checked ?>>
          <label class="form-check-label" for="doc<?= $i+1 ?>"><?= htmlspecialchars($doc_name) ?></label>
      </div>
  <?php endforeach; ?>

  <div class="mb-3 mt-2">
      <label for="docs_files" class="form-label">Upload Additional / Replacement Documents (PDF, DOC/DOCX, Images)</label>
      <input type="file" name="docs_files[]" id="docs_files" class="form-control" multiple accept=".pdf,.doc,.docx,image/*">
      <div class="form-text">Select multiple files by holding Ctrl (Windows) or Cmd (Mac).</div>
  </div>
</fieldset>

<button type="submit" class="btn btn-primary">Submit Enrollment Application</button>
 </form>
      <?php else: ?>
        <p class="text-muted">⚠️ No pre-registration record found. Please contact admin.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center">
      <div class="modal-header">
        <h5 class="modal-title" id="messageModalLabel">Enrollment Status</h5>
        
      </div>
      <div class="modal-body" id="modalMessage">
        <!-- PHP or JS will inject message here -->
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal" onclick="location.reload();">OK</button>
      </div>
    </div>
  </div>
</div>

<!-- ===================== 💳 BILLING SECTION ===================== -->
<section id="balance" class="section">
  <div class="container py-4">
    <h3 class="fw-bold mb-4"><i class="bi bi-wallet2 me-2"></i>Billing & Payment</h3>

   <?php
include '../db/connection.php';
include_once 'billings_function.php';

// ✅ Get current logged in user
$user_id = $_SESSION['user_id'] ?? 0;

// ✅ Get pre_reg_id of the logged-in user
$userRes = $conn->query("SELECT pre_reg_id FROM users WHERE id = $user_id");
$user = $userRes->fetch_assoc();

if ($user) {
  $pre_reg_id = intval($user['pre_reg_id']);

  // ✅ Get latest enrollment (latest = highest id or latest school year)
  $enrollmentRes = $conn->query("
      SELECT * FROM enrollment 
      WHERE pre_reg_id = $pre_reg_id 
      ORDER BY id DESC 
      LIMIT 1
  ");
  $enrollment = $enrollmentRes->fetch_assoc();
} else {
  $enrollment = null;
}

// ✅ Show billing only if assessed, paid, or enrolled
$showBilling = in_array($enrollment['status'] ?? '', ['Assessed', 'Paid', 'Enrolled']);

if ($showBilling):
  // ✅ Fetch existing billing record
  $billingRes = $conn->query("SELECT * FROM billings WHERE user_id = $user_id LIMIT 1");
  $billing = $billingRes->fetch_assoc();

  if ($billing):
    // ✅ Auto-update billing grade_level if different from enrollment
    if (!empty($enrollment['grade_level']) && $billing['grade_level'] !== $enrollment['grade_level']) {
        $newLevel = $conn->real_escape_string($enrollment['grade_level']);
        $conn->query("UPDATE billings SET grade_level = '$newLevel' WHERE id = " . intval($billing['id']));
        $billing['grade_level'] = $newLevel; // update in-memory value
    }

    // ✅ Default payment mode = Cash
    if (empty($billing['payment_mode'])) {
      $billing['payment_mode'] = 'Cash';
      $conn->query("UPDATE billings SET payment_mode='Cash' WHERE id=" . intval($billing['id']));
    }

    // ✅ Fetch dynamic schedule
    $dynamicSchedule = getDynamicPaymentSchedule($conn, $billing['grade_level'], $billing['payment_mode']);
 ?>

    <!-- ✅ Billing Container -->
    <div id="billing-container">
      <div class="card mb-4 shadow-sm border-0 rounded-4">
        <div class="card-body">
          <div class="row g-4">

            <!-- LEFT COLUMN -->
            <div class="col-lg-7">
              <h5 class="card-title text-primary fw-bold mb-3">
                Billing Code: <?= htmlspecialchars($billing['billing_code']) ?>
              </h5>
              <p><strong>Grade Level:</strong> <?= htmlspecialchars($billing['grade_level']) ?></p>

              <!-- Payment Mode -->
              <div class="d-flex align-items-center mb-3">
                <label class="me-2 fw-bold">Payment Mode:</label>
                <select class="form-select w-auto me-2" id="paymentModeSelect" data-billing-id="<?= $billing['id'] ?>">
                  <option value="Cash" <?= $billing['payment_mode'] === 'Cash' ? 'selected' : '' ?>>Cash</option>
                  <option value="Quarterly" <?= $billing['payment_mode'] === 'Quarterly' ? 'selected' : '' ?>>Quarterly</option>
                  <option value="Monthly" <?= $billing['payment_mode'] === 'Monthly' ? 'selected' : '' ?>>Monthly</option>
                </select>
                <button type="button" class="btn btn-sm btn-success" id="savePaymentModeBtn">
                  <i class="bi bi-save me-1"></i> Save
                </button>
              </div>

              <!-- Toast -->
              <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999">
                <div id="saveToast" class="toast align-items-center text-bg-success border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
                  <div class="d-flex">
                    <div class="toast-body fw-semibold">✅ Payment mode saved successfully!</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                  </div>
                </div>
              </div>

              <!-- Billing Summary -->
              <div id="billingSummary" class="bg-white rounded-4 p-4 mb-4 shadow-sm border">
                <p class="mb-2"><strong>Total Amount:</strong> ₱<span id="totalAmount"><?= number_format($billing['total_amount'], 2) ?></span></p>
                <p class="mb-2"><strong>Downpayment:</strong> ₱<span id="downpayment"><?= number_format($billing['downpayment'], 2) ?></span></p>
                <p class="mb-2"><strong>Book Fee:</strong> ₱<span id="bookFee"><?= number_format($billing['book_fee'], 2) ?></span></p>
                <p class="mb-2"><strong>Amount Paid:</strong> ₱<span id="amountPaid"><?= number_format($billing['amount_paid'], 2) ?></span></p>
                <p class="mb-3"><strong>Remaining Balance:</strong> ₱<span id="remainingBalance"><?= number_format($billing['balance'], 2) ?></span></p>
                <span id="billingStatus" class="badge 
                  <?= $billing['billing_status'] === 'Paid'
                      ? 'bg-success'
                      : ($billing['billing_status'] === 'Partial' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                  <?= $billing['billing_status'] ?>
                </span>
              </div>

              <!-- Pay Now -->
              <div class="text-end">
                <?php if ($billing['billing_status'] !== 'Paid'): ?>
                  <button class="btn btn-primary px-4" onclick="openPaymentModal()">
                    <i class="bi bi-cash-coin me-1"></i>Pay Now
                  </button>
                <?php else: ?>
                  <button class="btn btn-success px-4" disabled>
                    <i class="bi bi-check-circle me-1"></i>Fully Paid
                  </button>
                <?php endif; ?>
              </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-lg-5">
              <div class="p-4 rounded-4 shadow-sm border bg-light h-100">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-megaphone me-2"></i>Official Payment Channels</h5>
                <div class="d-flex flex-column gap-3">
                  <div class="bg-white rounded-4 p-3 border-start border-4 border-success">
                    <h6 class="fw-bold text-success mb-1"><i class="bi bi-cash-coin me-1"></i>Cash Payment</h6>
                    <p class="small text-muted mb-0">Pay directly at the school cashier.<br>📍 Admin Building<br>🕒 Mon–Fri, 8:00 AM – 4:00 PM</p>
                  </div>
                  <div class="bg-white rounded-4 p-3 border-start border-4 border-info">
                    <h6 class="fw-bold text-info mb-1"><i class="bi bi-phone-vibrate me-1"></i>GCash</h6>
                    <p class="small text-muted mb-0">📱 <strong>0917-123-4567</strong><br>👤 Madre Guiditta Martelli School</p>
                  </div>
                  <div class="bg-white rounded-4 p-3 border-start border-4 border-primary">
                    <h6 class="fw-bold text-primary mb-1"><i class="bi bi-bank me-1"></i>Bank Transfer (BDO)</h6>
                    <p class="small text-muted mb-0">💳 Account No.: <strong>0123-4567-8901</strong><br>👤 Madre Guiditta Martelli School</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Schedule -->
          <div id="paymentScheduleSection" class="card my-4 shadow-sm border-0 rounded-4">
            <div class="card-header bg-info text-white fw-bold rounded-top-4">
              <i class="bi bi-calendar2-range me-2"></i> Payment Schedule (<span id="currentPaymentMode"><?= htmlspecialchars($billing['payment_mode']) ?></span>)
            </div>
            <div class="card-body table-responsive">
              <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                  <tr class="text-center">
                    <th>#</th><th>Description</th><th>Due Date</th><th>Amount Due</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($dynamicSchedule)): ?>
                    <?php foreach ($dynamicSchedule as $i => $sched): ?>
                      <tr class="text-center">
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($sched['description']) ?></td>
                        <td><?= date('M d, Y', strtotime($sched['due_date'])) ?></td>
                        <td>₱<?= number_format($sched['amount_due'], 2) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr><td colspan="4" class="text-center text-muted">No payment schedule found.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    </div>

    <?php else: ?>
      <div class="alert alert-info text-center shadow-sm">
        No billing record found yet. Please wait until your enrollment is assessed.
      </div>
    <?php endif; ?>

    <?php else: ?>
      <div class="alert alert-warning text-center shadow-sm">
        ⚠️ You cannot view your billing yet. Please wait until your enrollment has been assessed by the registrar.
      </div>
    <?php endif; ?>
  </div>
</section>



 <!-- ===================== 💳 PAYMENT MODAL ===================== -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form id="paymentForm" method="POST" enctype="multipart/form-data" action="process_payment.php">

        <!-- Header -->
        <div class="modal-header bg-primary text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="paymentModalLabel">
            <i class="bi bi-credit-card me-2"></i>Submit Payment
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <!-- Body -->
        <div class="modal-body p-4">

          <!-- Hidden Inputs -->
          <input type="hidden" name="billing_id" value="<?= $billing['id'] ?? '' ?>">
          <input type="hidden" name="schedule_id" id="modal_schedule_id">

          <!-- Payment Info -->
          <div class="bg-light rounded-3 p-3 mb-4 border">
            <p class="mb-2"><strong>Description:</strong> <span id="modal_description"><?= htmlspecialchars($billing['payment_mode'] ?: 'Full Payment') ?></span></p>
            <p class="mb-0"><strong>Amount Due:</strong> ₱<span id="modal_amount"><?= number_format($billing['balance'], 2) ?></span></p>
          </div>

          <!-- Payment Amount -->
          <div class="mb-3">
            <label class="form-label fw-bold">Payment Amount</label>
            <input type="number" step="0.01" class="form-control" name="amount" id="payment_amount"
                   placeholder="Enter payment amount" value="0" required>
          </div>

          <!-- Reference Number -->
          <div class="mb-3">
            <label class="form-label fw-bold">Reference Number (optional)</label>
            <input type="text" class="form-control" name="reference_number"
                   placeholder="e.g., GCash Ref No. / Bank TXN ID">
          </div>

          <!-- Proof of Payment -->
          <div class="mb-3">
            <label class="form-label fw-bold">Proof of Payment</label>
            <input type="file" class="form-control" name="proof_of_payment"
                   accept="image/*,application/pdf" required>
            <div class="form-text">Attach a clear photo or PDF of your receipt or transaction slip.</div>
          </div>

          <!-- Remarks -->
          <div class="mb-0">
            <label class="form-label fw-bold">Remarks (optional)</label>
            <textarea class="form-control" name="remarks" rows="2"
                      placeholder="Add any notes for the finance office..."></textarea>
          </div>
        </div>

        <!-- Footer -->
        <div class="modal-footer bg-light border-top rounded-bottom-4">
          <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
            <i class="bi bi-send-check me-2"></i>Submit Payment
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

  <!-- Request Documents -->
  <section id="documents" class="section">
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">📑 Request for Documents</h5>
      </div>
      <div class="card-body">
        <p class="text-muted">You can request certificates and other documents here. Please select the type of document, grade level, and provide any additional details if required.</p>

        <form id="documentRequestForm">
          <div class="mb-3">
            <label for="docType" class="form-label">Document Type</label>
            <select id="docType" name="document_type" class="form-select" required>
              <option value="">-- Select Document --</option>
              <option value="Form 137">Form 137</option>
              <option value="Report Card">Report Card</option>
              <option value="Certificate of Enrollment">Certificate of Enrollment</option>
              <option value="Certificate of Good Moral">Certificate of Good Moral</option>
              <option value="Transcript of Records">Transcript of Records</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="gradeLevel" class="form-label">Grade Level</label>
            <select id="gradeLevel" name="grade_level" class="form-select" required>
              <option value="">-- Select Grade Level --</option>
              <option value="Grade 7">Grade 1</option>
              <option value="Grade 8">Grade 8</option>
              <option value="Grade 9">Grade 9</option>
              <option value="Grade 10">Grade 10</option>
              <option value="Grade 11">Grade 11</option>
              <option value="Grade 12">Grade 12</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="remarks" class="form-label">Remarks (Optional)</label>
            <textarea id="remarks" name="remarks" class="form-control" rows="3" placeholder="Any specific details..."></textarea>
          </div>

          <button type="submit" class="btn btn-primary">
            <i class="bi bi-send"></i> Submit Request
          </button>
        </form>
      </div>
    </div>

    <!-- ✅ Notification -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
      <div id="requestToast" class="toast align-items-center text-white bg-success border-0" role="alert">
        <div class="d-flex">
          <div class="toast-body">
            ✅ Your document request has been submitted successfully!
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>
    </div>

   <!-- Admin Notifications -->
<div class="mt-4">
  <h6 class="fw-bold text-primary">📢 Notifications</h6>
  <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
    <table class="table table-sm table-striped table-bordered align-middle mb-0">
      <thead class="table-light sticky-top">
        <tr>
          <th>#</th>
          <th>Message</th>
          <th>Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="adminNotifications">
        <?php
        // ✅ Filter only document notifications
        $documentNotifications = array_filter($notifications, function($notif) {
            return $notif['type'] === 'document';
        });
        ?>

        <?php if (!empty($documentNotifications)): ?>
          <?php foreach ($documentNotifications as $index => $notif): ?>
            <tr>
              <td><?= $index + 1 ?></td>
              <td><?= htmlspecialchars($notif['message']) ?></td>
              <td><?= date("M d, Y h:i A", strtotime($notif['created_at'])) ?></td>
              <td>
                <?php if ($notif['status'] === "Unread"): ?>
                  <span class="badge bg-warning text-dark">Unread</span>
                <?php else: ?>
                  <span class="badge bg-success">Read</span>
                <?php endif; ?>
              </td> 
            </tr>
          <?php endforeach; ?>
        <?php else: ?>  
          <tr>
            <td colspan="4" class="text-center">No notifications found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

  </section>

<!-- Profile -->
<section id="profile" class="section">
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="bi bi-gear"></i> Profile Settings</h5>
    </div>
    <div class="card-body">
      <?php
      // Fetch student info
      $sql_profile = "SELECT pre_registration.*, users.password 
                      FROM pre_registration
                      INNER JOIN users ON pre_registration.id = users.pre_reg_id
                      WHERE users.id = ?";
      $stmt_profile = $conn->prepare($sql_profile);
      $stmt_profile->bind_param("i", $user_id);
      $stmt_profile->execute();
      $result_profile = $stmt_profile->get_result();
      $student = $result_profile->fetch_assoc();

      if ($student):
      ?>
      <form id="profileForm">
        
        <!-- ✅ Personal Info (Read-only) -->
        <h6 class="fw-bold text-secondary mt-2">👤 Personal Information</h6>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Last Name</label>
            <input type="text" class="form-control bg-light" 
                   value="<?= htmlspecialchars($student['last_name']) ?>" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">First Name</label>
            <input type="text" class="form-control bg-light" 
                   value="<?= htmlspecialchars($student['first_name']) ?>" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Middle Name</label>
            <input type="text" class="form-control bg-light" 
                   value="<?= htmlspecialchars($student['middle_name']) ?>" readonly>
          </div>

          <div class="col-md-4">
            <label class="form-label">Birthdate</label>
            <input type="text" class="form-control bg-light" 
                   value="<?= htmlspecialchars($student['birthdate']) ?>" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Sex</label>
            <input type="text" class="form-control bg-light" 
                   value="<?= htmlspecialchars($student['sex']) ?>" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Age</label>
            <input type="text" class="form-control bg-light" 
                   value="<?= htmlspecialchars($student['age']) ?>" readonly>
          </div>
        </div>

        <!-- ✅ Account Info (Editable) -->
        <h6 class="fw-bold text-secondary mt-4">🔑 Account Information</h6>
        <div class="row g-3">
          <div class="col-md-4">
  <label class="form-label">Guardian Contact</label>
  <input type="tel" 
         name="guardian_contact" 
         class="form-control" 
         value="<?= htmlspecialchars($student['guardian_contact']) ?>"
         pattern="^09\d{9}$" 
         maxlength="11" 
         minlength="11"
         inputmode="numeric"
         oninput="this.value = this.value.replace(/[^0-9]/g, '')"
         required>
  <div class="form-text text-muted">Must start with <b>09</b> and be 11 digits long.</div>
</div>

          <div class="col-md-4">
            <label class="form-label">Guardian Email</label>
            <input type="email" name="guardian_email" class="form-control" 
                   value="<?= htmlspecialchars($student['guardian_email']) ?>">
          </div>
<div class="col-md-4">
  <label class="form-label">Current Password</label>
  <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
</div>
<div class="col-md-4">
  <label class="form-label">New Password</label>
  <input type="password" name="new_password" class="form-control" placeholder="Enter new password">
</div>
<div class="col-md-4">
  <label class="form-label">Confirm New Password</label>
  <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
</div>


        <!-- Save Button -->
        <div class="mt-4">
          <button type="submit" name="save_changes" class="btn btn-success">
            <i class="bi bi-save"></i> Save Changes
          </button>
        </div>
      </form>
      <?php else: ?>
        <p class="text-muted">⚠️ No profile information found.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Help Section -->
<section id="help" class="section my-4">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="bi bi-question-circle"></i> Help & Support</h5>
    </div>
    <div class="card-body">
      <p class="text-muted">Need assistance? Check the FAQs below or contact us.</p>
      
    <!-- FAQ Example -->
<div class="accordion" id="faqAccordion">
  <div class="accordion-item">
    <h2 class="accordion-header" id="faq1">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1Content">
        How do I change my Password?
      </button>
    </h2>
    <div id="faq1Content" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
      <div class="accordion-body">
        <p>
          Go to the <b>Profile</b> section.<br>
          Enter your <b>Current Password</b>, then your <b>New Password</b> and confirm it.<br>
          Click <b>Save Changes</b>.
        </p>
      </div>
    </div>
  </div>

  <div class="accordion-item">
    <h2 class="accordion-header" id="faq2">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2Content">
        How do I request documents?
      </button>
    </h2>
    <div id="faq2Content" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
      <div class="accordion-body">
        <p>
          Go to the <b>Documents</b> section.<br>
          Select the <b>Document Type</b>, <b>Grade Level</b>, and add any <b>Remarks</b> if needed.<br>
          Click <b>Submit Request</b>.<br>
          Check the <b>Notifications</b> section for updates on your request.
        </p>
      </div>
    </div>
  </div>

  <!-- New FAQ Item -->
<div class="accordion-item border">
  <h2 class="accordion-header" id="faq3">
    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3Content">
      How to enroll?
    </button>
  </h2>
  <div id="faq3Content" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
    <div class="accordion-body">
      <p>
        After proceeding with the <b>Pre-registration Form</b>, go to the <b>Enrollment</b> section.<br>
        There, you will find the <b>Enrollment Form</b> to fill up.<br>
        This serves as another opportunity to:
      </p>
      <ul>
        <li>Upload any missing files</li>
        <li>Make sure the files you will upload are complete, especially for transferees</li>
        <li>Edit your information</li>
        <li>Double-check all entries</li>
      </ul>
      <p>
        Once completed, click the <b>Submit</b> button and wait for a confirmation that your application has been assessed.<br>
        After recieving confirmation through the notifications, you may now proceed to the <b>Balance</b> section to submit payment for enrollment.
      </p>
    </div>
  </div>
</div>

      <!-- Contact Info -->
      <div class="mt-4">
        <h6 class="fw-bold">📞 Contact Support</h6>
        <p>Email: <a href="mailto:support@school.edu">info@mgmschool.edu.ph</a></p>
        <p>Phone: (+63) 912 345 6789</p>
        <p class="text-muted">Support is available from 8 AM - 5 PM, Monday to Friday.</p>
      </div>
    </div>
  </div>
</section>

<!-- Notification Modal -->
<div class="modal fade" id="notifModal" tabindex="-1" aria-labelledby="notifModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="notifModalLabel">Notification</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="notifModalBody">
        <!-- Message will be inserted here -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

</main>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="student_dashboard.js"></script>
</body>
</html>
