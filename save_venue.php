<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: index.php?error=Unauthorized");
    exit;
}
require "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin.php");
    exit;
}

$name        = trim($_POST["name"] ?? "");
$address     = trim($_POST["address"] ?? "");
$description = trim($_POST["description"] ?? "");
$landing_url = trim($_POST["landing_url"] ?? "");
$lat         = trim($_POST["latitude"] ?? "");
$lng         = trim($_POST["longitude"] ?? "");

if ($name === "" || $address === "" || $lat === "" || $lng === "") {
    header("Location: admin.php?error=Missing+required+fields");
    exit;
}
if (!is_numeric($lat) || !is_numeric($lng)) {
    header("Location: admin.php?error=Invalid+coordinates");
    exit;
}

$lat = (float)$lat;
$lng = (float)$lng;

$qr_token = bin2hex(random_bytes(12)); // 24 chars, unique enough

// if you still have qr_url NOT NULL, keep it compatible:
$qr_url = "";

// 1) insert venue
$stmt = $conn->prepare("
    INSERT INTO venues (name, address, description, landing_url, qr_token, latitude, longitude, qr_url)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("sssssdds", $name, $address, $description, $landing_url, $qr_token, $lat, $lng, $qr_url);
$stmt->execute();

$venue_id = $stmt->insert_id;
$stmt->close();

// 2) upload and insert multiple old photos
$uploadDir = __DIR__ . "/uploads/venue_photos/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if (!empty($_FILES["old_photos"]["name"][0])) {
    $count = count($_FILES["old_photos"]["name"]);
    for ($i = 0; $i < $count; $i++) {
        if ($_FILES["old_photos"]["error"][$i] !== UPLOAD_ERR_OK) continue;

        $tmpName = $_FILES["old_photos"]["tmp_name"][$i];
        $origName = $_FILES["old_photos"]["name"][$i];

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ["jpg", "jpeg", "png", "webp", "gif"])) continue;

        $safeBase = preg_replace("/[^a-zA-Z0-9_-]/", "_", $name);
        $fileName = $safeBase . "_photo_" . ($i+1) . "_" . time() . "." . $ext;

        $destPath = $uploadDir . $fileName;
        if (!move_uploaded_file($tmpName, $destPath)) continue;

        $publicPath = "uploads/venue_photos/" . $fileName;

        $pstmt = $conn->prepare("INSERT INTO venue_photos (venue_id, photo_path, sort_order) VALUES (?, ?, ?)");
        $sortOrder = $i;
        $pstmt->bind_param("isi", $venue_id, $publicPath, $sortOrder);
        $pstmt->execute();
        $pstmt->close();
    }
}

// 3) redirect to download QR automatically
header("Location: download_qr.php?venue_id=" . $venue_id);
exit;
