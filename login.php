<?php
// login.php
session_start();
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login_id = trim($_POST["login_id"]);  // can be username or email
    $password = $_POST["password"];

    // find user by email or username
    $stmt = $conn->prepare("SELECT id, username, email, password_hash, role FROM users 
                        WHERE email = ? OR username = ? LIMIT 1");


    $stmt->bind_param("ss", $login_id, $login_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user["password_hash"])) {
            // store basic session info
            $_SESSION["user_id"]   = $user["id"];
            $_SESSION["username"]  = $user["username"];
            $_SESSION["role"]      = $user["role"];   // new

            // redirect based on role
            if ($user["role"] === "admin") {
                header("Location: admin.php");   // admin dashboard
            } else {
                header("Location: main.php");    // normal user passport
            }
            exit;
        } else {
            header("Location: index.php?error=Invalid password");
            exit;
        }
    } else {
        header("Location: index.php?error=User not found");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
