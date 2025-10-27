document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.getElementById('sidebar');
  const links = sidebar.querySelectorAll('a[data-section]');
  const sections = document.querySelectorAll('.section');
  const toggleBtn = document.getElementById('toggleBtn');
  const welcomeOverlay = document.getElementById('welcomeOverlay');
  const welcomeMessage = document.getElementById('welcomeMessage');
  const continueBtn = document.getElementById('continueBtn');
  const breadcrumbCurrent = document.getElementById("breadcrumbCurrent");


  // ===== Welcome overlay =====
  if (welcomeOverlay && welcomeMessage && continueBtn) {
    const fullName = welcomeOverlay.dataset.fullname || "Student";
    welcomeMessage.textContent = `Good day, ${fullName}!`;

    continueBtn.addEventListener('click', function () {
      welcomeOverlay.style.display = 'none';
    });
  }

  // ===== Dynamic Grade/Level Dropdown =====
  const enrolledSelect = document.getElementById('enrolled_for');
  const gradeLevelSelect = document.getElementById('grade_level');

  const preElemOptions = ['Pre-Kinder', 'Kinder'];
  const gradeOptions = ['Grade-1', 'Grade-2', 'Grade-3', 'Grade-4', 'Grade-5', 'Grade-6'];

  if (enrolledSelect && gradeLevelSelect) {
    enrolledSelect.addEventListener('change', () => {
      const selected = enrolledSelect.value;
      gradeLevelSelect.innerHTML = '<option value="">--Select Level--</option>';

      if (selected === 'Pre-elem') {
        preElemOptions.forEach(level => {
          const opt = document.createElement('option');
          opt.value = level;
          opt.textContent = level;
          gradeLevelSelect.appendChild(opt);
        });
      } else if (selected === 'Grade') {
        gradeOptions.forEach(level => {
          const opt = document.createElement('option');
          opt.value = level;
          opt.textContent = level;
          gradeLevelSelect.appendChild(opt);
        });
      }
    });
  }

  // ===== Section switching =====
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

      const label = this.querySelector("span")?.textContent || "Dashboard";
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = label;
    });
  });

  if (links.length) {
    const first = links[0].getAttribute('data-section');
    showSection(first);
    links[0].classList.add('active');
    if (breadcrumbCurrent) breadcrumbCurrent.textContent = links[0].querySelector("span")?.textContent || "Dashboard";
  }

  // ===== Tooltips =====
  let tooltips = [];
  function enableTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltips = tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    tooltipTriggerList.forEach(el => {
      el.addEventListener("click", () => {
        const tooltip = bootstrap.Tooltip.getInstance(el);
        if (tooltip) tooltip.hide();
      });
    });
  }

  function disableTooltips() {
    tooltips.forEach(t => t.dispose());
    tooltips = [];
  }

  if (sidebar.classList.contains('collapsed')) enableTooltips();

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
      sidebar.classList.contains('collapsed') ? enableTooltips() : disableTooltips();
    });
  }

  // ===== Document Request Form AJAX =====
  const form = document.getElementById("documentRequestForm");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append("action", "submit_request");

      fetch("../Admin_Handler/submit_document_request.php", {
        method: "POST",
        body: formData
      })
        .then(response => response.text())
        .then(result => {
          let toastEl = document.getElementById("requestToast");
          let toastBody = toastEl.querySelector(".toast-body");
          toastBody.textContent = result;

          if (result.includes("✅")) {
            toastEl.classList.remove("bg-danger");
            toastEl.classList.add("bg-success");
            form.reset();
          } else {
            toastEl.classList.remove("bg-success");
            toastEl.classList.add("bg-danger");
          }

          let toast = new bootstrap.Toast(toastEl);
          toast.show();
        })
        .catch(error => {
          console.error("Error:", error);
        });
    });
  }

  // ===== Enrollment Form AJAX =====
  const enrollForm = document.getElementById("enrollmentForm");
  if (enrollForm) {
    enrollForm.addEventListener("submit", function (e) {
      e.preventDefault();

      const formData = new FormData(this);

      fetch("submit_enrollment.php", {
        method: "POST",
        body: formData
      })
        .then(res => res.text())
        .then(message => {
          document.getElementById("modalMessage").innerHTML = message;
          const modal = new bootstrap.Modal(document.getElementById("messageModal"));
          modal.show();
        })
        .catch(() => {
          document.getElementById("modalMessage").innerHTML =
            '<div class="text-danger">❌ Network error. Please try again.</div>';
          const modal = new bootstrap.Modal(document.getElementById("messageModal"));
          modal.show();
        });
    });
  }

  // ===== Profile Update Form =====
  const profileForm = document.getElementById("profileForm");
  if (profileForm) {
    profileForm.addEventListener("submit", function (e) {
      e.preventDefault();

      const formData = new FormData(profileForm);

      fetch("update_profile.php", {
        method: "POST",
        body: formData
      })
        .then(res => res.json())
        .then(data => {
          const toastContainer = document.createElement("div");
          toastContainer.className = "toast align-items-center text-white border-0 position-fixed bottom-0 end-0 m-3";
          toastContainer.style.zIndex = "9999";

          toastContainer.classList.add(data.status === "success" ? "bg-success" : "bg-danger");

          toastContainer.innerHTML = `
            <div class="d-flex">
              <div class="toast-body">${data.message}</div>
              <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
          `;

          document.body.appendChild(toastContainer);

          const toast = new bootstrap.Toast(toastContainer);
          toast.show();

          if (data.status === "success") {
            profileForm.querySelector("[name=current_password]").value = "";
            profileForm.querySelector("[name=new_password]").value = "";
            profileForm.querySelector("[name=confirm_password]").value = "";
          }
        })
        .catch(err => console.error("Error:", err));
    });
  }

  // ===== 📢 Notifications (Enrollment + Document) =====
  function loadNotifications(type, dropdownId, countId) {
    fetch(`fetch_notifications.php?type=${type}`)
      .then(res => res.json())
      .then(data => {
        const notifDropdown = document.getElementById(dropdownId);
        const notifCount = document.getElementById(countId);

        const notifications = data.notifications;
        const unreadCount = data.unread_count;

        

        notifDropdown.innerHTML = '';

        if (notifications.length === 0) {
          notifDropdown.innerHTML = `<li class="dropdown-item text-center text-muted">No ${type} notifications</li>`;
          notifCount.classList.remove('bg-danger');
          notifCount.classList.add('bg-secondary');
          notifCount.textContent = '';
          return;
        }

        if (unreadCount > 0) {
          notifCount.classList.remove('bg-secondary');
          notifCount.classList.add('bg-danger');
        } else {
          notifCount.classList.remove('bg-danger');
          notifCount.classList.add('bg-secondary');
        }

        notifications.forEach(notif => {
          const li = document.createElement('li');
          li.classList.add('dropdown-item');
          li.style.cursor = 'pointer';
          li.dataset.id = notif.id;

          li.classList.toggle('fw-bold', notif.status === 'Unread');
          li.classList.toggle('text-muted', notif.status === 'Read');

          li.innerHTML = `
            <div>${notif.type === 'enrollment' ? '📚 Enrollment' : '📄 Document'}</div>
            <div class="text-truncate" style="max-width: 280px;">${notif.message}</div>
            <small class="text-muted">${notif.created_at}</small>
          `;

          li.addEventListener('click', () => {
            const modalBody = document.getElementById('notifModalBody');
            modalBody.innerHTML = `
              <h6 class="fw-bold">${notif.type === 'enrollment' ? 'Enrollment Notification' : 'Document Notification'}</h6>
              <p>${notif.message}</p>
              <small class="text-muted">${notif.created_at}</small>
            `;

            const notifModal = new bootstrap.Modal(document.getElementById('notifModal'));

            const modalEl = document.getElementById('notifModal');
            modalEl.addEventListener('hidden.bs.modal', function markRead() {
              if (notif.status === 'Unread') {
                fetch('mark_notifications_read.php', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify({ id: notif.id })
                }).then(() => {
                  li.classList.remove('fw-bold');
                  li.classList.add('text-muted');
                  notifCount.classList.remove('bg-danger');
                  notifCount.classList.add('bg-secondary');
                });
              }
              modalEl.removeEventListener('hidden.bs.modal', markRead);
            });

            notifModal.show();
          });

          notifDropdown.appendChild(li);
        });
      })
      .catch(err => console.error(err));
  }

  // Load on page start
  loadNotifications('document', 'docNotifDropdown', 'docNotifCount');
  loadNotifications('enrollment', 'enrollNotifDropdown', 'enrollNotifCount');


// ===== 💳 Billing JS Integration =====

// Elements
const paymentModeSelect = document.getElementById('paymentModeSelect');
const savePaymentModeBtn = document.getElementById('savePaymentModeBtn');
const remainingBalanceSpan = document.getElementById('remainingBalance');
const amountPaidSpan = document.getElementById('amountPaid');
const totalAmountSpan = document.getElementById('totalAmount');
const downpaymentSpan = document.getElementById('downpayment');
const bookFeeSpan = document.getElementById('bookFee');
const billingStatusSpan = document.getElementById('billingStatus');
const scheduleSection = document.getElementById('paymentScheduleSection');
const paymentForm = document.getElementById('paymentForm');
const paymentAmountInput = document.getElementById('payment_amount');
const billingId = paymentModeSelect?.dataset.billingId;

// ===== 💳 Update Payment Mode (normal change, totals + schedule) =====
async function updatePaymentMode(billingId, mode) {
  try {
    const formData = new FormData();
    formData.append('billing_id', billingId);
    formData.append('payment_mode', mode);

    const res = await fetch('update_payment_mode.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.error) throw new Error(data.error);

    // Replace schedule section
    if (scheduleSection && data.schedule_html) scheduleSection.innerHTML = data.schedule_html;

    // Update totals
    if (remainingBalanceSpan) remainingBalanceSpan.textContent = parseFloat(data.balance).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (amountPaidSpan) amountPaidSpan.textContent = parseFloat(data.amount_paid).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (totalAmountSpan) totalAmountSpan.textContent = parseFloat(data.total_amount).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (downpaymentSpan && data.downpayment !== undefined) downpaymentSpan.textContent = parseFloat(data.downpayment).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (bookFeeSpan && data.book_fee !== undefined) bookFeeSpan.textContent = parseFloat(data.book_fee).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (billingStatusSpan) billingStatusSpan.textContent = data.billing_status;

    // Lock if needed
    if (data.locked) {
      paymentModeSelect.disabled = true;
      savePaymentModeBtn.disabled = true;
    }

  } catch (err) {
    console.error("Failed to update payment mode:", err);
    alert("❌ Failed to update payment mode.");
  }
}

// ===== 💳 Initialize Payment Mode Listener =====
if (paymentModeSelect) {
  paymentModeSelect.addEventListener('change', () => {
    const mode = paymentModeSelect.value;
    updatePaymentMode(billingId, mode);
  });
}

// ===== 💳 Lock Payment Mode =====
async function updatePaymentModeWithLock(billingId, mode) {
  try {
    const formData = new FormData();
    formData.append('billing_id', billingId);
    formData.append('payment_mode', mode);
    formData.append('lock_mode', '1');

    const res = await fetch('update_payment_mode.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.error) throw new Error(data.error);

    // Update displayed info
    if (remainingBalanceSpan) remainingBalanceSpan.textContent = parseFloat(data.balance).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (amountPaidSpan) amountPaidSpan.textContent = parseFloat(data.amount_paid).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (totalAmountSpan) totalAmountSpan.textContent = parseFloat(data.total_amount).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (downpaymentSpan && data.downpayment !== undefined) downpaymentSpan.textContent = parseFloat(data.downpayment).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (bookFeeSpan && data.book_fee !== undefined) bookFeeSpan.textContent = parseFloat(data.book_fee).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (billingStatusSpan) billingStatusSpan.textContent = data.billing_status;

    paymentModeSelect.disabled = true;
    savePaymentModeBtn.disabled = true;

    showSaveToast("✅ Payment mode locked successfully!");

  } catch (err) {
    console.error("Failed to lock payment mode:", err);
    alert("❌ Failed to save payment mode.");
  }
}

// ===== 💳 Check lock state on load =====
(async function initLockState() {
  if (!paymentModeSelect || !savePaymentModeBtn) return;

  try {
    const formData = new FormData();
    formData.append('billing_id', billingId);
    formData.append('payment_mode', paymentModeSelect.value);

    const res = await fetch('update_payment_mode.php', { method: 'POST', body: formData });
    const data = await res.json();

    if (data.locked) {
      savePaymentModeBtn.disabled = true;
      paymentModeSelect.disabled = true;
    }

    if (scheduleSection && data.schedule_html) scheduleSection.innerHTML = data.schedule_html;

    // ✅ Always update summary on load
    if (downpaymentSpan && data.downpayment !== undefined) downpaymentSpan.textContent = parseFloat(data.downpayment).toLocaleString(undefined, { minimumFractionDigits: 2 });
    if (bookFeeSpan && data.book_fee !== undefined) bookFeeSpan.textContent = parseFloat(data.book_fee).toLocaleString(undefined, { minimumFractionDigits: 2 });

  } catch (err) {
    console.error('Failed to initialize lock state:', err);
  }
})();

// ===== 💾 Save button listener =====
if (savePaymentModeBtn) {
  savePaymentModeBtn.addEventListener('click', () => {
    if (!paymentModeSelect) return;
    if (!confirm("⚠️ Are you sure you want to save this payment mode? This action can only be done once and cannot be changed.")) return;
    const mode = paymentModeSelect.value;
    updatePaymentModeWithLock(billingId, mode);
  });
}

// ===== 💳 Open Payment Modal =====
window.openPaymentModal = async (description = null) => {
  const billingIdInput = document.querySelector("input[name='billing_id']");
  const billingIdVal = billingIdInput?.value;

  try {
    const formData = new FormData();
    formData.append('billing_id', billingIdVal);
    formData.append('ajax', 'current_balance');

    const res = await fetch('fetch_billings.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.error) throw new Error(data.error);

    const balance = parseFloat(data.balance || 0).toFixed(2);

    document.getElementById('modal_description').textContent = description || data.payment_mode || 'Full Payment';
    document.getElementById('modal_amount').textContent = parseFloat(balance).toLocaleString(undefined, { minimumFractionDigits: 2 });

    if (paymentAmountInput) {
      paymentAmountInput.value = 0;
      paymentAmountInput.max = balance;
    }

    const modalPaymentModeSelect = document.getElementById('modal_payment_mode');
    if (modalPaymentModeSelect) modalPaymentModeSelect.value = data.payment_mode || 'Cash';

    const referenceInput = document.querySelector("input[name='reference_number']");
    if (referenceInput) referenceInput.value = '';
    const remarksInput = document.querySelector("textarea[name='remarks']");
    if (remarksInput) remarksInput.value = '';

    const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
    modal.show();
  } catch (err) {
    console.error('Failed to load payment modal:', err);
    alert('❌ Failed to load payment info.');
  }
};

// ===== 💳 Validate Payment Amount =====
if (paymentAmountInput) {
  paymentAmountInput.addEventListener('input', function () {
    const max = parseFloat(this.max);
    if (parseFloat(this.value) > max) this.value = max.toFixed(2);
  });
}

document.getElementById("paymentForm").addEventListener("submit", function (e) {
  e.preventDefault();

  const form = this;
  const formData = new FormData(form);

  fetch(form.action, {
    method: "POST",
    body: formData
  })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        Swal.fire({
          icon: "success",
          title: "Payment Submitted!",
          text: "Your payment has been recorded and is pending cashier verification.",
          showConfirmButton: false,
          timer: 10000,
          toast: true,
          position: "top-end"
        });

        const modalEl = document.getElementById("paymentModal");
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        form.reset(); // clear inputs
      } else {
        Swal.fire({
          icon: "error",
          title: "Submission Failed",
          text: data.error || "Unable to process payment."
        });
      }
    })
    .catch(() => {
      Swal.fire({
        icon: "error",
        title: "Request Failed",
        text: "Unable to reach server. Please try again later."
      });
    });
});


});


