<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    echo json_encode(["success"=>false, "error"=>"Unauthorized"]);
    exit;
}
require "config.php";

$venue_id = (int)($_GET["venue_id"] ?? 0);
if ($venue_id <= 0) {
    echo json_encode(["success"=>false, "error"=>"Invalid venue_id"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, photo_path FROM venue_photos WHERE venue_id=? ORDER BY sort_order, id");
$stmt->bind_param("i", $venue_id);
$stmt->execute();
$res = $stmt->get_result();

$photos = [];
while ($row = $res->fetch_assoc()) $photos[] = $row;

$stmt->close();
echo json_encode(["success"=>true, "photos"=>$photos]);
