document.addEventListener("DOMContentLoaded", function () {
    // diagnostic: log Html5Qrcode presence at DOMContentLoaded
    console.log("Html5Qrcode on window at DOMContentLoaded:", window.Html5Qrcode, " | Html5QrCode:", window.Html5QrCode);

    // map + markers (visited grey/gold)
    const mapElem = document.getElementById("map");
    if (mapElem && typeof L !== "undefined" && typeof venuesData !== "undefined") {
        const map = L.map("map", { zoomControl: false }).setView([4.5, 109.5], 5);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 18,
            attribution: "&copy; OpenStreetMap contributors",
        }).addTo(map);

        const bounds = [];
        venuesData.forEach((v) => {
            if (!v.latitude || !v.longitude) return;
            const lat = parseFloat(v.latitude);
            const lng = parseFloat(v.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            const isVisited = v.status === "visited";
            const fillColor = isVisited ? "#f3c847" : "#999999";

            L.circleMarker([lat, lng], {
                radius: 7,
                color: "#ffffff",
                weight: 2,
                fillColor,
                fillOpacity: 1,
            }).addTo(map);

            bounds.push([lat, lng]);
        });

        if (bounds.length > 0) map.fitBounds(bounds, { padding: [20, 20] });
    }
    
    // reward popup close
    const rewardOverlay = document.getElementById("rewardOverlay");
    const rewardCloseBtn = document.getElementById("rewardCloseBtn");
    if (rewardOverlay && rewardCloseBtn) {
        rewardCloseBtn.addEventListener("click", () => {
            rewardOverlay.style.display = "none";
        });
    }

    // autoscroll to first not-visited (scroll the outer container)
    const scrollContainer = document.querySelector(".venue-cards-container");
    if (scrollContainer) {
        const firstUnvisited = scrollContainer.querySelector(".venue-card.not-visited");
        if (firstUnvisited) {
            scrollContainer.scrollTo({
                left: firstUnvisited.offsetLeft - 20,
                behavior: "smooth",
            });
        }
    }

    // scanner overlay logic
    const btnOpenScanner = document.getElementById("btnOpenScanner");
    const scannerOverlay = document.getElementById("scannerOverlay");
    const btnCloseScanner = document.getElementById("btnCloseScanner");
    const btnUseBackCamera = document.getElementById("btnUseBackCamera");
    const scanMsg = document.getElementById("scanMsg");

    let html5Qr = null;
    let landingTab = null;
    let opening = false;

    async function startScanner(preferBackCamera) {
    if (!window.Html5Qrcode) {
        scanMsg.textContent = "Scanner library not loaded (Html5Qrcode missing).";
        console.error("Html5Qrcode missing. Make sure vendor/html5-qrcode.min.js is loaded before main.js");
        return;
    }

    // Make sure the scan region exists and is visible
    const readerEl = document.getElementById("qrReader");
    if (!readerEl) {
        scanMsg.textContent = "Scanner UI missing (#qrReader not found).";
        return;
    }

    if (!html5Qr) html5Qr = new Html5Qrcode("qrReader");

    scanMsg.textContent = "Starting camera...";

    // Prefer facingMode for phones
    const cameraConfig = preferBackCamera
        ? { facingMode: "environment" }
        : { facingMode: "user" };

    const onScanSuccess = async (decodedText) => {
        scanMsg.textContent = "QR detected. Verifying...";

        try {
        const res = await fetch("scan.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({ qr: decodedText })
        });

        const ct = (res.headers.get("content-type") || "").toLowerCase();

        // If scan.php crashes or redirects to HTML login page, this catches it clearly
        if (!res.ok) {
            const t = await res.text();
            scanMsg.textContent = "Server error while verifying QR.";
            console.error("scan.php HTTP error:", res.status, t);
            return;
        }

        if (!ct.includes("application/json")) {
            const t = await res.text();
            scanMsg.textContent = "scan.php did not return JSON (likely PHP error or session redirect).";
            console.error("scan.php non-JSON response:", t);
            return;
        }

        const data = await res.json();
        if (!data.success) {
            scanMsg.textContent = data.error || "Invalid QR.";
            return;
        }

        // stop scanner + close overlay
        await stopScanner();
        scannerOverlay.classList.add("d-none");

        // open landing page in a pre-opened tab (best popup-blocker compatibility)
        if (data.landing_url) {
            if (landingTab && !landingTab.closed) {
            landingTab.location.href = data.landing_url;
            } else {
            window.open(data.landing_url, "_blank", "noopener");
            }
        } else {
            scanMsg.textContent = "No landing page URL found for this venue.";
        }

        // refresh UI to show visited status
        setTimeout(() => window.location.reload(), 600);

        } catch (err) {
        scanMsg.textContent = "Network error. Please try again.";
        console.error("fetch(scan.php) failed:", err);
        }
    };

    // Try facingMode first (best on mobile)
    try {
        await html5Qr.start(
        cameraConfig,
        { fps: 10, qrbox: { width: 220, height: 220 } },
        onScanSuccess,
        () => {}
        );
        scanMsg.textContent = "Point the camera at the venue QR.";
        return;
    } catch (e) {
        console.warn("facingMode start failed, trying deviceId fallback:", e);
    }

    // Fallback: pick a camera device id
    const devices = await Html5Qrcode.getCameras();
    if (!devices || devices.length === 0) {
        scanMsg.textContent = "No camera found.";
        return;
    }

    const pickId = (d) => d.id || d.deviceId;
    const back = devices.find(d => /back|rear|environment/i.test(d.label || ""));
    const deviceId = pickId(preferBackCamera ? (back || devices[0]) : devices[0]);

    await html5Qr.start(
        deviceId,
        { fps: 10, qrbox: { width: 220, height: 220 } },
        onScanSuccess,
        () => {}
    );

    scanMsg.textContent = "Point the camera at the venue QR.";
    }

    async function stopScanner() {
    if (html5Qr && html5Qr.isScanning) {
        await html5Qr.stop();
        await html5Qr.clear();
    }
    }

    // ONE click handler only
    if (btnOpenScanner && scannerOverlay) {
    btnOpenScanner.addEventListener("click", async () => {
        if (opening) return;
        opening = true;

        // must be inside user gesture (tap) for popup blockers
        try {
        landingTab = window.open("about:blank", "_blank");
        if (landingTab) {
            landingTab.document.write("<p style='font-family:system-ui'>Waiting for QR scan...</p>");
            landingTab.document.close();
        }
        } catch (e) {
        landingTab = null;
        }

        scannerOverlay.classList.remove("d-none");
        scanMsg.textContent = "";

        try {
        await startScanner(true);
        } catch (e) {
        scanMsg.textContent = "Could not start camera. Check permissions / HTTPS.";
        console.error(e);
        } finally {
        opening = false;
        }
    });
    }

    if (btnCloseScanner && scannerOverlay) {
    btnCloseScanner.addEventListener("click", async () => {
        await stopScanner();
        scannerOverlay.classList.add("d-none");
    });
    }

    if (btnUseBackCamera) {
    btnUseBackCamera.addEventListener("click", async () => {
        try {
        await stopScanner();
        await startScanner(true);
        } catch (e) {
        scanMsg.textContent = "Could not switch camera.";
        console.error(e);
        }
    });
    }

    // ===== VENUE INFO POPUP + PHOTO SLIDER =====
    const infoOverlay = document.getElementById("venueInfoOverlay");
    const infoName = document.getElementById("infoName");
    const infoPhoto = document.getElementById("infoPhoto");
    const infoDesc = document.getElementById("infoDesc");
    const infoAddress = document.getElementById("infoAddress");
    const infoStatusTag = document.getElementById("infoStatusTag");
    const infoBookmarkBtn = document.getElementById("infoBookmarkBtn");
    const photoPrev = document.getElementById("photoPrev");
    const photoNext = document.getElementById("photoNext");
    const photoDots = document.getElementById("photoDots");

    let currentVenue = null;
    let currentPhotos = [];
    let photoIndex = 0;

    function mapsUrlForVenue(v) {
      if (v.latitude && v.longitude) {
        return `https://www.google.com/maps?q=${encodeURIComponent(v.latitude + "," + v.longitude)}`;
      }
      return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(v.location || "")}`;
    }

    function renderDots() {
      if (!photoDots) return;
      photoDots.innerHTML = "";
      currentPhotos.forEach((_, i) => {
        const d = document.createElement("div");
        d.className = "dot" + (i === photoIndex ? " active" : "");
        d.addEventListener("click", () => {
          photoIndex = i;
          renderPhoto();
        });
        photoDots.appendChild(d);
      });
    }

    function resolvePath(p) {
    if (!p) return "";
    if (p.startsWith("http") || p.startsWith("/")) return p;
    return (typeof APP_BASE !== "undefined" && APP_BASE ? APP_BASE + "/" : "") + p;
    }


    function renderPhoto() {
      if (!infoPhoto) return;

      if (!currentPhotos.length) {
        infoPhoto.src = "";
        infoPhoto.alt = "No photo";
        infoPhoto.style.display = "none";
        if (photoPrev) photoPrev.style.display = "none";
        if (photoNext) photoNext.style.display = "none";
        if (photoDots) photoDots.innerHTML = "";
        return;
      }

      infoPhoto.style.display = "block";
      if (photoPrev) photoPrev.style.display = "block";
      if (photoNext) photoNext.style.display = "block";

      photoIndex = (photoIndex + currentPhotos.length) % currentPhotos.length;
      infoPhoto.src = resolvePath(currentPhotos[photoIndex]);
      infoPhoto.alt = "Old photo " + (photoIndex + 1);

      renderDots();
    }

    function openInfo(v) {
      currentVenue = v;
      currentPhotos = Array.isArray(v.photos) ? v.photos : [];
      photoIndex = 0;

      if (infoName) infoName.textContent = v.name || "";
      if (infoDesc) infoDesc.textContent = v.description || "";

      const mUrl = mapsUrlForVenue(v);
      if (infoAddress) {
        infoAddress.href = mUrl;
        infoAddress.textContent = v.location ||" ";
      }

      const visited = v.status === "visited";
      if (infoStatusTag) {
        infoStatusTag.textContent = visited ? "VISITED" : "NOT VISITED";
        infoStatusTag.classList.remove("tag-visited", "tag-not");
        infoStatusTag.classList.add(visited ? "tag-visited" : "tag-not");
      }

      if (infoBookmarkBtn) {
        const visited = v.status === "visited";

        if (!visited) {
            infoBookmarkBtn.classList.add("d-none");
            infoBookmarkBtn.onclick = null;
        } else {
            infoBookmarkBtn.classList.remove("d-none");
            infoBookmarkBtn.onclick = () => {
            if (v.landing_url && String(v.landing_url).trim() !== "") {
                window.open(v.landing_url, "_blank", "noopener");
            } else {
                alert("Landing page link not set yet for this venue.");
            }
            };
        }
      }


      renderPhoto();
      if (infoOverlay) infoOverlay.classList.remove("d-none");
    }

    function closeInfo() {
      if (infoOverlay) infoOverlay.classList.add("d-none");
      currentVenue = null;
      currentPhotos = [];
      photoIndex = 0;
    }

    document.querySelectorAll(".info-btn").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const id = btn.getAttribute("data-venue-id");
        const v = venuesData.find((x) => String(x.id) === String(id));
        if (!v) return;
        openInfo(v);
      });
    });

    if (photoPrev) {
      photoPrev.addEventListener("click", (e) => {
        e.stopPropagation();
        photoIndex--;
        renderPhoto();
      });
    }
    if (photoNext) {
      photoNext.addEventListener("click", (e) => {
        e.stopPropagation();
        photoIndex++;
        renderPhoto();
      });
    }

    if (infoOverlay) {
      infoOverlay.addEventListener("click", () => closeInfo());
      const inner = infoOverlay.querySelector(".info-inner");
      if (inner) inner.addEventListener("click", (e) => e.stopPropagation());
    }

});
