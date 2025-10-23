<?php
include '../db/connection.php';

// 📄 Document Requests Query
$sql = "SELECT dr.id, dr.request_code, u.name AS fullname, dr.document_type, 
               dr.grade_level, dr.status, dr.student_reason, dr.admin_remarks, dr.date_requested
        FROM document_requests dr
        JOIN users u ON dr.user_id = u.id
        ORDER BY dr.date_requested DESC";

$requests = $conn->query($sql);

$result = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="admin_dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

  
   <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <h2>Admin</h2>
    <nav>
     
      <a href="#" data-section="enrollments">👥 Enrollments</a>
      <a href="#" data-section="prereg">📝 Pre-Registrations</a>
      <a href="#" data-section="billings">💳 Billing and Payments</a>
      <a href="#" data-section="documents">📄 Document Requests</a>
      <a href="#" data-section="assign">🏫 Assign Student Sections</a>
      <a href="#" data-section="faculty">👨‍🏫 Manage Faculty</a>
      <a href="#" data-section="managestudents">🧑‍🎓 Student Accounts</a>
      <a href="#" data-section="reports">📊 Reports</a>
      <a href="#" data-section="announcement">📢 Announcements</a>
    </nav>
  </aside>


  <button class="toggle-btn" id="toggleBtn" aria-label="Open menu">☰</button>

  <!-- Main content -->
  <main class="content" id="mainContent">



<!-- Announcement Module -->
<section id="announcement" class="section">
  <div class="card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h3>Announcements</h3>
      <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
        + Post Announcement
      </button>
    </div>
    <p class="text-muted">All announcements will appear here.</p>
    
   <!-- Announcement List -->
<div id="announcementList">
  <?php while($row = $result->fetch_assoc()): ?>
  <div id="announcement-<?= $row['id'] ?>" class="card mb-2">
    <div class="card-body d-flex justify-content-between align-items-start">
      <div>
        <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
        <p class="card-text"><?= htmlspecialchars($row['content']) ?></p>
        <small class="text-muted"><?= $row['created_at'] ?></small>
      </div>
      <div class="d-flex flex-column">
        <button class="btn btn-sm btn-warning mb-1 edit-btn" data-id="<?= $row['id'] ?>">Edit</button>
        <button class="btn btn-sm btn-danger delete-btn" data-id="<?= $row['id'] ?>">Delete</button>
      </div>
    </div>
  </div>
  <?php endwhile; ?>
</div>



<!-- Add Announcement Modal -->
<div class="modal fade" id="addAnnouncementModal" tabindex="-1" aria-labelledby="addAnnouncementLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
     <form id="announcementForm" method="POST" action="../Admin_Handler/announcement_handler.php">
  <input type="hidden" name="action" value="create">

  <div class="modal-header">
    <h5 class="modal-title" id="addAnnouncementLabel">Post New Announcement</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
  </div>
  <div class="modal-body">
    <div class="mb-3">
      <label for="announcementTitle" class="form-label">Title</label>
      <input type="text" name="title" id="announcementTitle" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="announcementContent" class="form-label">Content</label>
      <textarea name="content" id="announcementContent" class="form-control" rows="4" required></textarea>
    </div>
  </div>
  <div class="modal-footer">
    <button type="submit" class="btn btn-primary">Post</button>
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
  </div>
</form>

    </div>
  </div>
</div>
  </section>


<!-- Manage Enrollments -->
<section id="enrollments" class="section my-4">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="bi bi-people"></i> Enrollment Records</h5>
    </div>
    <div class="card-body">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Student Name</th>
            <th>Grade Level</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $result = $conn->query("SELECT * FROM enrollment ORDER BY enrollment_date DESC");
          $i = 1;
          while ($row = $result->fetch_assoc()):
          ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['last_name'] . ", " . $row['first_name']) ?></td>
            <td><?= htmlspecialchars($row['grade_level']) ?></td>
            <td><span class="badge bg-info"><?= htmlspecialchars($row['status']) ?></span></td>
            <td>
              <!-- Button trigger modal -->
              <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#enrollmentModal<?= $row['id'] ?>">
                <i class="bi bi-eye"></i> View
              </button>
            </td>
          </tr>

          <!-- Modal -->
          <div class="modal fade" id="enrollmentModal<?= $row['id'] ?>" tabindex="-1" aria-labelledby="enrollmentModalLabel<?= $row['id'] ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
              <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                  <h5 class="modal-title" id="enrollmentModalLabel<?= $row['id'] ?>">
                    Enrollment Details - <?= htmlspecialchars($row['first_name'] . " " . $row['last_name']) ?>
                  </h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Student Type:</strong> <?= htmlspecialchars($row['student_type']) ?></p>
<p><strong>Full Name:</strong> <?= htmlspecialchars(trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'])) ?></p>
<p><strong>Birthdate:</strong> <?= htmlspecialchars($row['birthdate']) ?></p>
<p><strong>Birthplace:</strong> <?= htmlspecialchars($row['birthplace']) ?></p>
<p><strong>Sex:</strong> <?= htmlspecialchars($row['sex']) ?></p>
<p><strong>Age:</strong> <?= htmlspecialchars($row['age']) ?></p>
<p><strong>Religion:</strong> <?= htmlspecialchars($row['religion']) ?></p>
<p><strong>Nationality:</strong> <?= htmlspecialchars($row['nationality']) ?></p>
<p><strong>Address:</strong> <?= htmlspecialchars($row['address']) ?></p>
<p><strong>Father:</strong> <?= htmlspecialchars($row['father_name']) ?> (<?= htmlspecialchars($row['father_occupation']) ?>)</p>
<p><strong>Mother:</strong> <?= htmlspecialchars($row['mother_name']) ?> (<?= htmlspecialchars($row['mother_occupation']) ?>)</p>
<p><strong>Guardian:</strong> <?= htmlspecialchars($row['guardian_name']) ?> (<?= htmlspecialchars($row['guardian_contact']) ?>, <?= htmlspecialchars($row['guardian_email']) ?>)</p>
<p><strong>Enrolled For:</strong> <?= htmlspecialchars($row['enrolled_for']) ?></p>
<p><strong>Grade Level:</strong> <?= htmlspecialchars($row['grade_level']) ?></p>

                  <p><strong>Documents Submitted:</strong></p>
                  <?php
                  if (!empty($row['docs_submitted']) && !empty($row['docs_files'])):
                      $docs = array_map('trim', explode(",", $row['docs_submitted']));
                      $files = array_map('trim', explode(",", $row['docs_files']));
                      echo '<ul class="list-group">';
                      foreach ($docs as $index => $doc):
                          $file = isset($files[$index]) ? $files[$index] : '';
                  ?>
                      <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><strong><?= htmlspecialchars($doc) ?></strong></span>
                        <?php if (!empty($file)): ?>
                          <span>
                            <a href="/Thesisbago/Admin/view_file_enrollment.php?file=<?= urlencode($file) ?>" target="_blank" class="btn btn-sm btn-outline-primary me-1">
                              <i class="bi bi-eye"></i> View
                            </a>
                            <a href="/Thesisbago/Admin/view_file_enrollment.php?file=<?= urlencode($file) ?>&download=1" class="btn btn-sm btn-outline-success">
                              <i class="bi bi-download"></i> Download
                            </a>
                          </span>
                        <?php else: ?>
                          <span class="text-muted">No file uploaded</span>
                        <?php endif; ?>
                      </li>
                  <?php
                      endforeach;
                      echo '</ul>';
                  else:
                      echo '<p class="text-muted">No documents uploaded.</p>';
                  endif;
                  ?>
                </div>
                
              <div class="modal-footer d-flex justify-content-between align-items-center">
  <form action="update_enrollment.php" method="POST" class="update-enrollment-form d-flex align-items-center gap-2">
  <input type="hidden" name="enrollment_id" value="<?= $row['id'] ?>">

  <select name="status" class="form-select form-select-sm" required>
    <option value="">-- Select Status --</option>
    <option value="For Assessment" <?= $row['status'] == 'For Assessment' ? 'selected' : '' ?>>For Assessment</option>
    <option value="Assessed" <?= $row['status'] == 'Assessed' ? 'selected' : '' ?>>Assessed</option>
    <option value="Paid" <?= $row['status'] == 'Paid' ? 'selected' : '' ?>>Paid</option>
    <option value="Enrolled" <?= $row['status'] == 'Enrolled' ? 'selected' : '' ?>>Enrolled</option>
  </select>

  <button type="submit" class="btn btn-success btn-sm">Update</button>
</form>


  <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
</div>


              </div>
            </div>
          </div>

          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

    <!-- Pre-Registrations Section -->
    <section id="prereg" class="section">
      <h3>Pending Pre-Registrations</h3>

        <!-- Filter -->
  <div class="btn-group mb-3" role="group">
    <button type="button" class="btn btn-outline-primary filter-btn active" data-status="pending">Pending</button>
    <button type="button" class="btn btn-outline-success filter-btn" data-status="approved">Approved</button>
    <button type="button" class="btn btn-outline-danger filter-btn" data-status="denied">Denied</button>
  </div>
  
      <div class="card shadow-sm">
        <div class="card-body">
          <!-- AJAX table will load here -->
          <p class="text-center text-muted">Loading...</p>
        </div>
      </div>
    </section>
 

  <!-- View Modal -->
  <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="viewModalLabel">Pre-Registration Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="modalContent">
          <p class="text-center text-muted">Loading...</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>


<!-- ===================== 💳 BILLING MANAGEMENT ===================== -->
<section id="billings" class="section my-4">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
      <h5 class="mb-0"><i class="bi bi-wallet2 me-2"></i> Billing Management</h5>
      <div class="d-flex align-items-center gap-2">
        <select id="filterStatus" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="Pending">Pending</option>
          <option value="Partial">Partial</option>
          <option value="Paid">Paid</option>
          <option value="Overdue">Overdue</option>
        </select>
        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search student...">
      </div>
    </div>
    <div class="card-body p-0" id="billingTableContainer">
      <div class="text-center text-muted py-5">Loading billing data...</div>
    </div>
  </div>
</section>

<!-- ===================== 💸 PAYMENT ADJUSTMENT MODAL ===================== -->
<div class="modal fade" id="adjustPaymentModal" tabindex="-1" aria-labelledby="adjustPaymentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-warning text-dark rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-calculator me-2"></i> Adjust Payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <form id="adjustPaymentForm">
          <input type="hidden" id="adjustBillingId">

          <!-- Current Status -->
          <div class="bg-light rounded-3 p-3 mb-3 border">
            <p class="mb-1"><strong>Total Amount:</strong> ₱<span id="adjustTotal">0.00</span></p>
            <p class="mb-1"><strong>Amount Paid:</strong> ₱<span id="adjustPaid">0.00</span></p>
            <p class="mb-0"><strong>Remaining Balance:</strong> ₱<span id="adjustBalance">0.00</span></p>
          </div>

          <!-- Adjustment Input -->
          <div class="mb-3">
            <label class="form-label fw-bold">Adjustment Type</label>
            <select id="adjustType" class="form-select">
              <option value="add">➕ Add Payment</option>
              <option value="subtract">➖ Subtract Payment</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Amount</label>
            <input type="number" step="0.01" class="form-control" id="adjustAmount" placeholder="Enter amount..." required>
          </div>

          <div class="text-end">
            <button type="submit" class="btn btn-warning fw-bold">
              <i class="bi bi-save me-1"></i>Apply Adjustment
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- ===================== 📄 BILLING DETAILS MODAL ===================== -->
<div class="modal fade" id="billingDetailsModal" tabindex="-1" aria-labelledby="billingDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-info text-white rounded-top-4">
        <h5 class="modal-title fw-bold" id="billingDetailsModalLabel">
          <i class="bi bi-receipt me-2"></i> Billing Details
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4" id="billingDetailsBody">
        <div class="text-center text-muted py-5">Loading details...</div>
      </div>
    </div>
  </div>
</div>




  <!-- 📄 Document Requests Section -->
<section id="documents" class="section">
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
      <h5 class="mb-0">📄 Document Requests</h5>
    <button class="btn btn-sm btn-light" id="refreshDocuments">
    <i class="bi bi-arrow-repeat"></i> Refresh
    </button>

    </div>
    <div class="card-body">
      <!-- Table -->
      <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
          <thead class="table-primary">
            <tr>
              <th>Tracking ID</th>
              <th>Student Name</th>
              <th>Grade Level</th>
              <th>Document Type</th>
              <th>Date Requested</th>
              <th>Status</th>
              <th>Reason</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($requests && $requests->num_rows > 0):
              while ($row = $requests->fetch_assoc()): ?>
                <tr>
  <td><?= htmlspecialchars($row['request_code']) ?></td>
  <td><?= htmlspecialchars($row['fullname']) ?></td>
  <td><?= htmlspecialchars($row['grade_level']) ?></td>
  <td><?= htmlspecialchars($row['document_type']) ?></td>
  <td><?= date("F j, Y", strtotime($row['date_requested'])) ?></td>
  <td>
    <?php if ($row['status'] == "Pending"): ?>
      <span class="badge bg-warning text-dark">Pending</span>
    <?php elseif ($row['status'] == "Processing"): ?>
      <span class="badge bg-info text-dark">Processing</span>
    <?php elseif ($row['status'] == "Ready for Pickup"): ?>
      <span class="badge bg-primary">Ready for Pickup</span>
    <?php elseif ($row['status'] == "Released"): ?>
      <span class="badge bg-success">Released</span>
    <?php elseif ($row['status'] == "Declined"): ?>
      <span class="badge bg-danger">Declined</span>
    <?php endif; ?>
    </td>
  <td>
  <?php if (!empty($row['student_reason'])): ?>
    <strong>Student:</strong> 
    <a href="#" class="view-remarks" data-remarks="<?= htmlspecialchars($row['student_reason']) ?>">
      <?= htmlspecialchars(mb_strimwidth($row['student_reason'], 0, 5, "...")) ?>
    </a><br>
  <?php endif; ?>

  <?php if (!empty($row['admin_remarks'])): ?>
    <strong>Me:</strong> 
    <a href="#" class="view-remarks" data-remarks="<?= htmlspecialchars($row['admin_remarks']) ?>">
      <?= htmlspecialchars(mb_strimwidth($row['admin_remarks'], 0, 5, "...")) ?>
    </a>
  <?php endif; ?>

  <?php if (empty($row['student_reason']) && empty($row['admin_remarks'])): ?>
    <em>No remarks</em>
  <?php endif; ?>
</td>


  <td>
    <form class="update-status-form d-flex flex-column flex-sm-row gap-2">
      <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
      <select name="new_status" class="form-select form-select-sm" required>
        <option value="">-- Update Status --</option>
        <option value="Processing">Processing</option>
        <option value="Ready for Pickup">Ready for Pickup</option>
        <option value="Released">Released</option>
        <option value="Declined">Declined</option>
      </select>
      <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Remarks (optional)">
      <button type="submit" name="update_status" class="btn btn-sm btn-primary">
        <i class="bi bi-send"></i> Update
      </button>
    </form>
  </td>
</tr>
              <?php endwhile;
            else: ?>
              <tr>
                <td colspan="8" class="text-center">No document requests found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<!-- Remarks Modal (still part of document request section) -->
<div class="modal fade" id="remarksModal" tabindex="-1" aria-labelledby="remarksModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="remarksModalLabel">Reason Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="remarksContent"></div>
    </div>
  </div>
</div>


    <!-- Assign Student Sections -->
    <section id="assign" class="section">
      <div class="card"><h1>Sections</h1><p class="muted"></p></div>
    </section>



 <!-- Manage Faculty -->
<section id="faculty" class="section mt-4">
  <div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Manage Faculty</h5>
      <!-- Add New Faculty Button -->
      <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
        <i class="bi bi-plus-circle"></i> Add Faculty
      </button>
    </div>

    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>#</th>
              <th>Teacher Name</th>
              <th>Assignments</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr>
                 <td colspan="4" class="text-center text-muted">No faculty found</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Add Faculty Modal -->
<div class="modal fade" id="addFacultyModal" tabindex="-1" aria-labelledby="addFacultyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form method="POST" action="add_faculty.php">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addFacultyModalLabel">Add Faculty</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <!-- Teacher Info -->
          <div class="mb-3">
            <label class="form-label">Teacher Name</label>
            <input type="text" class="form-control" name="teacher_name" required>
          </div>

          <!-- Assignment Section -->
          <h6 class="fw-bold">Assignments (Subjects + Grade + Section)</h6>
          <div id="assignmentsWrapper">
            <div class="row g-2 assignment-item mb-2">
              <div class="col-md-4">
                <input type="text" class="form-control" name="subject[]" placeholder="Subject" required>
              </div>
              <div class="col-md-3">
                <input type="number" class="form-control" name="grade_level[]" placeholder="Grade" min="1" max="12" required>
              </div>
              <div class="col-md-3">
                <input type="text" class="form-control" name="section[]" placeholder="Section" required>
              </div>
              <div class="col-md-2 d-grid">
                <button type="button" class="btn btn-danger remove-assignment">
                  <i class="bi bi-x-circle"></i>
                </button>
              </div>
            </div>
          </div>
          <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="addAssignmentBtn">
            <i class="bi bi-plus-circle"></i> Add More
          </button>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Faculty</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Edit Faculty Modal (dynamic) -->
<div class="modal fade" id="editFacultyModal" tabindex="-1" aria-labelledby="editFacultyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form method="POST" action="edit_faculty.php">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editFacultyModalLabel">Edit Faculty</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="faculty_id" id="editFacultyId">
          <div class="mb-3">
            <label class="form-label">Teacher Name</label>
            <input type="text" class="form-control" name="teacher_name" id="editTeacherName" required>
          </div>

          <!-- Assignments (will be filled dynamically) -->
          <h6 class="fw-bold">Assignments (Subjects + Grade + Section)</h6>
          <div id="editAssignmentsWrapper">
            <!-- Assignment items will be added via PHP/JS -->
          </div>
          <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="editAddAssignmentBtn">
            <i class="bi bi-plus-circle"></i> Add More
          </button>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Update Faculty</button>
        </div>
      </div>
    </form>
  </div>
</div>


    <!-- Reports -->
    <section id="reports" class="section">
      <div class="card"><h1>Profile Settings</h1><p class="muted">You can update your profile information here.</p></div>
    </section>
  </main>

  <!-- JS -->
  <script src="admin_dashboard.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

</body>
</html>
