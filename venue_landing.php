<?php
session_start();
require 'config.php';

if (!isset($_GET['venue_id'])) {
    die("Venue not specified.");
}

$venue_id = (int)$_GET['venue_id'];

// load venue details
$stmt = $conn->prepare("SELECT id, name, location FROM venues WHERE id = ?");
$stmt->bind_param("i", $venue_id);
$stmt->execute();
$result = $stmt->get_result();
$venue = $result->fetch_assoc();
$stmt->close();

if (!$venue) {
    die("Venue not found.");
}

// only mark progress if user is logged in
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // insert or update as visited
    $stmt = $conn->prepare("
        INSERT INTO user_venue_progress (user_id, venue_id, status, visited_at)
        VALUES (?, ?, 'visited', NOW())
        ON DUPLICATE KEY UPDATE status = 'visited', visited_at = NOW()
    ");
    $stmt->bind_param("ii", $user_id, $venue_id);
    $stmt->execute();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($venue['name']); ?> – TLHP</title>
    <!-- Favicon -->
    <link rel="icon" href="/src/favicon.svg" type="image/svg+xml">
</head>
<body>
    <h2><?php echo htmlspecialchars($venue['name']); ?></h2>
    <p>Location: <?php echo htmlspecialchars($venue['location']); ?></p>
    <p>This page would contain historical information, images, AR model, etc.</p>

    <p>
        <?php if (isset($_SESSION['user_id'])): ?>
            Your visit has been recorded. You can return to your passport:
            <a href="main.php">Back to Passport</a>
        <?php else: ?>
            You are not logged in; only public info is shown.
        <?php endif; ?>
    </p>
</body>
</html>
