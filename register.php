<?php
// register.php
session_start();
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $password_confirm = $_POST["password_confirm"];

    if ($password !== $password_confirm) {
        header("Location: index.php?error=Passwords do not match");
        exit;
    }

    // check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        header("Location: index.php?error=Email already registered");
        exit;
    }
    $stmt->close();

    // hash password and insert
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $password_hash);

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: index.php?msg=Registration successful. Please log in.");
        exit;
    } else {
        $stmt->close();
        header("Location: index.php?error=Registration failed. Try again.");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
