function togglePassword(inputId, show) {
  const input = document.getElementById(inputId);
  const button = input.nextElementSibling.querySelector("i");

  if (show) {
    input.type = "text";
    button.classList.remove("bi-eye");
    button.classList.add("bi-eye-slash");
  } else {
    input.type = "password";
    button.classList.remove("bi-eye-slash");
    button.classList.add("bi-eye");
  }
}


document.addEventListener("DOMContentLoaded", function() {
  const slides = document.querySelectorAll(".slide");
  let index = 0;

  setInterval(() => {
    slides[index].classList.remove("active");
    index = (index + 1) % slides.length;
    slides[index].classList.add("active");
  }, 5000);
})

document.addEventListener("DOMContentLoaded", () => {
  const forgotForm = document.getElementById("forgotForm");
  const forgotMsg = document.getElementById("forgotMessage");

  if (forgotForm) {
    forgotForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const formData = new FormData(forgotForm);
      forgotMsg.innerHTML = "<div class='text-muted'>Sending email...</div>";

      fetch("EDUGATEEE/forgot_password.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.text())
      .then(data => {
        if (data.trim() === "success") {
          forgotMsg.innerHTML = "<div class='alert alert-success py-2 rounded-3'>✅ Password reset link sent! Check your email.</div>";
          forgotForm.reset();
        } else if (data.trim() === "notfound") {
          forgotMsg.innerHTML = "<div class='alert alert-danger py-2 rounded-3'>❌ Email not found.</div>";
        } else {
          forgotMsg.innerHTML = "<div class='alert alert-danger py-2 rounded-3'>❌ Something went wrong. Try again.</div>";
        }
      })
      .catch(() => {
        forgotMsg.innerHTML = "<div class='alert alert-danger py-2 rounded-3'>❌ Network error. Please try again.</div>";
      });
    });
  }
});

// Clear query string from URL after showing modal
if (window.history.replaceState) {
  const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
  window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
}