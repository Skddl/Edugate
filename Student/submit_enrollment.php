<?php  
session_start();
include("../db/connection.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $pre_reg_id      = $_POST['pre_reg_id'];
    $student_type    = $_POST['student_type'];
    $grade_level     = $_POST['grade_level'];
    $enrolled_for    = $_POST['enrolled_for'];
    $status          = "For Assessment";
    $enrollment_date = date("Y-m-d H:i:s");

   // ✅ Combine old docs from BOTH pre_registration and enrollment
$existing_docs = [];

// 1️⃣ From preregistration (first time)
$res = $conn->query("SELECT docs_submitted, docs_files FROM pre_registration WHERE id = '$pre_reg_id' LIMIT 1");
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $labels = array_map('trim', explode(",", $row['docs_submitted'] ?? ""));
    $files  = array_map('trim', explode(",", $row['docs_files'] ?? ""));
    foreach ($labels as $i => $label) {
        if ($label !== '') $existing_docs[$label] = $files[$i] ?? '';
    }
}

// 2️⃣ From enrollment (merge safely — do NOT overwrite filled slots)
$res2 = $conn->query("SELECT docs_submitted, docs_files FROM enrollment WHERE pre_reg_id = '$pre_reg_id' LIMIT 1");
if ($res2 && $res2->num_rows > 0) {
    $row2 = $res2->fetch_assoc();
    $labels2 = array_map('trim', explode(",", $row2['docs_submitted'] ?? ""));
    $files2  = array_map('trim', explode(",", $row2['docs_files'] ?? ""));
    foreach ($labels2 as $i => $label) {
        if ($label !== '') {
            // 🔹 Only fill if this label not yet existing OR empty in existing
            if (!isset($existing_docs[$label]) || empty($existing_docs[$label])) {
                $existing_docs[$label] = $files2[$i] ?? '';
            }
        }
    }
}

// ✅ Ensure upload dir exists
$uploadDir = realpath(__DIR__ . "/../EDUGATEEE/uploads/");
if (!$uploadDir) {
    $uploadDir = __DIR__ . "/../EDUGATEEE/uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
}

// ✅ Process checked documents (even if no file uploaded)
$checked_docs = isset($_POST['docs']) ? $_POST['docs'] : [];

// ✅ Process uploads
if (!empty($_FILES['docs_files']['name'])) {

    foreach ($_FILES['docs_files']['name'] as $i => $name) {
        $tmpName = $_FILES['docs_files']['tmp_name'][$i] ?? '';
        if ($tmpName === '') continue;

        $label = trim($_POST['docs'][$i] ?? "Document_" . ($i + 1));
        if (!in_array($label, $checked_docs)) continue; // skip unchecked docs

        $ext   = pathinfo($name, PATHINFO_EXTENSION);
        $safe  = preg_replace('/[^a-zA-Z0-9_\-]/', '', pathinfo($name, PATHINFO_FILENAME));
        $file  = time() . "_" . uniqid() . "_" . $safe . "." . $ext;
        $targetPath = "$uploadDir/$file";

        $oldFile = $existing_docs[$label] ?? '';

        // ✅ Only delete if old file actually exists
        if (!empty($oldFile)) {
            $oldPath = "$uploadDir/$oldFile";
            if (is_file($oldPath)) {
                unlink($oldPath);
            } else {
                // optional: silently ignore missing file, do NOT echo error
                // e.g. log internally if needed
            }
        }

        // ✅ Move the new file
        if (move_uploaded_file($tmpName, $targetPath)) {
            $existing_docs[$label] = $file;
        }
    }
}

// ✅ Ensure checked docs are preserved (even if no file)
foreach ($checked_docs as $doc) {
    if (!isset($existing_docs[$doc])) {
        $existing_docs[$doc] = '';
    }
}

// ✅ Finalize merged lists
$docs_submitted = implode(",", array_keys($existing_docs));
$docs_files     = implode(",", array_values($existing_docs));


    // 🔹 Student & family info
    $last_name        = $_POST['last_name'];
    $first_name       = $_POST['first_name'];
    $middle_name      = $_POST['middle_name'];
    $birthdate        = $_POST['birthdate'];
    $birthplace       = $_POST['birthplace'];
    $sex              = $_POST['sex'];
    $age              = $_POST['age'];
    $religion         = $_POST['religion'];
    $nationality      = $_POST['nationality'];
    $address          = $_POST['address'];
    $father_name      = $_POST['father_name'];
    $father_occupation= $_POST['father_occupation'];
    $mother_name      = $_POST['mother_name'];
    $mother_occupation= $_POST['mother_occupation'];
    $guardian_name    = $_POST['guardian_name'];
    $guardian_contact = $_POST['guardian_contact'];
    $guardian_email   = $_POST['guardian_email'];
    $agree_terms      = isset($_POST['agree_terms']) ? 1 : 0;
    $agree_privacy    = isset($_POST['agree_privacy']) ? 1 : 0;

    // 🔹 Check if enrollment already exists
    $check = $conn->prepare("SELECT id FROM enrollment WHERE pre_reg_id=?");
    $check->bind_param("i", $pre_reg_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        // 🔸 Update existing
        $sql = "UPDATE enrollment SET 
                    student_type=?, enrollment_date=?, status=?, grade_level=?, enrolled_for=?, 
                    docs_submitted=?, docs_files=?, last_name=?, first_name=?, middle_name=?, 
                    birthdate=?, birthplace=?, sex=?, age=?, religion=?, nationality=?, address=?, 
                    father_name=?, father_occupation=?, mother_name=?, mother_occupation=?, 
                    guardian_name=?, guardian_contact=?, guardian_email=?, agree_terms=?, agree_privacy=? 
                WHERE pre_reg_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssssissssssssssiii",
            $student_type, $enrollment_date, $status, $grade_level, $enrolled_for,
            $docs_submitted, $docs_files, $last_name, $first_name, $middle_name,
            $birthdate, $birthplace, $sex, $age, $religion, $nationality, $address,
            $father_name, $father_occupation, $mother_name, $mother_occupation,
            $guardian_name, $guardian_contact, $guardian_email, $agree_terms, $agree_privacy,
            $pre_reg_id
        );
        $action = "updated";
    } else {
        // 🔸 Insert new
        $sql = "INSERT INTO enrollment (
                    pre_reg_id, student_type, enrollment_date, status, grade_level, enrolled_for, 
                    docs_submitted, docs_files, last_name, first_name, middle_name, birthdate, 
                    birthplace, sex, age, religion, nationality, address, father_name, father_occupation, 
                    mother_name, mother_occupation, guardian_name, guardian_contact, guardian_email, 
                    agree_terms, agree_privacy
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "isssssssssssssissssssssssii",
            $pre_reg_id, $student_type, $enrollment_date, $status, $grade_level, $enrolled_for,
            $docs_submitted, $docs_files, $last_name, $first_name, $middle_name,
            $birthdate, $birthplace, $sex, $age, $religion, $nationality, $address,
            $father_name, $father_occupation, $mother_name, $mother_occupation,
            $guardian_name, $guardian_contact, $guardian_email, $agree_terms, $agree_privacy
        );
        $action = "submitted";
    }

    $check->close();
    $success = $stmt->execute();

    echo $success 
        ? "<div class='alert alert-success mt-3'>✅ Enrollment $action successfully! Files merged correctly.</div>" 
        : "<div class='alert alert-danger mt-3'>❌ Error: " . htmlspecialchars($stmt->error) . "</div>";

    $stmt->close();
    $conn->close();
}
?>