<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php?error=Please login first");
    exit;
}

require 'config.php';
$user_id = (int)$_SESSION["user_id"];

// venues + user progress
$sql = "
    SELECT v.id, v.name, v.location, v.description, v.landing_url, v.latitude, v.longitude,
           COALESCE(uvp.status, 'not_visited') AS status
    FROM venues v
    LEFT JOIN user_venue_progress uvp
      ON uvp.venue_id = v.id AND uvp.user_id = ?
    ORDER BY v.id
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$venues = [];
$visited_count = 0;
while ($row = $result->fetch_assoc()) {
    $venues[] = $row;
    if ($row["status"] === "visited") $visited_count++;
}
$stmt->close();

// attach multi-photos to each venue for user popup
$photosByVenue = [];
$photoRes = $conn->query("SELECT venue_id, photo_path FROM venue_photos ORDER BY sort_order, id");
while ($p = $photoRes->fetch_assoc()) {
    $vid = (int)$p["venue_id"];
    if (!isset($photosByVenue[$vid])) $photosByVenue[$vid] = [];
    $photosByVenue[$vid][] = $p["photo_path"];
}
for ($i=0; $i<count($venues); $i++) {
    $vid = (int)$venues[$i]["id"];
    $venues[$i]["photos"] = $photosByVenue[$vid] ?? [];
}

$total_venues = count($venues);
$all_completed = ($total_venues > 0 && $visited_count === $total_venues);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Passport</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">

  <link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin=""
  />
  <script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
  >
  </script>

<?php
// Ensure $venues exists even if query fails
$venuesSafe = $venues ?? [];

// If json_encode fails, fall back to empty array
$venuesJson = json_encode(
  $venuesSafe,
  JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
);

if ($venuesJson === false) {
  $venuesJson = "[]";
}

// Set base path for hosted deployments (optional but helpful)
$appBase = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/\\");
if ($appBase === "/" || $appBase === "\\") $appBase = "";
?>

<script>
  const venuesData = <?php echo $venuesJson; ?>;
  const APP_BASE = <?php echo json_encode($appBase); ?>;
</script>

<script src="vendor/html5-qrcode.min.js"></script>
<script src="js/main.js" defer></script>

</head>
<body>

<div class="phone-frame">
  <div class="screen passport-screen">

    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="d-flex align-items-center">
        <div class="logo-mark me-2"></div>
        <div class="logo-text">THE LIVING HISTORY PROJECT</div>
      </div>
      <a href="logout.php" class="btn btn-outline-dark btn-sm">Log Out</a>
    </div>

    <div class="text-center mb-1">
      <div class="small text-muted">User Passport</div>
      <button class="btn btn-dark-custom btn-sm w-75 mt-1">The Passport</button>
    </div>

    <div id="map" class="passport-map mb-2"></div>

<!-- Venue cards (NEW DESIGN) -->
    <div class="venue-cards-container mb-3">
      <div class="d-flex flex-nowrap">
        <?php foreach ($venues as $venue):
          $isVisited = $venue["status"] === "visited";

          // Build Google Maps URL (prefer lat/lng, else use location string)
          if (!empty($venue["latitude"]) && !empty($venue["longitude"])) {
              $mapsUrl = "https://www.google.com/maps?q=" . urlencode($venue["latitude"] . "," . $venue["longitude"]);
          } else {
              $mapsUrl = "https://www.google.com/maps/search/?api=1&query=" . urlencode($venue["location"] ?? "");
          }
        ?>
          <div class="venue-card me-2 <?php echo $isVisited ? "visited" : "not-visited"; ?>"
               data-venue-id="<?php echo $venue["id"]; ?>">

            <div class="venue-title">
              <?php echo htmlspecialchars($venue["name"]); ?>
            </div>

            <div class="venue-location-label">Location</div>

            <a class="venue-address"
               href="<?php echo htmlspecialchars($mapsUrl); ?>"
               target="_blank"
               rel="noopener">
              <?php echo htmlspecialchars($venue["location"] ?? ""); ?>
            </a>

            <!-- bottom row (status + info) -->
            <div class="venue-bottom-row">
              <span class="status-tag <?php echo $isVisited ? "tag-visited" : "tag-not"; ?>">
                <?php echo $isVisited ? "VISITED" : "NOT VISITED"; ?>
              </span>

              <button class="info-btn"
                      type="button"
                      aria-label="Venue info"
                      data-venue-id="<?php echo $venue["id"]; ?>">
                i
              </button>
            </div>

          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div id="venueInfoOverlay" class="info-overlay d-none">
      <div class="info-dialog" role="dialog" aria-modal="true">
        <div class="info-inner">
          <div class="info-name" id="infoName"></div>

          <div class="photo-frame">
            <button class="photo-nav photo-prev" id="photoPrev" type="button">&#8249;</button>
            <img id="infoPhoto" class="info-photo" src="" alt="Old photo">
            <button class="photo-nav photo-next" id="photoNext" type="button">&#8250;</button>
          </div>

          <div class="photo-dots" id="photoDots"></div>

          <div class="info-section">
            <div class="info-label">Description</div>
            <div class="info-text" id="infoDesc"></div>
          </div>

          <div class="info-section">
            <div class="info-label">Address</div>
            <a id="infoAddress" class="info-link" href="#" target="_blank" rel="noopener"></a>
          </div>

          <div class="info-section">
            <div class="info-label">Status</div>
            <span id="infoStatusTag" class="status-tag"></span>
          </div>

          <button id="infoBookmarkBtn" class="bookmark-btn" type="button">
            Open landing page
          </button>

          <div class="info-hint">Tap outside to close</div>
        </div>
      </div>
    </div>

    <div class="progression-section text-center mb-5">
      <div class="mb-1 progression-label">
        Progression (<?php echo $visited_count . "/" . $total_venues; ?> venues)
      </div>
      <div class="progression-stars">
        <?php foreach ($venues as $v):
          $isVisited = $v["status"] === "visited";
          echo '<span class="star ' . ($isVisited ? 'star-gold' : 'star-grey') . '">&#9733;</span>';
        endforeach; ?>
      </div>
    </div>

    <!-- big scan button at bottom -->
    <button id="btnOpenScanner" class="scan-fab" type="button" aria-label="Scan QR">
      ⌁
    </button>

    <!-- scanner overlay inside phone -->
    <div id="scannerOverlay" class="inner-overlay d-none">
      <div class="admin-popup-card">
        <div class="popup-title">Scan venue QR</div>
        <div class="small text-muted mb-2">
          Point your camera at the physical QR code at the venue.
        </div>

        <div id="qrReader" class="qr-reader-box"></div>

        <div id="scanMsg" class="small text-muted mt-2"></div>

        <div class="d-flex justify-content-between mt-2">
          <button type="button" id="btnCloseScanner" class="btn btn-secondary btn-sm">Close</button>
          <button type="button" id="btnUseBackCamera" class="btn btn-dark-custom btn-sm">Use back camera</button>
        </div>
      </div>
    </div>

    <?php if ($all_completed): ?>
      <div id="rewardOverlay" class="reward-overlay">
        <div class="reward-dialog">
          <div class="reward-inner">
            <h5 class="reward-title">Congratulations!</h5>
            <p class="reward-text">You have visited all venues and earned a keychain.</p>
            <button id="rewardCloseBtn" class="btn btn-dark-custom btn-sm mt-2">Close</button>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </div>
</div>

<div id="portraitLockOverlay">
  <div class="box">
    <div style="font-size:16px; font-weight:600; margin-bottom:8px;">Please rotate your device</div>
    <div style="font-size:13px; opacity:0.9;">This website is designed for portrait mode only.</div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
