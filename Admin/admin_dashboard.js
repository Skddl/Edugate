document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.getElementById('sidebar');
  const links = sidebar.querySelectorAll('a[data-section]');
  const sections = document.querySelectorAll('.section');
  const toggleBtn = document.getElementById('toggleBtn');

  function showSection(id) {
    sections.forEach(s => s.classList.toggle('active', s.id === id));
  }

  links.forEach(link => {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      const id = this.getAttribute('data-section');
      if (!id) return;

      showSection(id);
      links.forEach(l => l.classList.remove('active'));
      this.classList.add('active');

      if (window.innerWidth <= 800) {
        sidebar.classList.remove('active');
      }

      // 🔹 Load pre-registrations when prereg section is clicked
      if (id === "prereg") loadPreRegs();
    });
  });

  toggleBtn.addEventListener('click', function () {
    if (window.innerWidth > 800) {
      sidebar.classList.toggle('closed');
    } else {
      sidebar.classList.toggle('active');
    }
  });

  if (links.length) {
    const first = links[0].getAttribute('data-section');
    showSection(first);
    links[0].classList.add('active');

    // 🔹 Initial load if first section is prereg
    if (first === "prereg") loadPreRegs();
  }

  document.addEventListener('click', (e) => {
    const isClickInside = sidebar.contains(e.target) || toggleBtn.contains(e.target);
    if (!isClickInside && window.innerWidth <= 800) {
      sidebar.classList.remove('active');
    }
  });

  // -------------------------------
  // PRE-REGISTRATION SECTION
  // -------------------------------
  const preregSection = document.getElementById("prereg");
  const viewModal = new bootstrap.Modal(document.getElementById("viewModal"));
  const modalContent = document.getElementById("modalContent");

 function loadPreRegs(status = "pending") {
  if (!preregSection) return;
  fetch(`../EDUGATEEE/prereg/fetch_prereg.php?status=${status}`)
    .then(res => res.text())
    .then(html => {
      preregSection.querySelector(".card-body").innerHTML = html;
      attachTableButtons();
    })
    .catch(err => console.error("Error loading pre-regs:", err));
}

// Handle filter clicks
document.querySelectorAll(".filter-btn").forEach(btn => {
  btn.addEventListener("click", () => {
    document.querySelectorAll(".filter-btn").forEach(b => b.classList.remove("active"));
    btn.classList.add("active");
    const status = btn.dataset.status;
    loadPreRegs(status);
  });
});

// Initial load
loadPreRegs("pending");


function attachTableButtons() {
  // View
  document.querySelectorAll(".view-btn").forEach(btn => {
    btn.addEventListener("click", () => {
      const id = btn.dataset.id;
      modalContent.innerHTML = '<p class="text-center text-muted">Loading...</p>';
      fetch(`../EDUGATEEE/prereg/view_prereg.php?id=${id}`)
        .then(res => res.text())
        .then(html => {
          modalContent.innerHTML = html;
          viewModal.show();
        });
    });
  });

  // Approve
  document.querySelectorAll(".approve-btn").forEach(btn => {
    btn.addEventListener("click", () => handleAction(btn, "approve"));
  });

  // Deny
  document.querySelectorAll(".deny-btn").forEach(btn => {
    btn.addEventListener("click", () => handleAction(btn, "deny"));
  });

  // Delete
  document.querySelectorAll(".delete-btn").forEach(btn => {
    btn.addEventListener("click", () => handleAction(btn, "delete"));
  });
}

function handleAction(button, action) {
  const id = button.dataset.id;
  if (!id) {
    console.error("No data-id found for button:", button);
    return;
  }

  // Confirmation message
  let confirmMsg = "";
  switch (action) {
    case "approve":
      confirmMsg = "Approve this pre-registration?";
      break;
    case "deny":
      confirmMsg = "Deny this pre-registration?";
      break;
    case "delete":
      confirmMsg = "⚠️ Permanently delete this record? This cannot be undone!";
      break;
    default:
      console.error("Unknown action:", action);
      return;
  }

  if (!confirm(confirmMsg)) return;

  // ✅ Adjust path if necessary (depends on your file structure)
  fetch("../EDUGATEEE/prereg/process_prereg.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `action=${encodeURIComponent(action)}&id=${encodeURIComponent(id)}`
  })
    .then(async (res) => {
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const text = await res.text();
      console.log("Server response:", text);
      try {
        return JSON.parse(text);
      } catch (err) {
        throw new Error("Invalid JSON: " + text);
      }
    })
    .then((data) => {
      if (!data) return;

      const alertType =
        data.status === 1
          ? (action === "approve" ? "success" : action === "deny" ? "danger" : "dark")
          : "warning";

      const alertDiv = document.createElement("div");
      alertDiv.className = `alert alert-${alertType} alert-dismissible fade show mt-2`;
      alertDiv.innerHTML = `
        ${data.message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      `;
      document.querySelector("main").prepend(alertDiv);

      // ✅ Remove the table row only if delete succeeded
      if (data.status === 1) {
        const row = button.closest("tr");
        if (row) row.remove();
      }
    })
    .catch((err) => {
      console.error("Error in handleAction:", err);
      alert("An error occurred while processing your request. Check the console for details.");
    });
}


  // -------------------------------
  // ANNOUNCEMENT AJAX SUBMISSION
  // -------------------------------
  const announcementForm = document.getElementById('announcementForm');
  if (announcementForm) {
    announcementForm.addEventListener('submit', function(e) {
      e.preventDefault();

      const formData = new FormData(announcementForm);
      formData.append("action", "create");

      fetch('../Admin_Handler/announcement_handler.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.text())
      .then(data => {
        announcementForm.reset();

        const modalEl = document.getElementById('addAnnouncementModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        modal.hide();

        const announcementList = document.getElementById('announcementList');
        announcementList.insertAdjacentHTML('afterbegin', data);
      })
      .catch(err => console.error("Error submitting announcement:", err));
    });
  }

  // -------------------------------
  // ANNOUNCEMENT ACTIONS (Edit/Delete)
  // -------------------------------
  const announcementList = document.getElementById('announcementList');
  if (announcementList) {
    announcementList.addEventListener('click', function(e) {
      const target = e.target;

      // DELETE
      if (target.classList.contains('delete-btn')) {
        const id = target.dataset.id;
        if (!confirm("Are you sure you want to delete this announcement?")) return;

        const formData = new FormData();
        formData.append("action", "delete");
        formData.append("id", id);

        fetch('../Admin_Handler/announcement_handler.php', {
          method: 'POST',
          body: formData
        })
        .then(res => res.text())
        .then(data => {
          if (data.trim() === "success") {
            document.getElementById("announcement-" + id).remove();
          }
        })
        .catch(err => console.error("Delete error:", err));
      }

      // EDIT
      if (target.classList.contains('edit-btn')) {
        const id = target.dataset.id;
        const card = document.getElementById("announcement-" + id);

        const currentTitle = card.querySelector('.card-title').textContent;
        const currentContent = card.querySelector('.card-text').textContent;

        const newTitle = prompt("Edit Title:", currentTitle);
        const newContent = prompt("Edit Content:", currentContent);

        if (newTitle !== null && newContent !== null) {
          const formData = new FormData();
          formData.append("action", "edit");
          formData.append("id", id);
          formData.append("title", newTitle);
          formData.append("content", newContent);

          fetch('../Admin_Handler/announcement_handler.php', {
            method: 'POST',
            body: formData
          })
          .then(res => res.text())
          .then(data => {
            if (data.trim() === "success") {
              card.querySelector('.card-title').textContent = newTitle;
              card.querySelector('.card-text').textContent = newContent;
            }
          })
          .catch(err => console.error("Edit error:", err));
        }
      }
    });
  }

  // -------------------------------
  // DOCUMENT REQUEST TABLE REFRESH
  // -------------------------------
  const refreshBtn = document.getElementById('refreshDocuments');
  const documentsTableBody = document.querySelector('#documents tbody');

  function bindRemarksLinks() {
    document.querySelectorAll(".view-remarks").forEach(link => {
      link.addEventListener("click", function(e) {
        e.preventDefault();
        const remarks = this.getAttribute("data-remarks");
        document.getElementById("remarksContent").textContent = remarks;
        new bootstrap.Modal(document.getElementById("remarksModal")).show();
      });
    });
  }

  if (refreshBtn && documentsTableBody) {
    refreshBtn.addEventListener('click', function () {
      fetch('../Admin_Handler/fetch_document_requests.php')
        .then(res => res.text())
        .then(data => {
          documentsTableBody.innerHTML = data;
          bindRemarksLinks(); 
        })
        .catch(err => console.error(err));
    });
  }

  // -------------------------------
  // DOCUMENT REQUEST STATUS UPDATE AJAX
  // -------------------------------
  const documentsTable = document.querySelector('.table-responsive tbody');

  if (documentsTable) {
    documentsTable.addEventListener('submit', function(e) {
      const form = e.target.closest('.update-status-form');
      if (!form) return; 
      e.preventDefault();

      const formData = new FormData(form);
      formData.append("update_status", 1); 

      fetch('../Admin_Handler/submit_document_request.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.text())
      .then(data => {
        const tr = form.closest('tr');
        const statusCell = tr.querySelector('td:nth-child(6)'); 
        const remarksCell = tr.querySelector('td:nth-child(7)'); 
        const newStatus = formData.get('new_status');
        const newAdminRemarks = formData.get('remarks');

        // 🔹 Update status badge
        let badgeClass = '';
        switch(newStatus) {
          case "Pending": badgeClass = 'bg-warning text-dark'; break;
          case "Processing": badgeClass = 'bg-info text-dark'; break;
          case "Ready for Pickup": badgeClass = 'bg-primary'; break;
          case "Released": badgeClass = 'bg-success'; break;
          case "Declined": badgeClass = 'bg-danger'; break;
        }
        statusCell.innerHTML = `<span class="badge ${badgeClass}">${newStatus}</span>`;

        // 🔹 Update only the "Admin" remarks
        let updatedRemarksHTML = remarksCell.innerHTML;

        if (newAdminRemarks && newAdminRemarks.trim() !== "") {
          const adminLink = `<strong>Admin:</strong> 
            <a href="#" class="view-remarks" data-remarks="${newAdminRemarks}">
              ${newAdminRemarks.length > 8 ? newAdminRemarks.substring(0,8) + "..." : newAdminRemarks}
            </a>`;
          
          if (updatedRemarksHTML.includes("Admin:")) {
            updatedRemarksHTML = updatedRemarksHTML.replace(/<strong>Admin:[\s\S]*?(<\/a>)/, adminLink);
          } else {
            updatedRemarksHTML += `<br>${adminLink}`;
          }
        }

        remarksCell.innerHTML = updatedRemarksHTML;

        bindRemarksLinks();

        const msg = document.createElement('div');
        msg.className = 'alert alert-success mt-1';
        msg.textContent = "Status updated!";
        tr.querySelector('td:last-child').appendChild(msg);
        setTimeout(() => msg.remove(), 2000);

        form.reset();
      })
      .catch(err => console.error("Error updating status:", err));
    });
  }

  bindRemarksLinks();

  // -------------------------------
  // FACULTY MANAGEMENT (Add/Edit/Delete with AJAX)
  // -------------------------------
  function loadFaculty() {
    fetch("../Faculty_handler/fetch_faculty.php")
      .then(res => res.json())
      .then(data => {
        let tbody = document.querySelector("#faculty tbody");
        tbody.innerHTML = "";
        data.forEach((row, index) => {
          let assignments = row.assignments.map(a =>
            `<span class="badge bg-info">${a.subject} - G${a.grade_level} - ${a.section}</span>`
          ).join(" ");

          tbody.innerHTML += `
            <tr>
              <td>${index+1}</td>
              <td>${row.teacher_name}</td>
              <td>${assignments}</td>
              <td>
                <button class="btn btn-sm btn-warning edit-btn" data-id="${row.id}">Edit</button>
                <button class="btn btn-sm btn-danger delete-btn" data-id="${row.id}">Delete</button>
              </td>
            </tr>
          `;
        });
      });
  }

  loadFaculty();

  const addFacultyForm = document.querySelector("#addFacultyModal form");
  if (addFacultyForm) {
    addFacultyForm.addEventListener("submit", function(e) {
      e.preventDefault();
      let formData = new FormData(this);

      fetch("../Faculty_handler/add_faculty.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === "success") {
          loadFaculty();
          this.reset();
          bootstrap.Modal.getInstance(document.getElementById("addFacultyModal")).hide();
        }
        alert(data.message);
      });
    });
  }

  document.querySelector("#faculty").addEventListener("click", function(e) {
    if (e.target.classList.contains("delete-btn")) {
      let id = e.target.dataset.id;
      if (confirm("Delete this faculty?")) {
        fetch("../Faculty_handler/delete_faculty.php", {
          method: "POST",
          headers: {"Content-Type": "application/x-www-form-urlencoded"},
          body: "faculty_id=" + id
        })
        .then(res => res.json())
        .then(data => {
          alert(data.message);
          loadFaculty();
        });
      }
    }
  });

  document.querySelector("#faculty").addEventListener("click", function(e) {
    if (e.target.classList.contains("edit-btn")) {
      let id = e.target.dataset.id;

      fetch("../Faculty_handler/fetch_faculty.php")
      .then(res => res.json())
      .then(data => {
        let faculty = data.find(f => f.id == id);
        if (!faculty) return;

        document.querySelector("#editFacultyId").value = faculty.id;
        document.querySelector("#editTeacherName").value = faculty.teacher_name;

        let wrapper = document.querySelector("#editAssignmentsWrapper");
        wrapper.innerHTML = "";
        faculty.assignments.forEach(a => {
          wrapper.innerHTML += `
            <div class="row g-2 assignment-item mb-2">
              <div class="col-md-4">
                <input type="text" class="form-control" name="subject[]" value="${a.subject}" required>
              </div>
              <div class="col-md-3">
                <input type="number" class="form-control" name="grade_level[]" value="${a.grade_level}" min="1" max="12" required>
              </div>
              <div class="col-md-3">
                <input type="text" class="form-control" name="section[]" value="${a.section}" required>
              </div>
              <div class="col-md-2 d-grid">
                <button type="button" class="btn btn-danger remove-assignment">
                  <i class="bi bi-x-circle"></i>
                </button>
              </div>
            </div>
          `;
        });

        new bootstrap.Modal(document.getElementById("editFacultyModal")).show();
      });
    }
  });

  const editFacultyForm = document.querySelector("#editFacultyModal form");
  if (editFacultyForm) {
    editFacultyForm.addEventListener("submit", function(e) {
      e.preventDefault();
      let formData = new FormData(this);

      fetch("../Faculty_handler/edit_faculty.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === "success") {
          loadFaculty();
          bootstrap.Modal.getInstance(document.getElementById("editFacultyModal")).hide();
        }
        alert(data.message);
      });
    });
  }

  const editAddAssignmentBtn = document.getElementById("editAddAssignmentBtn");
  if (editAddAssignmentBtn) {
    editAddAssignmentBtn.addEventListener("click", function() {
      document.querySelector("#editAssignmentsWrapper").innerHTML += `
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
      `;
    });
  }

  document.addEventListener("click", function(e) {
    if (e.target.closest(".remove-assignment")) {
      e.target.closest(".assignment-item").remove();
    }
  });

// -------------------------------
// ENROLLMENT STATUS UPDATE (SweetAlert2)
// -------------------------------
document.querySelectorAll('.update-enrollment-form').forEach(form => {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(form);

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: formData
      });
      const result = await response.json();

      if (result.success) {
        // ✅ Show centered SweetAlert notification
        Swal.fire({
          icon: 'success',
          title: 'Success!',
          text: result.message,
          showConfirmButton: false,
          timer: 2000,
          timerProgressBar: true,
          position: 'center'
        });

        // Close modal (if open)
        const modalEl = form.closest('.modal');
        if (modalEl) {
          const modal = bootstrap.Modal.getInstance(modalEl);
          modal.hide();
        }

        // Refresh table or page after 2s
        setTimeout(() => {
          location.reload();
        }, 2000);
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Error!',
          text: result.message || 'Something went wrong.'
        });
      }
    } catch (error) {
      Swal.fire({
        icon: 'error',
        title: 'Error!',
        text: 'Failed to update enrollment.'
      });
      console.error(error);
    }
  });
});

  
  // Initial load
  loadBillings();

  // Event listeners
  document.getElementById("filterStatus").addEventListener("change", loadBillings);
  document.getElementById("searchInput").addEventListener("input", loadBillings);
  document.getElementById("adjustPaymentForm").addEventListener("submit", submitAdjustPayment);
});


// ✅ Toast / Alert
function showAlert(message, type = "success") {
  const alertBox = document.createElement("div");
  alertBox.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3 shadow-lg`;
  alertBox.style.zIndex = "2000";
  alertBox.innerHTML = `
    <strong>${type === "success" ? "✅ Success!" : "⚠️ Notice:"}</strong> ${message}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
  document.body.appendChild(alertBox);
  setTimeout(() => alertBox.remove(), 3000);
}


// 🧾 Load Billings
function loadBillings() {
  const status = document.getElementById("filterStatus").value;
  const search = document.getElementById("searchInput").value;

  fetch("billings_backend.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ action: "loadBillings", status, search }),
  })
    .then(res => res.text())
    .then(html => {
      document.getElementById("billingTableContainer").innerHTML = html;
    })
    .catch(() => {
      document.getElementById("billingTableContainer").innerHTML =
        "<div class='text-center text-danger py-5'>⚠️ Failed to load billing data.</div>";
    });
}

// 📄 View Billing Details
function viewBillingDetails(id) {
  // keep current billing id so we can reload after save
  window.currentBillingId = id;

  fetch("billings_backend.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ action: "viewBilling", id }),
  })
    .then(res => res.text())
    .then(html => {
      const modalBody = document.getElementById("billingDetailsBody");
      if (!modalBody) return showAlert("Missing billing modal container.", "danger");

      modalBody.innerHTML = html;

      // If the edit modal was injected inside the billing modal, move it to document.body
      const editModal = document.getElementById('editPaymentModal');
      if (editModal && editModal.parentElement !== document.body) {
        document.body.appendChild(editModal);
      }

      // Ensure edit modal dialog uses a larger width for better UX
      const dialog = editModal?.querySelector('.modal-dialog');
      if (dialog && !dialog.classList.contains('modal-lg')) {
        dialog.classList.add('modal-lg');
      }

      new bootstrap.Modal(document.getElementById("billingDetailsModal")).show();
    })
    .catch(() => showAlert("Failed to load billing details.", "danger"));
}

// ===== 🎯 Open Edit Modal (vanilla delegated handler) =====
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.editPaymentBtn');
  if (!btn) return;

  const id = btn.dataset.id;
  const amount = btn.dataset.amount ?? '';
  const date = btn.dataset.date ?? '';

  if (!id) {
    console.error('Missing payment ID in button');
    alert('Error: Missing payment data.');
    return;
  }

  const inpId = document.getElementById('editPaymentId');
  const inpAmount = document.getElementById('editPaymentAmount');
  const inpDate = document.getElementById('editPaymentDate');
  if (inpId) inpId.value = id;
  if (inpAmount) inpAmount.value = amount;
  if (inpDate) inpDate.value = date;

  const modalEl = document.getElementById('editPaymentModal');
  if (!modalEl) {
    alert('Edit payment modal not found in DOM. Ensure viewBilling returns the modal markup with IDs: editPaymentModal, editPaymentId, editPaymentAmount, editPaymentDate.');
    return;
  }

  // target the visible billing details modal (if present)
  const billingModal = document.getElementById('billingDetailsModal');

  // handlers to add/remove blur
  const addBlur = () => billingModal?.querySelector('.modal-content')?.classList.add('modal-blur');
  const removeBlur = () => billingModal?.querySelector('.modal-content')?.classList.remove('modal-blur');

  // attach listeners only once to avoid duplicates
  if (!modalEl.__blurHandlersAttached) {
    modalEl.addEventListener('shown.bs.modal', addBlur);
    modalEl.addEventListener('hidden.bs.modal', removeBlur);
    modalEl.__blurHandlersAttached = true;
  }

  // show edit modal
  const modalInstance = new bootstrap.Modal(modalEl);
  modalInstance.show();
});

// ===== 💾 Save Payment Changes (fetch to billings_actions.php) =====
document.addEventListener('click', function (e) {
  const saveBtn = e.target.closest('#savePaymentChangesBtn');
  if (!saveBtn) return;

  const pid = document.getElementById('editPaymentId')?.value;
  const amount = document.getElementById('editPaymentAmount')?.value;
  const date = document.getElementById('editPaymentDate')?.value;

  if (!amount || !date) {
    alert('Please fill in all fields.');
    return;
  }

  fetch('billings_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      action: 'updatePayment',
      payment_id: pid,
      amount: amount,
      payment_date: date
    })
  })
  .then(res => res.json())
  .then(res => {
    showAlert(res.message, res.success ? 'success' : 'danger');
    if (res.success) {
      const modalEl = document.getElementById('editPaymentModal');
      const inst = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
      inst.hide();

      if (window.currentBillingId) viewBillingDetails(window.currentBillingId);
      else loadBillings();
    }
  })
  .catch(err => {
    console.error('Update Error:', err);
    showAlert('Unexpected error updating payment.', 'danger');
  });
});



// 💸 Open Adjust / Partial Payment Modal
function adjustBilling(id) {
  fetch("billings_backend.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ action: "getBillingInfo", id }),
  })
    .then(res => res.json())
    .then(data => {
      if (!data.success) return showAlert(data.message, "danger");

      document.getElementById("adjustBillingId").value = id;
      document.getElementById("adjustTotal").textContent = parseFloat(data.total_amount).toLocaleString(undefined, { minimumFractionDigits: 2 });
      document.getElementById("adjustPaid").textContent = parseFloat(data.amount_paid).toLocaleString(undefined, { minimumFractionDigits: 2 });
      document.getElementById("adjustBalance").textContent = parseFloat(data.balance).toLocaleString(undefined, { minimumFractionDigits: 2 });
      document.getElementById("adjustAmount").value = "";

      new bootstrap.Modal(document.getElementById("adjustPaymentModal")).show();
    })
    .catch(() => showAlert("⚠️ Error fetching billing data.", "danger"));
}


// 💾 Submit Payment Adjustment
function submitAdjustPayment(e) {
  e.preventDefault();

  const id = document.getElementById("adjustBillingId").value;
  const type = document.getElementById("adjustType").value;
  const amount = parseFloat(document.getElementById("adjustAmount").value);

  if (isNaN(amount) || amount <= 0) return showAlert("Enter a valid amount!", "danger");

  fetch("billings_actions.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ action: "adjustPayment", id, type, amount }),
  })
    .then(res => res.json())
    .then(data => {
      showAlert(data.message, data.success ? "success" : "danger");
      loadBillings();
      bootstrap.Modal.getInstance(document.getElementById("adjustPaymentModal")).hide();
    })
    .catch(() => showAlert("⚠️ Adjustment failed.", "danger"));
}


// ✅ Mark as Fully Paid
function payBilling(id) {
  if (!confirm("Mark this billing as fully paid?")) return;

  fetch("billings_actions.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ action: "markPaid", id }),
  })
    .then(res => res.json())
    .then(data => {
      showAlert(data.message, data.success ? "success" : "danger");
      loadBillings();
    });
}


// 🖨️ Print Receipt
function printReceipt(billingId) {
  Swal.fire({
    title: 'Generate Receipt?',
    text: "This will create or open the official receipt for this billing.",
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Proceed'
  }).then((result) => {
    if (!result.isConfirmed) return;

   fetch("billings_actions.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ action: "printReceipt", billing_id: billingId })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      Swal.fire({
        title: "Receipt Ready!",
        text: data.message,
        icon: "success",
        confirmButtonText: "View Receipt"
      }).then(() => {
        window.open(data.file_url, "_blank");
      });
    } else {
      Swal.fire("Error", data.message, "error");
    }
  })
  .catch(() => Swal.fire("Error", "Failed to generate receipt.", "error"));
  });
}

// 📧 Send Receipt via Email
function sendReceipt(billingId) {
  if (!confirm("Send this student's receipt via email and notification?")) return;

  // find invoking button (best-effort)
  const btn = document.querySelector(`[onclick="sendReceipt(${billingId})"]`) || null;
  const originalHTML = btn?.innerHTML;

  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Sending...';
  }

  fetch('billings_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ action: 'sendReceipt', billing_id: billingId })
  })
  .then(res => res.text())
  .then(text => {
    // Try parse JSON, but show raw text in console if not JSON
    try {
      const data = JSON.parse(text);
      showAlert(data.message || 'Completed', data.success ? 'success' : 'danger');
      console.log('sendReceipt response JSON:', data);
    } catch (err) {
      console.error('sendReceipt: response not JSON — raw response below', text);
      showAlert('Unexpected server response. Check console Network/Response for details.', 'danger');
    }
  })
  .catch(err => {
    console.error('Send Receipt Error:', err);
    showAlert('Unexpected error sending receipt.', 'danger');
  })
  .finally(() => {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalHTML;
    }
  });
}









