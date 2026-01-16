<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    echo json_encode(["success"=>false, "error"=>"Unauthorized"]);
    exit;
}
require "config.php";

$venue_id = (int)($_POST["venue_id"] ?? 0);
if ($venue_id <= 0) {
    echo json_encode(["success"=>false, "error"=>"Invalid venue_id"]);
    exit;
}

if (empty($_FILES["old_photos"]["name"][0])) {
    echo json_encode(["success"=>false, "error"=>"No files uploaded"]);
    exit;
}

$uploadDir = __DIR__ . "/uploads/venue_photos/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$allowed = ["jpg","jpeg","png","webp","gif"];

$count = count($_FILES["old_photos"]["name"]);
for ($i=0; $i<$count; $i++) {
    if ($_FILES["old_photos"]["error"][$i] !== UPLOAD_ERR_OK) continue;

    $tmp  = $_FILES["old_photos"]["tmp_name"][$i];
    $orig = $_FILES["old_photos"]["name"][$i];
    $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) continue;
    if (getimagesize($tmp) === false) continue;

    $fileName = "venue_" . $venue_id . "_photo_" . time() . "_" . $i . "." . $ext;
    $dest = $uploadDir . $fileName;
    if (!move_uploaded_file($tmp, $dest)) continue;

    $publicPath = "uploads/venue_photos/" . $fileName;

    $sort = 0;
    $stmt = $conn->prepare("INSERT INTO venue_photos (venue_id, photo_path, sort_order) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $venue_id, $publicPath, $sort);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(["success"=>true]);
