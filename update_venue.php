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

$venue_id    = (int)($_POST["venue_id"] ?? 0);
$name        = trim($_POST["name"] ?? "");
$location    = trim($_POST["location"] ?? "");
$description = trim($_POST["description"] ?? "");
$landing_url = trim($_POST["landing_url"] ?? "");
$lat         = trim($_POST["latitude"] ?? "");
$lng         = trim($_POST["longitude"] ?? "");
$regenerate  = (int)($_POST["regenerate_token"] ?? 0);

if ($venue_id <= 0 || $name === "" || $location === "" || $landing_url === "" || $lat === "" || $lng === "") {
    header("Location: admin.php?error=Missing+fields");
    exit;
}
if (!is_numeric($lat) || !is_numeric($lng)) {
    header("Location: admin.php?error=Invalid+coordinates");
    exit;
}

$lat = (float)$lat;
$lng = (float)$lng;

// get current values
$stmt = $conn->prepare("SELECT old_image, qr_token, qr_url FROM venues WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $venue_id);
$stmt->execute();
$res = $stmt->get_result();
$current = $res->fetch_assoc();
$stmt->close();

if (!$current) {
    header("Location: admin.php?error=Venue+not+found");
    exit;
}

$oldImagePath = $current["old_image"] ?? null;
$qr_token     = $current["qr_token"] ?? null;
$qr_url       = $current["qr_url"] ?? null;

// optional: replace single old_image (if you still want to keep it)
if (isset($_FILES["old_image"]) && $_FILES["old_image"]["error"] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . "/uploads/venue/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $tmp  = $_FILES["old_image"]["tmp_name"];
    $orig = $_FILES["old_image"]["name"];
    $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

    $allowed = ["png", "jpg", "jpeg", "webp"];
    if (!in_array($ext, $allowed)) {
        header("Location: admin.php?error=Old+photo+must+be+PNG+JPG+WEBP");
        exit;
    }
    if (getimagesize($tmp) === false) {
        header("Location: admin.php?error=Invalid+old+photo");
        exit;
    }

    $safe = "old_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $dest = $uploadDir . $safe;

    if (!move_uploaded_file($tmp, $dest)) {
        header("Location: admin.php?error=Failed+to+upload+photo");
        exit;
    }

    // delete previous file
    if ($oldImagePath && file_exists(__DIR__ . "/" . $oldImagePath)) {
        @unlink(__DIR__ . "/" . $oldImagePath);
    }

    $oldImagePath = "uploads/venue/" . $safe;
}

// token generator
function generateToken($len = 22) {
    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $out = "TLHP-";
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

// optional: regenerate token + qr_url (fixed base path so it works in /project folder)
if ($regenerate === 1) {
    $newToken = null;

    for ($attempt = 0; $attempt < 8; $attempt++) {
        $candidate = generateToken();
        $chk = $conn->prepare("SELECT id FROM venues WHERE qr_token=? LIMIT 1");
        $chk->bind_param("s", $candidate);
        $chk->execute();
        $r = $chk->get_result();
        $exists = $r->fetch_assoc();
        $chk->close();

        if (!$exists) { $newToken = $candidate; break; }
    }

    if (!$newToken) {
        header("Location: admin.php?error=Failed+to+regenerate+token");
        exit;
    }

    $qr_token = $newToken;

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    if ($base === '.' ) $base = '';

    $qr_url = $host . $base . "/scan.php?qr=" . urlencode($qr_token);
}

// IMPORTANT: only UPDATE the venue row. DO NOT touch user_venue_progress here.
$stmt = $conn->prepare("
    UPDATE venues
    SET name = ?, location = ?, description = ?, old_image = ?, landing_url = ?, qr_token = ?, qr_url = ?, latitude = ?, longitude = ?
    WHERE id = ?
");
$stmt->bind_param(
    "sssssssddi",
    $name,
    $location,
    $description,
    $oldImagePath,
    $landing_url,
    $qr_token,
    $qr_url,
    $lat,
    $lng,
    $venue_id
);

if ($stmt->execute()) {
    header("Location: admin.php?msg=Venue+updated");
    exit;
    exit;
} else {
    $stmt->close();
    header("Location: admin.php?error=Update+failed");
    exit;
}
