<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    echo json_encode(["success"=>false, "error"=>"Unauthorized"]);
    exit;
}
require "config.php";

$photo_id = (int)($_POST["photo_id"] ?? 0);
if ($photo_id <= 0) {
    echo json_encode(["success"=>false, "error"=>"Invalid photo_id"]);
    exit;
}

$stmt = $conn->prepare("SELECT photo_path FROM venue_photos WHERE id=? LIMIT 1");
$stmt->bind_param("i", $photo_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(["success"=>false, "error"=>"Photo not found"]);
    exit;
}

$photoPath = $row["photo_path"];

// delete db row
$stmt = $conn->prepare("DELETE FROM venue_photos WHERE id=?");
$stmt->bind_param("i", $photo_id);
$stmt->execute();
$stmt->close();

// delete file
$full = __DIR__ . "/" . $photoPath;
if (is_file($full)) @unlink($full);

echo json_encode(["success"=>true]);
