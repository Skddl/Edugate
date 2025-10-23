<?php
include("db.php");
date_default_timezone_set('Asia/Manila'); // ✅ Ensure local time consistency

$token = $_GET['token'] ?? '';
$message = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST['token'];
    $password = trim($_POST['password']);

    if (empty($password)) {
        $message = '<div class="alert alert-warning text-center">Please enter a new password.</div>';
    } else {
        $new_password = password_hash($password, PASSWORD_DEFAULT);

        // Check token validity
        $stmt = $conn->prepare("SELECT email, expires_at FROM password_resets WHERE token = ? LIMIT 1");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            // Check if the link is still valid
            if (strtotime($row['expires_at']) > time()) {
                $email = $row['email'];

                // Update user password
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                $stmt->bind_param("ss", $new_password, $email);
                $stmt->execute();

                // Delete used token
                $del = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $del->bind_param("s", $email);
                $del->execute();

                // ✅ Inline success message (no redirect)
                $message = '<div class="alert alert-success text-center">
                    ✅ Your password has been reset successfully!<br>
                    <a href="../index.php" class="btn btn-sm btn-primary mt-2">Return to Login</a>
                </div>';
            } else {
                $message = '<div class="alert alert-danger text-center">
                    ⚠️ This link has expired. Please request a new password reset.
                </div>';
            }
        } else {
            $message = '<div class="alert alert-danger text-center">
                ❌ Invalid reset link. Please try again.
            </div>';
        }
    }
}
?>

<!-- MGMS Reset Password Page -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reset Password | MGMS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .reset-card {
            max-width: 420px;
            width: 100%;
            background: #fff;
            border: none;
            border-radius: 1.2rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease-in-out;
        }

        .reset-card:hover {
            transform: scale(1.01);
        }

        .reset-header {
            background: linear-gradient(135deg, #c62828, #ad2323);
            color: #fff;
            border-top-left-radius: 1.2rem;
            border-top-right-radius: 1.2rem;
            text-align: center;
            padding: 1.5rem;
        }

        .reset-header img {
            width: 70px;
            height: 70px;
            margin-bottom: 0.5rem;
        }

        .reset-btn {
            background: linear-gradient(135deg, #fdd835, #fbc02d);
            border: none;
            color: #212121;
            font-weight: 600;
            transition: all 0.2s ease-in-out;
        }

        .reset-btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .form-control:focus {
            border-color: #c62828;
            box-shadow: 0 0 0 0.2rem rgba(198, 40, 40, 0.25);
        }
    </style>
</head>

<body class="d-flex justify-content-center align-items-center vh-100">

    <div class="reset-card shadow">
        <div class="reset-header">
            <img src="images/school_logo.png" alt="MGMS Logo" class="rounded-circle border border-light">
            <h5 class="fw-bold mb-0">Reset Your Password</h5>
            <small>Madre Giuditta Martelli School</small>
        </div>

        <div class="card-body p-4">

            <?php
            // Show success/error messages
            if (!empty($message)) {
                echo $message;
            }

            // Show form only if token exists and not successful yet
            if (!empty($token) && strpos($message, 'success') === false):
                ?>
                <form action="" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password"
                                class="form-control form-control-lg rounded-start-3" required>
                            <button type="button" class="btn btn-outline-secondary rounded-end-3"
                                onclick="togglePassword('password')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn reset-btn w-100 py-2 rounded-3">
                        <i class="bi bi-lock-fill me-1"></i> Update Password
                    </button>
                </form>

            <?php elseif (empty($token) && empty($message)): ?>
                <div class="alert alert-danger text-center mb-0">Invalid or missing token.</div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector("i");
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("bi-eye");
                icon.classList.add("bi-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("bi-eye-slash");
                icon.classList.add("bi-eye");
            }
        }
    </script>
</body>

</html>