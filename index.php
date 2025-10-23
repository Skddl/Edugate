<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Madre Giuditta Martelli</title>
    <link rel="stylesheet" href="index.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>

<body>
    <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="notice-box success p-3 mb-3 text-white bg-success rounded" id="noticeBox">
            ✅ Your pre-registration has been submitted and is pending approval.
            Please wait for further updates via email.
        </div>

        <script>
            // Auto-hide after 5 seconds
            setTimeout(() => {
                const box = document.getElementById('noticeBox');
                if (box) box.style.display = 'none';
            }, 5000);
        </script>
    <?php endif; ?>

  <header class="p-3 text-bg-dark">
  <div class="container">
    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start">
      <a href="/" class="d-flex align-items-center mb-2 mb-lg-0 text-white text-decoration-none">
        <img class="logoImage" src="images/school_logo.png" alt="">
      </a>

      <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
        <li>
          <a href="#about" class="nav-link px-2 text-secondary">About Us</a>
        </li>
        <li>
          <a href="#location" class="nav-link px-2 text-white">Location</a>
        </li>
        <li>
          <a href="#achievements" class="nav-link px-2 text-white">Achievement</a>
        </li>
        <li><a href="#administration" class="nav-link px-2 text-white">Administration</a></li>
        <li>
          <a href="#contact" class="nav-link px-2 text-white">Contact</a>
        </li>
      </ul>

      <!-- Only Login Button -->
      <div class="text-end">
        <button type="button" class="btn btn-outline-light me-2" data-bs-toggle="modal" data-bs-target="#studentLoginModal">
          Login
        </button>
      </div>
    </div>
  </div>
</header>



    <main class="main">
        <section class="landingPageSection section">
            <video autoplay muted loop playsinline class="bg-video">
                <source src="images/landingPageVideo.mp4" type="video/mp4">
                Your browser does not support HTML5 video.
            </video>
            <div class="content-overlay">
                <div class="landingPageTexts">
                    <h1 class="h1">Madre Giuditta Martelli</h1>
                    <p class="p secondaryText">
                        How Research Funding Solves Real-World Problems
                    </p>
                </div>
                <div class="buttonContainer" id="preregBtn">
                    <a href="EDUGATEEE/prereg/pre_reg.php" class="button text-white">Pre-Register</a>
                </div>
            </div>
            </div>

        </section>

        <section class="aboutUsSection section" id="about">

            <div class="aboutUsSectionTexts">
                <h2 class="h2 aboutUs-h2">About Us</h2>
                <p class="p">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore
                    et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut
                    aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse
                    cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in
                    culpa qui officia deserunt mollit anim id est laborum.
                </p>
            </div>
            <div class="vision-mission-container">
                <div class="visionSection">
                    <h3>Vision</h3>
                    <p>
                        Lorem, ipsum dolor sit amet consectetur adipisicing elit. Sed eligendi qui facilis amet
                        aspernatur ipsam? Lorem ipsum dolor sit amet, consectetur adipisicing elit. Excepturi deserunt
                        reiciendis repellat doloremque inventore suscipit!
                    </p>
                </div>
                <div class="missionSection">
                    <h3>Mission</h3>
                    <p>
                        Lorem ipsum dolor sit amet consectetur adipisicing elit. Blanditiis nostrum culpa eaque
                        adipisci, ea quidem labore optio harum itaque! Incidunt asperiores optio sequi placeat similique
                        repellendus beatae vel officiis libero?
                    </p>
                </div>
            </div>
        </section>

        <section class="locationSection section" id="location">
            <h2 class="h2 locationSection-h2">Our School's Location</h2>
            <div class="map-container">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3868.769715544247!2d120.95883819999999!3d14.149631900000001!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33bd79a3979a6145%3A0xa779fc1673c51bbc!2sMadre%20Giuditta%20Martelli%20School%2C%20Inc.!5e0!3m2!1sen!2sph!4v1759395120680!5m2!1sen!2sph"
                    width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </section>


        <section class="achievementsSection section py-5" id="achievements">
            <div class="container">
                <h2 class="h2 text-center mb-4">Our Achievements</h2>
                <div class="row text-center">

                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <img src="https://picsum.photos/200" class="card-img-top" alt="Achievement 1">
                            <div class="card-body">
                                <h5 class="card-title">Achievement Title 1</h5>
                                <p class="card-text">
                                    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer posuere erat a
                                    ante.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <img src="https://picsum.photos/200" class="card-img-top" alt="Achievement 2">
                            <div class="card-body">
                                <h5 class="card-title">Achievement Title 2</h5>
                                <p class="card-text">
                                    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer posuere erat a
                                    ante.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <img src="https://picsum.photos/200" class="card-img-top" alt="Achievement 3">
                            <div class="card-body">
                                <h5 class="card-title">Achievement Title 3</h5>
                                <p class="card-text">
                                    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer posuere erat a
                                    ante.
                                </p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
        <section class="adminSection section py-5" id="administration">
            <div class="container">
                <h2 class="h2 text-center mb-4">Administration</h2>
                <div class="row text-center g-4">

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 1">
                        <p>Admin 1</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 2">
                        <p>Admin 2</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 3">
                        <p>Admin 3</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 4">
                        <p>Admin 4</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 5">
                        <p>Admin 5</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 6">
                        <p>Admin 6</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 7">
                        <p>Admin 7</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 8">
                        <p>Admin 8</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 9">
                        <p>Admin 9</p>
                    </div>

                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 10">
                        <p>Admin 10</p>
                    </div>
                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 10">
                        <p>Admin 11</p>
                    </div>
                    <div class="col-6 col-md-2">
                        <img src="https://picsum.photos/200" class="img-fluid rounded-circle mb-2" alt="Admin 10">
                        <p>Admin 12</p>
                    </div>
                </div>
            </div>
        </section>


    </main>

    <footer class="footer">
        <div class="container" id="contact">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5>About Us</h5>
                    <p>
                        Madre Giuditta Martelli School is committed to academic excellence and values-driven education.
                        Our mission is to nurture lifelong learners and responsible citizens.
                    </p>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Home</a></li>
                        <li><a href="#">Location</a></li>
                        <li><a href="#">Achievements</a></li>
                        <li><a href="#">Administration</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Contact Us</h5>
                    <p>
                        Silang, Cavite, Philippines<br>
                        Phone: +63 912 345 6789<br>
                        Email: info@mgmschool.edu.ph
                    </p>
                    
                </div>

            </div>

            <div class="text-center mt-4">
                <p class="mb-0">&copy; 2025 Madre Giuditta Martelli School. All rights reserved.</p>
            </div>
        </div>
    </footer>

<!-- Student Login Modal -->
<div class="modal fade" id="studentLoginModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 bg-primary text-white rounded-top-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-circle me-2"></i> Student Login</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="EDUGATEEE/login.php" method="POST">
                <div class="modal-body p-4 bg-light">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <input type="text" class="form-control form-control-lg rounded-3" name="username" required>
                    </div>
                    <div class="mb-3 position-relative">
                        <label class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control form-control-lg rounded-start-3"
                                name="password" id="studentPassword" required>
                            <button type="button" class="btn btn-outline-secondary rounded-end-3"
                                onmousedown="togglePassword('studentPassword', true)"
                                onmouseup="togglePassword('studentPassword', false)"
                                onmouseleave="togglePassword('studentPassword', false)"
                                ontouchstart="togglePassword('studentPassword', true)"
                                ontouchend="togglePassword('studentPassword', false)">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 d-flex flex-column gap-2 bg-light rounded-bottom-4">
                    <button type="submit" class="btn btn-warning w-100 fw-semibold py-2 rounded-3">Login</button>
                    
                    <!-- Forgot Password Button -->
                    <button type="button" class="btn btn-link text-secondary fw-semibold"
                        data-bs-target="#forgotPasswordModal" data-bs-toggle="modal" data-bs-dismiss="modal">
                        Forgot Password?
                    </button>
                    
                    <button type="button" class="btn btn-link text-primary fw-semibold"
                        data-bs-target="#adminLoginModal" data-bs-toggle="modal" data-bs-dismiss="modal">
                        Admin? Click here
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Forgot Password Modal -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-primary text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-envelope me-2"></i>Forgot Password</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4 bg-light">
        <form id="forgotForm">
          <div class="mb-3">
            <label class="form-label fw-semibold">Enter your email</label>
            <input type="email" name="email" class="form-control form-control-lg rounded-3" required>
          </div>
          <button type="submit" class="btn btn-warning w-100 fw-semibold py-2 rounded-3">Send Reset Link</button>
        </form>
        <div id="forgotMessage" class="mt-3 text-center"></div>
      </div>
    </div>
  </div>
</div>


    <!-- Admin Login Modal -->
    <div class="modal fade" id="adminLoginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 bg-danger text-white rounded-top-4">
                    <h5 class="modal-title fw-bold"><i class="bi bi-shield-lock-fill me-2"></i> Admin Login</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="EDUGATEEE/login.php" method="POST">
                    <div class="modal-body p-4 bg-light">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" class="form-control form-control-lg rounded-3" name="username" required>
                        </div>
                        <div class="mb-3 position-relative">
                            <label class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control form-control-lg rounded-start-3"
                                    name="password" id="adminPassword" required>
                                <button type="button" class="btn btn-outline-secondary rounded-end-3"
                                    onmousedown="togglePassword('adminPassword', true)"
                                    onmouseup="togglePassword('adminPassword', false)"
                                    onmouseleave="togglePassword('adminPassword', false)"
                                    ontouchstart="togglePassword('adminPassword', true)"
                                    ontouchend="togglePassword('adminPassword', false)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <input type="hidden" name="role" value="admin">
                    </div>
                    <div class="modal-footer border-0 bg-light rounded-bottom-4 d-flex flex-column gap-2">
                        <button type="submit" class="btn btn-danger w-100 fw-semibold py-2 rounded-3">
                            Login as Admin
                        </button>
                        <button type="button" class="btn btn-link text-primary fw-semibold"
                            data-bs-target="#studentLoginModal" data-bs-toggle="modal" data-bs-dismiss="modal">
                            ← Back to Student Login
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

 <?php if (isset($_GET['error']) && isset($_GET['modal'])): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const error = decodeURIComponent("<?= $_GET['error'] ?>");
    const modalId = "<?= $_GET['modal'] === 'admin' ? 'adminLoginModal' : 'studentLoginModal' ?>";

    const modalElement = document.getElementById(modalId);
    const modal = new bootstrap.Modal(modalElement);
    modal.show();

    const body = modalElement.querySelector('.modal-body');
    if (body) {
      const existingAlert = body.querySelector('.alert-danger');
      if (existingAlert) existingAlert.remove();

      const errorBox = document.createElement('div');
      errorBox.className = 'alert alert-danger alert-dismissible fade show mt-2';
      errorBox.role = 'alert';
      errorBox.innerHTML = `
        ${error}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      `;
      body.insertBefore(errorBox, body.firstChild);

      // Auto-dismiss
      setTimeout(() => {
        errorBox.classList.remove('show');
        errorBox.classList.add('fade');
        setTimeout(() => errorBox.remove(), 500);
      }, 5000);
    }

    // ✅ Clear query params after modal shows
    if (window.history.replaceState) {
      const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
      window.history.replaceState(null, '', cleanUrl);
    }
  });
</script>
<?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="index.js"></script>
</body>
</html>