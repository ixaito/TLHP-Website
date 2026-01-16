document.addEventListener("DOMContentLoaded", function () {
    if (typeof adminVenues === "undefined") return;

    // map init
    const mapElem = document.getElementById("admin-map");
    let map = null;
    let addMarker = null;

    if (mapElem && typeof L !== "undefined") {
        map = L.map("admin-map", { zoomControl: false }).setView([4.5, 109.5], 5);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 18,
            attribution: "&copy; OpenStreetMap contributors",
        }).addTo(map);

        const bounds = [];
        adminVenues.forEach(v => {
            if (!v.latitude || !v.longitude) return;
            const lat = parseFloat(v.latitude);
            const lng = parseFloat(v.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            const marker = L.circleMarker([lat, lng], {
                radius: 7,
                color: "#ffffff",
                weight: 2,
                fillColor: "#999999",
                fillOpacity: 1
            }).addTo(map);

            marker.bindPopup(`${v.name}<br>${v.location}<br>Visits: ${v.visits ?? 0}`);
            bounds.push([lat, lng]);
        });

        if (bounds.length > 0) map.fitBounds(bounds, { padding: [20, 20] });
    }

    // update add marker from input fields
    function updateAddMarkerFromInputs() {
        if (!map || !addLat || !addLng) return;

        const lat = parseFloat(addLat.value);
        const lng = parseFloat(addLng.value);

        if (isNaN(lat) || isNaN(lng)) return;

        if (addMarker) map.removeLayer(addMarker);

        addMarker = L.circleMarker([lat, lng], {
            radius: 8,
            color: "#0044aa",
            weight: 2,
            fillColor: "#4da3ff",
            fillOpacity: 1
        }).addTo(map);

        map.panTo([lat, lng]);
    }


    // helpers
    const open = (el) => el && el.classList.remove("d-none");
    const close = (el) => el && el.classList.add("d-none");

    // overlays
    const venueDetailsOverlay = document.getElementById("venueDetailsOverlay");
    const addVenueOverlay = document.getElementById("addVenueOverlay");
    const editVenueOverlay = document.getElementById("editVenueOverlay");
    const confirmDeleteOverlay = document.getElementById("confirmDeleteOverlay");
    const qrPreviewOverlay = document.getElementById("qrPreviewOverlay");

    // buttons
    const btnAddVenue = document.getElementById("btnAddVenue");
    const btnAddCancel = document.getElementById("btnAddCancel");
    const btnVdClose = document.getElementById("btnVdClose");
    const btnVdEdit = document.getElementById("btnVdEdit");
    const btnVdRemove = document.getElementById("btnVdRemove");
    const btnVdQr = document.getElementById("btnVdQr");
    const btnEvCancel = document.getElementById("btnEvCancel");
    const btnCdCancel = document.getElementById("btnCdCancel");
    const btnQrPreviewClose = document.getElementById("btnQrPreviewClose");

    // add form coords
    const addLat = document.getElementById("addLat");
    const addLng = document.getElementById("addLng");

    // details fields
    const vdTitle = document.getElementById("vdTitle");
    const vdId = document.getElementById("vdId");
    const vdToken = document.getElementById("vdToken");
    const vdLanding = document.getElementById("vdLanding");
    const vdCoords = document.getElementById("vdCoords");
    const vdVisits = document.getElementById("vdVisits");

    // edit fields
    const evTitle = document.getElementById("evTitle");
    const evId = document.getElementById("evId");
    const evName = document.getElementById("evName");
    const evLocation = document.getElementById("evLocation");
    const evDesc = document.getElementById("evDesc");
    const evLanding = document.getElementById("evLanding");
    const evToken = document.getElementById("evToken");
    const evLat = document.getElementById("evLat");
    const evLng = document.getElementById("evLng");

    // delete fields
    const cdId = document.getElementById("cdId");
    const cdText = document.getElementById("cdText");

    // qr preview
    const qrPreviewImg = document.getElementById("qrPreviewImg");
    const qrPreviewText = document.getElementById("qrPreviewText");

    let selectedVenue = null;

    // open add venue overlay
    if (btnAddVenue) {
        btnAddVenue.addEventListener("click", () => {
            open(addVenueOverlay);

            // reset coords + marker
            if (addLat) addLat.value = "";
            if (addLng) addLng.value = "";
            if (map && addMarker) {
                map.removeLayer(addMarker);
                addMarker = null;
            }
        });
    }

    if (btnAddCancel) {
        btnAddCancel.addEventListener("click", () => {
            close(addVenueOverlay);
            if (map && addMarker) {
                map.removeLayer(addMarker);
                addMarker = null;
            }
        });
    }

    // click map to set add venue coords (only when add overlay open)
    if (map) {
        map.on("click", function (e) {
            if (!addVenueOverlay || addVenueOverlay.classList.contains("d-none")) return;

            const lat = e.latlng.lat;
            const lng = e.latlng.lng;

            if (addMarker) map.removeLayer(addMarker);

            addMarker = L.circleMarker([lat, lng], {
                radius: 8,
                color: "#0044aa",
                weight: 2,
                fillColor: "#4da3ff",
                fillOpacity: 1
            }).addTo(map);

            if (addLat) addLat.value = lat.toFixed(6);
            if (addLng) addLng.value = lng.toFixed(6);
            updateAddMarkerFromInputs();

        });
    }

    // list click -> details popup
    document.querySelectorAll(".venue-row").forEach(row => {
        row.addEventListener("click", () => {
            const id = row.getAttribute("data-venue-id");
            selectedVenue = adminVenues.find(v => String(v.id) === String(id));
            if (!selectedVenue) return;

            if (vdTitle) vdTitle.textContent = `${selectedVenue.name} Details`;
            if (vdId) vdId.textContent = selectedVenue.id;
            if (vdToken) vdToken.textContent = selectedVenue.qr_token || "No token";
            if (vdLanding) vdLanding.textContent = selectedVenue.landing_url || "Not set";

            const coordLabel = (selectedVenue.latitude && selectedVenue.longitude)
                ? `${parseFloat(selectedVenue.latitude).toFixed(6)}, ${parseFloat(selectedVenue.longitude).toFixed(6)}`
                : "Not set";
            if (vdCoords) vdCoords.textContent = coordLabel;

            if (vdVisits) vdVisits.textContent = selectedVenue.visits ?? 0;

            open(venueDetailsOverlay);
        });
    });

    if (btnVdClose) btnVdClose.addEventListener("click", () => close(venueDetailsOverlay));
    if (btnEvCancel) btnEvCancel.addEventListener("click", () => close(editVenueOverlay));
    if (btnCdCancel) btnCdCancel.addEventListener("click", () => close(confirmDeleteOverlay));
    if (btnQrPreviewClose) btnQrPreviewClose.addEventListener("click", () => close(qrPreviewOverlay));

    // edit button
    if (btnVdEdit) {
        btnVdEdit.addEventListener("click", () => {
            if (!selectedVenue) return;
            close(venueDetailsOverlay);

            if (evTitle) evTitle.textContent = `Editing: ${selectedVenue.name}`;
            if (evId) evId.value = selectedVenue.id;
            if (evName) evName.value = selectedVenue.name || "";
            if (evLocation) evLocation.value = selectedVenue.location || "";
            if (evDesc) evDesc.value = selectedVenue.description || "";
            if (evLanding) evLanding.value = selectedVenue.landing_url || "";
            if (evToken) evToken.value = selectedVenue.qr_token || "";
            if (evLat) evLat.value = selectedVenue.latitude || "";
            if (evLng) evLng.value = selectedVenue.longitude || "";

            const btnDownloadQr = document.getElementById("btnDownloadQr");
            if (btnDownloadQr) {
                btnDownloadQr.href = "download_qr.php?venue_id=" + selectedVenue.id;
            }

            open(editVenueOverlay);

            // load existing photos for this venue into the edit grid
            openEditPopupForVenue(selectedVenue.id);
        });
    }

    // ===== Photo management for edit popup =====
    const APP_BASE = ""; // adjust if your app sits under a subfolder, e.g. "/tlhp_passport"

    function resolvePath(p) {
      if (!p) return "";
      if (p.startsWith("http") || p.startsWith("/")) return p;
      return (APP_BASE ? APP_BASE + "/" : "") + p;
    }

    async function fetchVenuePhotos(venueId) {
      const res = await fetch(`get_venue_photos.php?venue_id=${encodeURIComponent(venueId)}`);
      return await res.json(); // expected: {success:true, photos:[{id,photo_path}]}
    }

    function renderEditPhotos(photos) {
      const grid = document.getElementById("editPhotosGrid");
      if (!grid) return;

      grid.innerHTML = "";
      photos.forEach((ph) => {
        const tile = document.createElement("div");
        tile.className = "photo-tile";

        const img = document.createElement("img");
        img.src = resolvePath(ph.photo_path);
        img.className = "photo-thumb";
        img.alt = "Old photo";

        const btn = document.createElement("button");
        btn.className = "photo-remove-btn";
        btn.type = "button";
        btn.textContent = "×";
        btn.addEventListener("click", async () => {
          if (!confirm("Remove this photo?")) return;
          const r = await fetch("delete_venue_photo.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `photo_id=${encodeURIComponent(ph.id)}`
          });
          const data = await r.json();
          if (!data.success) {
            alert(data.error || "Failed to delete photo");
            return;
          }
          // refresh grid
          const fresh = await fetchVenuePhotos(currentEditingVenueId);
          if (fresh.success) renderEditPhotos(fresh.photos);
        });

        tile.appendChild(img);
        tile.appendChild(btn);
        grid.appendChild(tile);
      });
    }

    let currentEditingVenueId = null;

    // Call this when your edit popup opens
    async function openEditPopupForVenue(venueId) {
      currentEditingVenueId = venueId;

      const data = await fetchVenuePhotos(venueId);
      if (data.success) renderEditPhotos(data.photos);
    }

    // Upload more photos button
    document.addEventListener("click", async (e) => {
      const btn = e.target.closest("#btnUploadMorePhotos");
      if (!btn) return;

      if (!currentEditingVenueId) {
        alert("No venue selected.");
        return;
      }

      const input = document.getElementById("editAddPhotos");
      if (!input || !input.files || input.files.length === 0) {
        alert("Please select at least one photo.");
        return;
      }

      const fd = new FormData();
      fd.append("venue_id", currentEditingVenueId);
      for (const file of input.files) fd.append("old_photos[]", file);

      const res = await fetch("upload_venue_photos.php", { method: "POST", body: fd });
      const out = await res.json();

      if (!out.success) {
        alert(out.error || "Upload failed");
        return;
      }

      input.value = "";
      const fresh = await fetchVenuePhotos(currentEditingVenueId);
      if (fresh.success) renderEditPhotos(fresh.photos);
    });

    // remove button
    if (btnVdRemove) {
        btnVdRemove.addEventListener("click", () => {
            if (!selectedVenue) return;
            close(venueDetailsOverlay);

            if (cdId) cdId.value = selectedVenue.id;
            if (cdText) cdText.textContent = `Are you sure you want to remove "${selectedVenue.name}" from the current list?`;

            open(confirmDeleteOverlay);
        });
    }

    // QR button click
    if (btnVdQr) {
        btnVdQr.addEventListener("click", () => {
            if (!selectedVenue) return;

            close(venueDetailsOverlay);

            const qrBox = document.getElementById("qrRenderBox");
            const qrPreviewText = document.getElementById("qrPreviewText");
            const btnDownloadQr = document.getElementById("btnDownloadQr");

            if (!qrBox || !qrPreviewText || !btnDownloadQr) return;

            // Must have token
            const token = (selectedVenue.qr_token || "").trim();
            if (!token) {
            qrBox.innerHTML = "";
            qrPreviewText.textContent = "No QR token found for this venue. Please save venue first.";
            btnDownloadQr.href = "#";
            btnDownloadQr.removeAttribute("download");
            open(qrPreviewOverlay);
            return;
            }

            // Clear old QR
            qrBox.innerHTML = "";

            // Render QR client-side
            // qrcodejs creates an <img> or <canvas> inside qrBox
            const qr = new QRCode(qrBox, {
            text: token,
            width: 200,
            height: 200,
            correctLevel: QRCode.CorrectLevel.M
            });

            qrPreviewText.textContent = "Print this QR at the venue";

            // After it renders, build a real PNG download link
            setTimeout(() => {
            // Prefer canvas if exists
            const canvas = qrBox.querySelector("canvas");
            const img = qrBox.querySelector("img");

            let dataUrl = "";
            if (canvas) {
                dataUrl = canvas.toDataURL("image/png");
            } else if (img && img.src) {
                // qrcodejs sometimes uses an img; convert img to canvas to ensure png download
                const tempImg = new Image();
                tempImg.onload = () => {
                const c = document.createElement("canvas");
                c.width = tempImg.width;
                c.height = tempImg.height;
                const ctx = c.getContext("2d");
                ctx.drawImage(tempImg, 0, 0);
                const url = c.toDataURL("image/png");
                const safeName = (selectedVenue.name || "venue").replace(/[^a-zA-Z0-9_-]/g, "_");
                btnDownloadQr.href = url;
                btnDownloadQr.download = safeName + "_qrcode.png";
                };
                tempImg.src = img.src;
                return;
            }

            const safeName = (selectedVenue.name || "venue").replace(/[^a-zA-Z0-9_-]/g, "_");
            btnDownloadQr.href = dataUrl;
            btnDownloadQr.download = safeName + "_qrcode.png";
            }, 150);

            open(qrPreviewOverlay);
        });
    }


    // add venue coord inputs
    if (addLat && addLng) {
        addLat.addEventListener("input", updateAddMarkerFromInputs);
        addLng.addEventListener("input", updateAddMarkerFromInputs);

        const btnPlaceMarker = document.getElementById("btnPlaceMarker");
        const addVenueForm = document.getElementById("addVenueForm");
        const addCoordError = document.getElementById("addCoordError");

        if (btnPlaceMarker) {
            btnPlaceMarker.addEventListener("click", () => {
                if (addCoordError) addCoordError.classList.add("d-none");
                const lat = parseFloat(addLat.value);
                const lng = parseFloat(addLng.value);
                if (isNaN(lat) || isNaN(lng)) {
                    if (addCoordError) {
                        addCoordError.textContent = "Please enter valid numeric latitude and longitude.";
                        addCoordError.classList.remove("d-none");
                    } else {
                        alert("Please enter valid numeric latitude and longitude.");
                    }
                    return;
                }
                updateAddMarkerFromInputs();
            });
        }

        if (addVenueForm) {
            addVenueForm.addEventListener("submit", (e) => {
                if (addCoordError) addCoordError.classList.add("d-none");
                const latRaw = (addLat.value || "").trim();
                const lngRaw = (addLng.value || "").trim();
                if (latRaw === "" || lngRaw === "" || isNaN(parseFloat(latRaw)) || isNaN(parseFloat(lngRaw))) {
                    e.preventDefault();
                    if (addCoordError) {
                        addCoordError.textContent = "Please provide numeric latitude and longitude before saving.";
                        addCoordError.classList.remove("d-none");
                    } else {
                        alert("Please provide numeric latitude and longitude before saving.");
                    }
                }
            });
        }
    }
});
