<?php
include '../db/connection.php';

$sql = "SELECT dr.id, dr.request_code, u.name AS fullname, 
               dr.grade_level, dr.document_type, dr.date_requested, 
               dr.status, dr.student_reason, dr.admin_remarks
        FROM document_requests dr
        JOIN users u ON dr.user_id = u.id
        ORDER BY dr.date_requested DESC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0):
    while ($row = $result->fetch_assoc()): ?>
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

            <!-- Remarks -->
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

            <!-- Actions -->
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
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-send"></i> Update
                    </button>
                </form>
            </td>
        </tr>
    <?php endwhile;
else: ?>
    <tr><td colspan="8" class="text-center">No document requests found.</td></tr>
<?php endif; ?>