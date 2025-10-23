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
  }

  document.addEventListener('click', (e) => {
    const isClickInside = sidebar.contains(e.target) || toggleBtn.contains(e.target);
    if (!isClickInside && window.innerWidth <= 800) {
      sidebar.classList.remove('active');
    }
  });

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

      // 🔹 Update only the "Admin" remarks (keep Student remarks intact)
      let updatedRemarksHTML = remarksCell.innerHTML;

      if (newAdminRemarks && newAdminRemarks.trim() !== "") {
        const adminLink = `<strong>Admin:</strong> 
          <a href="#" class="view-remarks" data-remarks="${newAdminRemarks}">
            ${newAdminRemarks.length > 8 ? newAdminRemarks.substring(0,8) + "..." : newAdminRemarks}
          </a>`;
        
        if (updatedRemarksHTML.includes("Admin:")) {
         
          updatedRemarksHTML = updatedRemarksHTML.replace(/<strong>Admin:[\s\S]*?(<\/a>)/, adminLink);
        } else {
          // Append new Admin remark
          updatedRemarksHTML += `<br>${adminLink}`;
        }
      }

      remarksCell.innerHTML = updatedRemarksHTML;

      // Rebind modal links
      bindRemarksLinks();

      // 🔹 Success message
      const msg = document.createElement('div');
      msg.className = 'alert alert-success mt-1';
      msg.textContent = "Status updated!";
      tr.querySelector('td:last-child').appendChild(msg);
      setTimeout(() => msg.remove(), 2000);

      // Reset form
      form.reset();
    })
    .catch(err => console.error("Error updating status:", err));
  });
}

bindRemarksLinks();

});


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

  // Load on page load
  loadFaculty();

  // 🔹 Add Faculty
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

  // 🔹 Delete Faculty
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

  // 🔹 Open Edit Modal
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

  // 🔹 Update Faculty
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

  // 🔹 Add more assignments in Edit Modal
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

  // 🔹 Remove assignment (works in Add + Edit)
  document.addEventListener("click", function(e) {
    if (e.target.closest(".remove-assignment")) {
      e.target.closest(".assignment-item").remove();
    }
  });
