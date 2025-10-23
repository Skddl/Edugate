document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("updatePaymentModeForm");
  if (!form) return;

  form.querySelector("select[name='payment_mode']").addEventListener("change", function() {
    const formData = new FormData(form);
    fetch("../Billings/update_payment_mode.php", {
      method: "POST",
      body: formData
    })
      .then(res => res.json())
      .then(data => {
        alert(data.message);
        if (data.success) location.reload();
      })
      .catch(() => alert("Error updating payment mode."));
  });
});

document.addEventListener("DOMContentLoaded", function() {
  const paymentMode = document.getElementById("paymentMode");
  const billingInfo = document.getElementById("billingInfo");

  if (paymentMode) {
    paymentMode.addEventListener("change", function() {
      const mode = this.value;
      if (!mode) return;

      fetch(`update_billings.php?mode=${mode}`)
        .then(res => res.text())
        .then(html => {
          billingInfo.innerHTML = html;
        })
        .catch(err => {
          console.error(err);
          alert("Error fetching updated billing.");
        });
    });
  }
});
