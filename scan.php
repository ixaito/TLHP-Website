<?php
session_start();
require "config.php";

/**
 * scan.php supports:
 * 1) GET  /scan.php?qr=TLHP-XXXX  -> marks visited + redirects to landing page
 * 2) POST JSON { "qr": "TLHP-XXXX" } -> marks visited + returns JSON { success, landing_url }
 */

function json_response($arr, $statusCode = 200) {
    http_response_code($statusCode);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($arr);
    exit;
}

function extract_token($raw) {
    $raw = trim((string)$raw);
    if ($raw === "") return "";

    // if raw is a full URL
    if (filter_var($raw, FILTER_VALIDATE_URL)) {
        $parts = parse_url($raw);
        if (!empty($parts["query"])) {
            parse_str($parts["query"], $q);
            if (!empty($q["qr"])) return trim($q["qr"]);
        }
        return "";
    }

    // if it contains qr=
    $m = [];
    if (preg_match('/[?&]qr=([^&]+)/i', $raw, $m)) {
        return trim(urldecode($m[1]));
    }

    // otherwise assume token
    return $raw;
}

$isAjaxPost = ($_SERVER["REQUEST_METHOD"] === "POST");

if ($isAjaxPost) {
    if (!isset($_SESSION["user_id"])) {
        json_response(["success" => false, "error" => "Please login first"], 401);
    }

    $body = file_get_contents("php://input");
    $data = json_decode($body, true);

    $token = extract_token($data["qr"] ?? "");
    if ($token === "") {
        json_response(["success" => false, "error" => "Invalid QR (empty token)"], 400);
    }

    $user_id = (int)$_SESSION["user_id"];

    // find venue by token
    $stmt = $conn->prepare("SELECT id, landing_url FROM venues WHERE qr_token = ? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();
    $venue = $res->fetch_assoc();
    $stmt->close();

    if (!$venue) {
        json_response(["success" => false, "error" => "QR does not match any venue"], 404);
    }

    $venue_id = (int)$venue["id"];

    // upsert progress (no updated_at column)
    $stmt = $conn->prepare("
        INSERT INTO user_venue_progress (user_id, venue_id, status)
        VALUES (?, ?, 'visited')
        ON DUPLICATE KEY UPDATE status='visited'
    ");
    $stmt->bind_param("ii", $user_id, $venue_id);
    $stmt->execute();
    $stmt->close();

    $landing = trim($venue["landing_url"] ?? "");
    json_response([
        "success" => true,
        "venue_id" => $venue_id,
        "landing_url" => $landing
    ]);
}

// GET flow
$user_id = (int)($_SESSION["user_id"] ?? 0);
$token = extract_token($_GET["qr"] ?? "");

if ($token === "") {
    header("Location: main.php?error=Invalid+QR");
    exit;
}

$stmt = $conn->prepare("SELECT id, landing_url FROM venues WHERE qr_token = ? LIMIT 1");
$stmt->bind_param("s", $token);
$stmt->execute();
$res = $stmt->get_result();
$venue = $res->fetch_assoc();
$stmt->close();

if (!$venue) {
    header("Location: main.php?error=QR+does+not+match+any+venue");
    exit;
}

$venue_id = (int)$venue["id"];

// mark visited only if logged in
if ($user_id > 0) {
    $stmt = $conn->prepare("
        INSERT INTO user_venue_progress (user_id, venue_id, status)
        VALUES (?, ?, 'visited')
        ON DUPLICATE KEY UPDATE status='visited'
    ");
    $stmt->bind_param("ii", $user_id, $venue_id);
    $stmt->execute();
    $stmt->close();
}

$landing = trim($venue["landing_url"] ?? "");
if ($landing !== "") {
    header("Location: " . $landing);
    exit;
}

header("Location: main.php?msg=Venue+marked+visited");
exit;
