<?php
// reset_password.php
session_start();
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    // 1. Check both passwords match
    if ($new_password !== $confirm_password) {
        header("Location: forgot_password.php?error=Passwords do not match");
        exit;
    }

    // 2. Check if user with that email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        // no user found
        $stmt->close();
        header("Location: forgot_password.php?error=Email not found");
        exit;
    }

    // 3. Update password
    $stmt->bind_result($user_id);
    $stmt->fetch();
    $stmt->close();

    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

    $update = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $update->bind_param("si", $password_hash, $user_id);

    if ($update->execute()) {
        $update->close();
        header("Location: index.php?msg=Password reset successful. Please log in.");
        exit;
    } else {
        $update->close();
        header("Location: forgot_password.php?error=Failed to reset password. Try again.");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
