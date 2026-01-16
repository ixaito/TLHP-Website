<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Forbidden");
}

require "config.php";

$venue_id = (int)($_GET["venue_id"] ?? 0);
if ($venue_id <= 0) { http_response_code(400); exit("Invalid venue"); }

$stmt = $conn->prepare("SELECT name, qr_token FROM venues WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $venue_id);
$stmt->execute();
$res = $stmt->get_result();
$venue = $res->fetch_assoc();
$stmt->close();

$token = $venue["qr_token"] ?? "";
if ($token === "") { http_response_code(404); exit("QR token not found"); }

$qrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?" . http_build_query([
    "size" => "1200x1200",  // higher for printing
    "data" => $token,
]);

function fetchBinary($url) {
    $data = @file_get_contents($url);
    if ($data !== false) return $data;

    if (function_exists("curl_init")) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $out = curl_exec($ch);
        curl_close($ch);
        if ($out !== false) return $out;
    }
    return false;
}

$image = fetchBinary($qrApiUrl);
if ($image === false) { http_response_code(500); exit("Failed to generate QR"); }

$filename = preg_replace("/[^a-zA-Z0-9_-]/", "_", $venue["name"] ?? "venue") . "_qrcode.png";

header("Content-Type: image/png");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Content-Length: " . strlen($image));
echo $image;
exit;
