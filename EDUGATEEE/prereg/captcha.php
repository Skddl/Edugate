<?php
session_start();
header('Content-Type: application/json');

// --- Image Captcha ---
$images = [
    "apple"  => "../images/apple.png",
    "cat"    => "../images/cat.png",
    "car"    => "../images/car.png",
    "orange" => "../images/orange.png",
    "rabbit" => "../images/rabbit.png",
    "dog"    => "../images/dog.png"
];

$keys = array_keys($images);
$captcha_key = $keys[array_rand($keys)];
$_SESSION['captcha_image'] = $captcha_key;

// --- Math Captcha ---
$num1 = rand(1, 10);
$num2 = rand(1, 10);
$_SESSION['captcha_math'] = $num1 + $num2;

// Return JSON with both captchas
echo json_encode([
    "image" => $images[$captcha_key],
    "math_question" => "$num1 + $num2 = ?"
]);
?>
