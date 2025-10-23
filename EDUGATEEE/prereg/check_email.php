<?php
include("../db.php");

if (isset($_GET['email'])) {
    $email = trim($_GET['email']);

    $stmt = $conn->prepare("SELECT COUNT(*) FROM pre_registration WHERE guardian_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();

    echo json_encode(["exists" => $count > 0]);
}
?>
