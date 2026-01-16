<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: index.php?error=Unauthorized");
    exit;
}
require "config.php";
// --- Dynamic host URL for QR and absolute links ---
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $protocol . '://' . $_SERVER['HTTP_HOST'];
// --------------------------------------------------

// load venues + visits count
$sql = "
    SELECT 
        v.id, v.name, v.location, v.description, v.old_image, v.landing_url, v.qr_token, 
        v.latitude, v.longitude,
        (SELECT COUNT(*) FROM user_venue_progress uvp WHERE uvp.venue_id = v.id AND uvp.status = 'visited') AS visits
    FROM venues v
    ORDER BY v.id
";
$result = $conn->query($sql);

$venues = [];
while ($row = $result->fetch_assoc()) {
    $venues[] = $row;
}
$totalVenues = count($venues);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Passport Dashboard</title>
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
  ></script>

  <script>
    const adminVenues = <?php
      echo json_encode(
        $venues ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
      );
    ?>;
  </script>

  <script src="vendor/qrcode.js"></script>
  <script src="js/admin.js" defer></script>
  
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

    <div class="text-center mb-2">
      <button class="btn btn-dark-custom btn-sm w-75">Admin Passport Dashboard</button>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="small text-muted">Total Venues: <?php echo $totalVenues; ?></div>
      <button id="btnAddVenue" class="btn btn-success btn-sm">+ Add New Venue</button>
    </div>

    <div id="admin-map" class="passport-map mb-2"></div>

    <div class="admin-info-card mb-2">
      <div class="fw-semibold">Venue Details & Management</div>
      <div class="small text-muted" id="adminInfoText">
        Select a location from the list or click Add New Venue to manage.
      </div>
    </div>

    <div class="venue-list">
      <?php foreach ($venues as $index => $v): ?>
        <div class="venue-list-item d-flex justify-content-between align-items-center mb-1 venue-row"
             data-venue-id="<?php echo (int)$v['id']; ?>">
          <div class="d-flex align-items-center">
            <div class="venue-number-circle me-2"><?php echo $index + 1; ?></div>
            <div>
              <div class="venue-list-name"><?php echo htmlspecialchars($v["name"]); ?></div>
              <div class="small text-muted"><?php echo htmlspecialchars($v["location"]); ?></div>
            </div>
          </div>
          <div class="small text-muted">Visits: <?php echo (int)$v["visits"]; ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Venue Details Overlay -->
    <div id="venueDetailsOverlay" class="inner-overlay d-none">
      <div class="admin-popup-card">
        <div class="popup-title" id="vdTitle">Venue Details</div>

        <div class="popup-lines">
          <div>ID: <span id="vdId"></span></div>
          <div>QR Token: <span id="vdToken"></span></div>
          <div>Landing URL: <span id="vdLanding"></span></div>
          <div>Coordinates: <span id="vdCoords"></span></div>
          <div>Visits: <span id="vdVisits"></span></div>
        </div>

        <div class="popup-actions">
          <button type="button" id="btnVdEdit" class="btn btn-sm btn-light">✎ Edit</button>
          <button type="button" id="btnVdRemove" class="btn btn-sm btn-light">🗑 Remove</button>
          <button type="button" id="btnVdQr" class="btn btn-sm btn-light">⌁ QR</button>
        </div>

        <div class="text-center mt-2">
          <button type="button" id="btnVdClose" class="btn btn-secondary btn-sm">Close</button>
        </div>
      </div>
    </div>

    <!-- Add Venue Overlay -->
    <div id="addVenueOverlay" class="inner-overlay d-none">
      <div class="admin-popup-card">
        <div class="popup-title">Add New Venue</div>
        <div class="small text-muted mb-2">
          Click on the map to set latitude/longitude, or enter coordinates manually in the fields below.
        </div>

        <form id="addVenueForm" action="save_venue.php" method="post" enctype="multipart/form-data">
          <div class="mb-2">
            <label class="form-label mb-1">Name</label>
            <input type="text" name="name" class="form-control form-control-sm" required>
          </div>

          <div class="mb-2">
            <label class="form-label mb-1">Location</label>
            <input type="text" name="location" class="form-control form-control-sm" required>
          </div>

          <div class="mb-2">
            <label class="form-label mb-1">Brief description</label>
            <textarea name="description" class="form-control form-control-sm" rows="2"></textarea>
          </div>

          <div class="mb-2">
            <label class="form-label mb-1">Landing page URL</label>
            <input type="url" name="landing_url" class="form-control form-control-sm" required>
          </div>

          <div class="mb-2">
            <label class="form-label mt-2">Old Photos (can upload more than one)</label>
            <input
              type="file"
              name="old_photos[]"
              id="oldPhotos"
              class="form-control form-control-sm"
              accept="image/*"
              multiple
            >
          </div>

          <div class="row">
            <div class="col-6 mb-2">
              <label class="form-label mb-1">Latitude</label>
              <input type="number" step="any" id="addLat" name="latitude" class="form-control form-control-sm" required placeholder="e.g. 3.139003">
            </div>
            <div class="col-6 mb-2">
              <label class="form-label mb-1">Longitude</label>
              <input type="number" step="any" id="addLng" name="longitude" class="form-control form-control-sm" required placeholder="e.g. 101.686855">
            </div>
          </div>

          <div class="d-flex justify-content-end mb-2">
            <button type="button" id="btnPlaceMarker" class="btn btn-outline-secondary btn-sm">Place on map</button>
          </div>

          <div class="small text-danger mb-2 d-none" id="addCoordError">Please enter valid numeric latitude and longitude.</div>

          <div class="d-flex justify-content-between mt-2">
            <button type="button" id="btnAddCancel" class="btn btn-secondary btn-sm">Cancel</button>
            <button type="submit" class="btn btn-primary btn-sm">Save</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Edit Venue Overlay (scrollable body + sticky footer) -->
<div id="editVenueOverlay" class="inner-overlay d-none">
  <form id="editVenueForm" class="admin-popup-card" action="update_venue.php" method="post" enctype="multipart/form-data">

    <!-- Header -->
    <div class="popup-title" id="evTitle">Editing Venue</div>

    <!-- Scrollable Body -->
    <div class="admin-popup-body">
      <input type="hidden" name="venue_id" id="evId">

      <div class="mb-2">
        <label class="form-label mb-1">Name</label>
        <input type="text" name="name" id="evName" class="form-control form-control-sm" required>
      </div>

      <div class="mb-2">
        <label class="form-label mb-1">Location</label>
        <input type="text" name="location" id="evLocation" class="form-control form-control-sm" required>
      </div>

      <div class="mb-2">
        <label class="form-label mb-1">Brief description</label>
        <textarea name="description" id="evDesc" class="form-control form-control-sm" rows="2"></textarea>
      </div>

      <div class="mb-2">
        <label class="form-label mb-1">Landing page URL</label>
        <input type="url" name="landing_url" id="evLanding" class="form-control form-control-sm" required>
      </div>

      <!-- Existing Photos -->
      <div class="mt-2">
        <div class="form-label">Old Photos</div>

        <!-- Make this horizontally scrollable so it doesn’t increase height too much -->
        <div id="editPhotosGrid" class="edit-photos-strip"></div>

        <small class="text-muted">You can remove photos or add more below.</small>
      </div>

      <!-- Add More Photos -->
      <div class="mt-2">
        <label class="form-label">Add More Old Photos</label>
        <input type="file" id="editAddPhotos" name="old_photos[]" class="form-control form-control-sm" accept="image/*" multiple>
        <button type="button" id="btnUploadMorePhotos" class="btn btn-sm btn-dark-custom mt-2">
          Upload Photos
        </button>
      </div>

      <div class="mb-2 mt-2">
        <label class="form-label mb-1">QR Token (hidden QR content)</label>
        <input type="text" name="qr_token" id="evToken" class="form-control form-control-sm" readonly>
        <div class="small text-muted mt-1">This is what the physical QR should contain.</div>
      </div>

      <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" value="1" id="evRegenerate" name="regenerate_token">
        <label class="form-check-label small" for="evRegenerate">
          Regenerate token (old printed QR will stop working)
        </label>
      </div>

      <div class="row">
        <div class="col-6 mb-2">
          <label class="form-label mb-1">Latitude</label>
          <input type="text" name="latitude" id="evLat" class="form-control form-control-sm" required>
        </div>
        <div class="col-6 mb-2">
          <label class="form-label mb-1">Longitude</label>
          <input type="text" name="longitude" id="evLng" class="form-control form-control-sm" required>
        </div>
      </div>
    </div>

    <!-- Sticky Footer -->
    <div class="admin-popup-footer">
      <div class="d-flex justify-content-between">
        <button type="button" id="btnEvCancel" class="btn btn-secondary btn-sm">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
      </div>
    </div>

  </form>
</div>


    <!-- Confirm Delete Overlay -->
    <div id="confirmDeleteOverlay" class="inner-overlay d-none">
      <div class="admin-popup-card">
        <div class="popup-title">Confirm removal</div>
        <div class="small text-muted mb-2" id="cdText">Are you sure?</div>

        <form action="delete_venue.php" method="post">
          <input type="hidden" name="venue_id" id="cdId">
          <div class="d-flex justify-content-between mt-2">
            <button type="button" id="btnCdCancel" class="btn btn-secondary btn-sm">Cancel</button>
            <button type="submit" class="btn btn-danger btn-sm">Yes, Remove</button>
          </div>
        </form>
      </div>
    </div>

    <!-- QR Preview Overlay -->
    <div id="qrPreviewOverlay" class="inner-overlay d-none">
      <div class="admin-popup-card text-center">
        <div class="popup-title mb-2">QR Preview (for printing)</div>

        <!-- QR will be rendered here -->
        <div id="qrRenderBox" class="qr-render-box mx-auto"></div>

        <div class="small text-muted mt-2" id="qrPreviewText"></div>

        <!-- Download is generated as a real PNG -->
        <a id="btnDownloadQr" class="btn btn-sm btn-dark-custom mt-2" href="#" download>
          Download QR
        </a>

        <button type="button" id="btnQrPreviewClose" class="btn btn-secondary btn-sm mt-3">
          Close
        </button>
      </div>
    </div>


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
