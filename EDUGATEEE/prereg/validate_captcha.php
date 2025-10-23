<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'msg' => 'Invalid request method.', 'errors' => []]);
    exit;
}

$errors = [];
$msg = '';

// --- Image Captcha ---
$imageInput = trim($_POST['captcha_image_input'] ?? '');
if (!isset($_SESSION['captcha_image']) || strtolower($imageInput) !== strtolower($_SESSION['captcha_image'])) {
    $errors[] = 'image';
    $msg .= "Incorrect Image Captcha. ";
}

// --- Math Captcha ---
$mathInput = trim($_POST['captcha_math_input'] ?? '');
if (!isset($_SESSION['captcha_math']) || (int)$mathInput !== (int)$_SESSION['captcha_math']) {
    $errors[] = 'math';
    $msg .= "Incorrect Math Captcha.";
}

// Only clear session when both captchas are correct
if (empty($errors)) {
    unset($_SESSION['captcha_image'], $_SESSION['captcha_math']);
    $msg = "Captcha verified successfully.";
}

echo json_encode([
    'success' => empty($errors),
    'msg' => trim($msg),
    'errors' => $errors
]);
exit;
?>
