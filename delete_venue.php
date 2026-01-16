<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: index.php?error=Unauthorized");
    exit;
}
require "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin.php?error=Invalid+request");
    exit;
}

$venue_id = (int)($_POST["venue_id"] ?? 0);
if ($venue_id <= 0) {
    header("Location: admin.php?error=Invalid+venue");
    exit;
}

// get old photo path to delete file
$stmt = $conn->prepare("SELECT old_image FROM venues WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $venue_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

$oldImagePath = $row["old_image"] ?? null;

// delete progress first
$stmt = $conn->prepare("DELETE FROM user_venue_progress WHERE venue_id = ?");
$stmt->bind_param("i", $venue_id);
$stmt->execute();
$stmt->close();

// delete venue
$stmt = $conn->prepare("DELETE FROM venues WHERE id = ?");
$stmt->bind_param("i", $venue_id);

if ($stmt->execute()) {
    $stmt->close();

    // delete file
    if ($oldImagePath && file_exists(__DIR__ . "/" . $oldImagePath)) {
        @unlink(__DIR__ . "/" . $oldImagePath);
    }

    header("Location: admin.php?msg=Venue+removed");
    exit;
} else {
    $stmt->close();
    header("Location: admin.php?error=Delete+failed");
    exit;
}
