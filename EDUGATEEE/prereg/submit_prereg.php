<?php
session_start();
include("../db.php");

// Let mysqli throw exceptions (so we can catch them)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // --- Captcha Validation ---
    if (empty($_POST['captcha_verified'])) {
        $errors = [];
        if (!isset($_POST['captcha_image_input']) || strtolower(trim($_POST['captcha_image_input'])) !== strtolower($_SESSION['captcha_image'] ?? '')) {
            $errors[] = "Incorrect Image Captcha.";
        }
        if (!isset($_POST['captcha_math_input']) || (int)$_POST['captcha_math_input'] !== (int)($_SESSION['captcha_math'] ?? -1)) {
            $errors[] = "Incorrect Math Captcha.";
        }
        if (!empty($errors)) {
            $msg = urlencode(implode(' ', $errors));
            header("Location: pre_reg.php?status=error&msg=$msg");
            exit;
        }
    }

    unset($_SESSION['captcha_image'], $_SESSION['captcha_math']);

    // --- Handle File Uploads ---
    $uploadedFiles = [];
    if (!empty($_FILES['docs_files']['name'][0])) {
        $totalFiles = count($_FILES['docs_files']['name']);
        $uploadDir = __DIR__ . "/../uploads/". DIRECTORY_SEPARATOR;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        for ($i = 0; $i < $totalFiles; $i++) {
            $tmpName = $_FILES['docs_files']['tmp_name'][$i];
            $originalName = basename($_FILES['docs_files']['name'][$i]);
           
            $fileName = time() . "_" . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $originalName);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($tmpName, $targetPath)) {
                $uploadedFiles[] = $fileName; // store ONLY the filename
            }
        }
    }

    $docsFilesStr = !empty($uploadedFiles) ? implode(",", $uploadedFiles) : null;
    $docsSubmitted = isset($_POST['docs']) ? implode(", ", $_POST['docs']) : null;

    // --- Form Data ---
    $first = $_POST['first_name'];
    $middle = $_POST['middle_name'];
    $last = $_POST['last_name'];
    $email = $_POST['guardian_email'];

   try {
    // Insert into pre_registration
   $stmt = $conn->prepare("
    INSERT INTO pre_registration
    (student_type, last_name, first_name, middle_name, birthdate, birthplace, sex, age,
     religion, nationality, address,
     father_name, father_occupation, mother_name, mother_occupation,
     guardian_name, guardian_contact, guardian_email,
     enrolled_for, grade_level, docs_submitted, docs_files, agree_terms, agree_privacy)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$agree_terms   = isset($_POST['agree_terms']) ? 1 : 0;
$agree_privacy = isset($_POST['agree_privacy']) ? 1 : 0;

$stmt->bind_param(
    "sssssssissssssssssssssii",
    $_POST['student_type'], $last, $first, $middle,
    $_POST['birthdate'], $_POST['birthplace'], $_POST['sex'], $_POST['age'],
    $_POST['religion'], $_POST['nationality'], $_POST['address'],
    $_POST['father_name'], $_POST['father_occupation'], $_POST['mother_name'], $_POST['mother_occupation'],
    $_POST['guardian_name'], $_POST['guardian_contact'], $_POST['guardian_email'],
    $_POST['enrolled_for'], $_POST['grade_level'], $docsSubmitted, $docsFilesStr,
    $agree_terms, $agree_privacy
);



        $stmt->execute();
        $pre_reg_id = $stmt->insert_id;

        // Insert into users
        $fullname = trim("$first $middle $last");
        $username = strtolower($first . "." . $last . $pre_reg_id);
        $password = password_hash("12345", PASSWORD_DEFAULT);

        $stmt2 = $conn->prepare("
            INSERT INTO users (pre_reg_id, name, username, email, password, role)
            VALUES (?, ?, ?, ?, ?, 'student')
        ");
        $stmt2->bind_param("issss", $pre_reg_id, $fullname, $username, $email, $password);
        $stmt2->execute();

        header("Location: ../../index.php?status=success");
        exit();

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $error = urlencode("This email address is already registered. Please use another one.");
        } else {
            $error = urlencode("Database error: " . $e->getMessage());
        }
        header("Location: pre_reg.php?status=error&msg=$error");
        exit();
    }
}
?>
