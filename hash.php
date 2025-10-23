<?php
// Correct include path
include 'db/connection.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all users
$sql = "SELECT id, password FROM users";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $password = $row['password'];

        // Skip if already hashed
        if (substr($password, 0, 4) === '$2y$') continue;

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param("si", $hashedPassword, $id);
        $update->execute();
    }

    echo "✅ All passwords have been hashed successfully!";
} else {
    echo "No users found.";
}

$conn->close();
?>
